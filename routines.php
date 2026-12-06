<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

// Routines (right tab): everything scheduled for the current pet, grouped by when.
$owner = rrp_require_owner();
$pets = rrp_pets_by_owner((int) $owner['id']);
$petId = rrp_page_pet_id($owner, $pets);
$pet = null;
foreach ($pets as $p) {
    if ((int) $p['id'] === $petId) {
        $pet = $p;
    }
}
$nav = rrp_owner_nav_context((int) $owner['id']);

// QA B32: add a reminder by hand (not only through SIPO).
if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && rrp_verify_csrf($_POST['csrf'] ?? null) && ($_POST['act'] ?? '') === 'add') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $date = (string) ($_POST['date'] ?? '');
    $time = (string) ($_POST['time'] ?? '09:00');
    $due = $title !== '' && mb_strlen($title) <= 120 ? rrp_sipo_local_to_utc($date . ' ' . $time, $owner) : null;
    $r = $due ? rrp_care_reminder_create($petId, ['title' => $title, 'due_at' => $due, 'status' => 'scheduled'])
        : ['ok' => false, 'error' => 'Give it a name, a date and a time.'];
    rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok']) ? 'Reminder added ⏰ ' . $title . ', ' . date('j M', strtotime($date)) . ' at ' . $time : ($r['error'] ?? 'Could not add it.'));
    rrp_redirect('routines.php?pet=' . $petId);
}

if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && rrp_verify_csrf($_POST['csrf'] ?? null) && ($_POST['act'] ?? '') === 'daily') {
    $kind = (string) ($_POST['kind'] ?? '');
    if (!empty($_POST['undo'])) {
        // "−" on a quick-log chip: take back today's latest one; the editor stays open after the reload.
        rrp_quick_undo($owner, $pet, isset(RRP_DAILY_ITEMS[$kind]) ? $kind : '');
        rrp_redirect('routines.php?pet=' . $petId . '#q-' . $kind);
    }
    $r = rrp_daily_check_log($owner, $pet, $kind, null, 'button');
    rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok']) ? (RRP_DAILY_ITEMS[$kind][0] ?? '✓') . ' ' . (RRP_DAILY_ITEMS[$kind][1] ?? 'Done') . ' logged for ' . $pet['name'] : ($r['error'] ?? 'Could not save that.'));
    rrp_redirect(($_POST['back'] ?? '') === 'dashboard.php' ? 'dashboard.php?pet=' . $petId : 'routines.php?pet=' . $petId . (!empty($_POST['stay']) && isset(RRP_DAILY_ITEMS[$kind]) ? '#q-' . $kind : ''));
}

if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && rrp_verify_csrf($_POST['csrf'] ?? null)) {
    $id = (int) ($_POST['reminder_id'] ?? 0);
    // Identical open reminders (same title + time, e.g. created twice) are handled together.
    $twin = rrp_db()->prepare('SELECT title, due_at FROM care_reminders WHERE id = ? AND pet_id = ?');
    $twin->execute([$id, $petId]);
    $twinRow = $twin->fetch() ?: null;
    try {
        if (($_POST['act'] ?? '') === 'done') {
            $r = rrp_care_reminder_outcome($owner, $pet, $id, 'done');
            $msg = 'Done ✅ Nice work!' . (!empty($r['next_due']) ? ' Next one ' . $r['next_due'] . '.' : '');
        } else {
            $tomorrow = rrp_sipo_local_now($owner)->modify('+1 day')->format('Y-m-d') . ' 09:00';
            $r = rrp_care_reminder_outcome($owner, $pet, $id, 'rescheduled', $tomorrow);
            $msg = 'Moved to tomorrow 🗓️';
        }
    } catch (Throwable $e) {
        // Never a crash page for a tap: report it, keep the owner on Routines.
        error_log('routines action failed: reminder=' . $id . ' ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $r = ['ok' => false, 'error' => 'Could not update this one. Please try again.'
            . (rrp_is_super_owner($owner) ? ' [Admin] ' . mb_substr($e->getMessage(), 0, 200) . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : '')];
    }
    if (!empty($r['ok']) && $twinRow) {
        $dups = rrp_db()->prepare(
            "SELECT id FROM care_reminders WHERE pet_id = ? AND id <> ? AND title = ? AND due_at = ?
             AND status IN ('scheduled','sent','snoozed','pending_approval')"
        );
        $dups->execute([$petId, $id, $twinRow['title'], $twinRow['due_at']]);
        foreach ($dups->fetchAll(PDO::FETCH_COLUMN) as $dupId) {
            try {
                ($_POST['act'] ?? '') === 'done'
                    ? rrp_care_reminder_outcome($owner, $pet, (int) $dupId, 'done')
                    : rrp_care_reminder_outcome($owner, $pet, (int) $dupId, 'rescheduled', $tomorrow ?? null);
            } catch (Throwable $e) {
                error_log('routines twin update failed: ' . $e->getMessage());
            }
        }
    }
    rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok']) ? $msg : ($r['error'] ?? 'Could not update.'));
    rrp_redirect('routines.php?pet=' . $petId);
}

$groups = ['overdue' => [], 'today' => [], 'week' => [], 'later' => []];
$dailyRoutines = [];
$meds = [];
$meals = [];
$walk = null;
$unscheduled = [];
if ($pet) {
    $tz = rrp_sipo_owner_tz($owner);
    $now = rrp_sipo_local_now($owner);
    $today = $now->format('Y-m-d');
    $weekEnd = $now->modify('+7 days')->format('Y-m-d');
    $seenTwins = [];
    // Routines the owner set to repeat every day (teeth, ...) live in "Every day", not in Health.
    $dailyKeys = [];
    foreach (rrp_setup_facts($petId) as $fk => $fv) {
        if (str_starts_with((string) $fk, 'interval_') && (int) $fv === 1) {
            $dailyKeys[substr((string) $fk, 9)] = true;
        }
    }
    foreach (rrp_care_open_reminders($petId, 50) as $r) {
        if (($r['kind'] ?? '') === 'routine' && !empty($r['routine_key']) && isset($dailyKeys[$r['routine_key']])) {
            $localD = (new DateTimeImmutable((string) $r['due_at'], new DateTimeZone('UTC')))->setTimezone($tz);
            $dailyRoutines[] = ['id' => (int) $r['id'], 'time' => $localD->format('H:i'), 'title' => (string) $r['title'],
                'due_today' => $localD->format('Y-m-d') <= $today];
            continue;
        }
        $local = (new DateTimeImmutable((string) $r['due_at'], new DateTimeZone('UTC')))->setTimezone($tz);
        $day = $local->format('Y-m-d');
        $r['when'] = $day === $today ? $local->format('H:i') : $local->format('D j M');
        $key = $day < $today ? 'overdue' : ($day === $today ? 'today' : ($day <= $weekEnd ? 'week' : 'later'));
        $dupKey = mb_strtolower(trim((string) $r['title'])) . '|' . $r['due_at'];
        if (isset($seenTwins[$dupKey])) {
            continue; // same title + time shown once
        }
        $seenTwins[$dupKey] = true;
        $groups[$key][] = $r;
    }
    foreach (rrp_care_status($owner, $pet) as $s) {
        if ($s['state'] === 'unknown') {
            $unscheduled[] = $s;
        }
    }
    foreach (rrp_treatments_for_pet($petId, true) as $t) {
        foreach ($t['meds'] as $m) {
            if ((int) $m['active']) {
                $meds[] = $m;
            }
        }
    }
    try {
        $meals = array_values(array_filter(rrp_feed_list($petId), static fn($f) => (int) ($f['active'] ?? 1) === 1));
    } catch (Throwable $e) {
    }
    try {
        $walk = rrp_walk_summary($owner, $pet);
    } catch (Throwable $e) {
    }
}
// Medicines and meals in one list, by time of day.
$daily = [];
foreach ($meds as $m) {
    $daily[] = ['time' => substr((string) $m['schedule_time'], 0, 5), 'title' => '💊 ' . $m['name'], 'note' => (string) $m['dose_note']];
}
foreach ($meals as $f) {
    $daily[] = ['time' => substr((string) $f['feed_time'], 0, 5), 'title' => '🍽️ ' . ($f['label'] ?: 'Meal'), 'note' => (string) ($f['portion_note'] ?? '')];
}
foreach ($dailyRoutines as $dr) {
    $daily[] = ['time' => $dr['time'], 'title' => rrp_routine_icon($dr['title']) . ' ' . $dr['title'], 'note' => '', 'rid' => $dr['id'], 'due_today' => $dr['due_today']];
}
usort($daily, static fn($a, $b) => strcmp($a['time'], $b['time']));
$labels = ['overdue' => '⏰ Overdue', 'today' => '☀️ Today', 'week' => '📅 This week', 'later' => '🗓️ Later'];
$total = array_sum(array_map('count', $groups));
$csrf = rrp_csrf_token();

rrp_layout_head('Routines — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
    'body_class' => 'page-care has-pg-head',
]);
rrp_app_start(['nav' => 'routines']);
?>
<div class="topbar"><span></span><span></span><?php rrp_coin_badge($owner); ?></div>
<div class="pad stack care-page">
  <?php rrp_render_flash(); ?>
  <?php if (!$pet): ?>
    <section class="care-card"><p class="sub">Add a pet and SIPO will plan the routines 🐾</p><a class="btn primary" href="si-chat.php?new=1" style="margin-top:10px">Add a pet</a></section>
  <?php else: ?>
    <?php rrp_ui_head('Routines', $pet, ['layout' => 'inline']); ?>

    <section class="care-status <?= $groups['overdue'] ? '' : 'is-good' ?>"<?= $groups['overdue'] || $groups['today'] ? '' : ' hidden' ?>>
      <?php rrp_pet_avatar(rrp_sipo_pet_brief($pet)); ?>
      <div>
        <?php $all = $total + count($daily); // QA B38: the count includes the every-day items listed below ?>
        <h2><?= $groups['overdue'] ? count($groups['overdue']) . ' overdue' : ($groups['today'] ? count($groups['today']) . ' for today' : ($all ? 'All on track 🎉' : 'Nothing scheduled yet')) ?></h2>
        <p class="sub"><?= $all ? $all . ' scheduled for ' . rrp_h($pet['name']) . ($daily ? ' (' . count($daily) . ' every day)' : '') . '. Add one below or ask SIPO.' : 'Add a reminder below, or ask SIPO to plan ' . rrp_h($pet['name']) . '’s routines.' ?></p>
      </div>
    </section>

    <?php $dt = rrp_daily_today($owner, $pet); $ico = ['water' => 'drop', 'pee' => 'pee', 'poop' => 'poop', 'teeth' => 'brush']; ?>
    <div class="ui-stack">
      <?php if ($meals): $mt = array_map(static fn($f) => substr((string) $f['feed_time'], 0, 5), $meals); sort($mt); $nx = null; $nowT = rrp_sipo_local_now($owner)->format('H:i'); foreach ($mt as $t) { if ($t >= $nowT) { $nx = $t; break; } } ?>
        <div class="ui-rt"><span class="ui-tile t-orange"><?= rrp_ui_icon('bowl', 'orange', 26) ?></span><span class="ui-rt-txt"><b>Feed — <?= count($meals) ?> time<?= count($meals) === 1 ? '' : 's' ?> a day</b><small><?= $nx ? 'Next: ' . rrp_h(date('g:i A', strtotime($nx))) : 'All done for today' ?></small></span><a class="ui-btn sm" href="si-chat.php?ask=routines">Log</a></div>
      <?php endif; ?>
      <?php foreach ($dailyRoutines as $dr): ?>
        <div class="ui-rt"><span class="ui-tile t-red"><?= rrp_ui_icon(rrp_ui_icon_for_title($dr['title']), 'red', 26) ?></span><span class="ui-rt-txt"><b><?= rrp_h($dr['title']) ?> — every day</b><small><?= rrp_h(date('g:i A', strtotime($dr['time']))) ?> · <?= $dr['due_today'] ? 'Today' : 'Done today' ?></small></span>
          <?php if ($dr['due_today']): ?><form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="reminder_id" value="<?= (int) $dr['id'] ?>" /><button class="ui-btn sm" name="act" value="done" type="submit">Log</button></form><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if ($walk && !empty($walk['goal'])): ?>
        <div class="ui-rt"><span class="ui-tile t-green"><?= rrp_ui_icon('walk', 'green', 26) ?></span><span class="ui-rt-txt"><b>Walk — <?= (int) $walk['goal'] ?> min</b><small><?= (int) $walk['today_minutes'] ?> min so far today</small></span><a class="ui-btn sm" href="walk.php">Log</a></div>
      <?php endif; ?>
      <?php foreach (array_slice(array_values(array_filter($unscheduled, static fn($u) => !preg_match('/vaccin|rabies|lepto|kennel|bordetella/i', (string) $u['title']))), 0, 2) as $u): ?>
        <div class="ui-rt"><span class="ui-tile t-blue"><?= rrp_ui_icon(rrp_ui_icon_for_title((string) $u['title']), 'blue', 26) ?></span><span class="ui-rt-txt"><b><?= rrp_h((string) $u['title']) ?></b><small>Tell SIPO when it was last done</small></span><span class="ui-rt-end"><span class="ui-pill">Not set up yet</span><a class="ui-btn sm" href="si-chat.php">Log</a></span></div>
      <?php endforeach; ?>
    </div>
    <div class="ui-chips" aria-label="Quick log">
      <?php foreach ($dt as $kind => $d): ?>
        <?= rrp_ui_quick_chip('<input type="hidden" name="csrf" value="' . rrp_h($csrf) . '" /><input type="hidden" name="act" value="daily" /><input type="hidden" name="kind" value="' . rrp_h($kind) . '" />', $kind, $ico[$kind] ?? 'paw', $d['label'], (int) $d['count']) ?>
      <?php endforeach; ?>
    </div>


    <?php foreach ($groups as $g => $rows): if (!$rows) continue; ?>
      <section class="care-card rt-group rt-<?= $g ?>">
        <h3 class="label"><?= $labels[$g] ?></h3>
        <ul class="rt-list">
          <?php foreach ($rows as $r): ?>
            <li>
              <span class="rt-when data"><?= rrp_h($r['when']) ?></span>
              <b class="rt-title"><?= rrp_routine_icon((string) $r['title']) ?> <?= rrp_h((string) $r['title']) ?></b>
              <?php if ($g === 'overdue' || $g === 'today'): ?>
                <form method="post" class="rt-acts">
                  <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="reminder_id" value="<?= (int) $r['id'] ?>" />
                  <button class="btn primary" name="act" value="done" type="submit">Done</button>
                  <button class="btn outline" name="act" value="tomorrow" type="submit">Tomorrow</button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>



    <p class="ui-banner"><?= rrp_ui_icon('bulb', 'orange', 26) ?><span>Try: “remind me to brush <?= rrp_h($pet['name']) ?>’s teeth every day at 8 PM”</span></p>

    <details class="care-card rt-add">
      <summary class="rt-add-sum"><span class="ui-add"><?= rrp_ui_icon('plus', 'blue', 20) ?>Add a reminder</span></summary>
      <form method="post" class="fin-grid" style="margin-top:10px">
        <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="add" />
        <label style="grid-column:1/-1">What<input name="title" maxlength="120" required placeholder="e.g. Nail trim, Flea drops, Vet visit" /></label>
        <label>Date<input type="date" name="date" required value="<?= rrp_h(rrp_sipo_local_now($owner)->format('Y-m-d')) ?>" min="<?= rrp_h(rrp_sipo_local_now($owner)->format('Y-m-d')) ?>" /></label>
        <label>Time<input type="time" name="time" required value="<?= rrp_h(rrp_sipo_local_now($owner)->modify('+1 hour')->format('H:00')) ?>" /></label>
        <button class="btn primary" type="submit" style="grid-column:1/-1">Add reminder</button>
      </form>
      <p class="meta" style="margin-top:10px">For something every day or week, just tell SIPO.</p>
    </details>

    <a class="link" href="care.php">See the full care plan</a>
  <?php endif; ?>
</div>
<?php
rrp_app_end(['nav' => 'routines', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active']]);
