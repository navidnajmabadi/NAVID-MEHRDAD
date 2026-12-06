<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

$owner = rrp_require_owner();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if (rrp_verify_csrf($_POST['csrf'] ?? null)) {
        if ($action === 'pet_photo') {
            // Manual pet picture, same as the owner's profile picture: Change photo / Remove.
            $pp = rrp_pet_by_id((int) ($_POST['pet_id'] ?? 0), (int) $owner['id']);
            if ($pp) {
                try {
                    if (!empty($_POST['remove'])) {
                        rrp_pet_image_delete_file((string) ($pp['image_path'] ?? ''));
                        rrp_db()->prepare('UPDATE pets SET image_path = NULL WHERE id = ? AND owner_id = ?')->execute([(int) $pp['id'], (int) $owner['id']]);
                        rrp_flash_set('ok', 'Photo removed.');
                    } else {
                        $path = rrp_save_pet_image($_FILES['photo'] ?? null, null);
                        if ($path) {
                            rrp_pet_image_delete_file((string) ($pp['image_path'] ?? ''));
                            rrp_db()->prepare('UPDATE pets SET image_path = ? WHERE id = ? AND owner_id = ?')->execute([$path, (int) $pp['id'], (int) $owner['id']]);
                            rrp_flash_set('ok', 'Photo saved 💙');
                        } else {
                            rrp_flash_set('error', 'Choose a photo first.');
                        }
                    }
                } catch (Throwable $e) {
                    rrp_flash_set('error', $e->getMessage());
                }
            }
            rrp_redirect('dashboard.php?pet=' . (int) ($_POST['pet_id'] ?? 0));
        }
        if ($action === 'quick') {
            // Quick logs on Today: Fed, Water (amount), Pee, Poop, Meds given, Weighed.
            $qp = rrp_pet_by_id((int) ($_POST['pet_id'] ?? 0), (int) $owner['id']);
            $what = (string) ($_POST['what'] ?? '');
            if ($qp && !empty($_POST['undo'])) {
                // "−" on a quick-log chip: take back today's latest one; the editor stays open after the reload.
                rrp_quick_undo($owner, $qp, $what);
                rrp_redirect('dashboard.php?pet=' . (int) $qp['id'] . '#q-' . preg_replace('/[^a-z]/', '', $what));
            }
            if ($qp) {
                $r = rrp_quick_log($owner, $qp, (string) ($_POST['what'] ?? ''), ['ml' => ($_POST['ml_other'] ?? '') !== '' ? $_POST['ml_other'] : ($_POST['ml'] ?? null), 'weight' => $_POST['weight'] ?? null]);
                rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok']) ? (string) $r['msg'] : (string) ($r['error'] ?? 'Could not save that.'));
            }
            rrp_redirect('dashboard.php?pet=' . (int) ($_POST['pet_id'] ?? 0) . (!empty($_POST['stay']) && in_array($what, ['fed', 'pee', 'poop', 'meds'], true) ? '#q-' . $what : ''));
        }
        if ($action === 'lost_trigger') {
            $result = rrp_trigger_lost((int) $owner['id'], (int) ($_POST['pet_id'] ?? 0));
            if (!empty($result['ok'])) {
                $n = (int) ($result['recipients'] ?? 0);
                rrp_flash_set(
                    'ok',
                    $n > 0
                        ? "Lost mode sent to {$n} nearby owner" . ($n === 1 ? '' : 's') . '.'
                        : 'Lost mode started. No owners nearby yet — alerts will still go out on schedule.'
                );
            } else {
                rrp_flash_set('error', $result['error'] ?? 'Could not start alert.');
            }
            rrp_redirect('lost.php');
        }
        if ($action === 'lost_found') {
            $result = rrp_mark_lost_found((int) $owner['id'], (int) ($_POST['alert_id'] ?? 0));
            if (!empty($result['ok'])) {
                $alert = rrp_lost_by_id((int) ($_POST['alert_id'] ?? 0));
                $petName = $alert['pet_name'] ?? 'your pet';
                rrp_redirect('rescued.php?pet=' . rawurlencode($petName));
            }
            rrp_flash_set('error', $result['error'] ?? 'Could not mark found.');
            rrp_redirect('dashboard.php');
        }
    }
}

$pets = rrp_pets_by_owner((int) $owner['id']);
$nearbyLost = rrp_lost_inbox_for_owner((int) $owner['id']);
$nav = rrp_owner_nav_context((int) $owner['id']);

// Home: current pet first, today's care at a glance, one tap to Health, Routines or SIPO.
$activeId = $pets ? rrp_page_pet_id($owner, $pets) : 0;
$active = null;
foreach ($pets as $p) {
    if ((int) $p['id'] === $activeId) {
        $active = $p;
    }
}
if (!$active && $pets) {
    $active = $pets[0];
    $activeId = (int) $active['id'];
}
usort($pets, static fn($a, $b) => ((int) $b['id'] === $activeId) <=> ((int) $a['id'] === $activeId));

$hour = (int) rrp_sipo_local_now($owner)->format('G');
$greet = $hour < 5 ? 'Hi' : ($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'));
$name = strtok(trim(rrp_sipo_owner_nickname($owner)), ' ') ?: 'there'; // first name only

$status = null;
$due = [];
$openReminders = [];
$walk = null;
$food = null;
$lostOpen = null;
if ($active) {
    try {
        $status = rrp_vm_health($owner, $active)['status'];
    } catch (Throwable $e) {
    }
    $now = rrp_sipo_local_now($owner)->format('Y-m-d');
    $openReminders = rrp_care_open_reminders($activeId, 20);
    foreach ($openReminders as $r) {
        $local = (new DateTimeImmutable((string) $r['due_at'], new DateTimeZone('UTC')))->setTimezone(rrp_sipo_owner_tz($owner));
        $dupKey = mb_strtolower(trim((string) $r['title'])) . '|' . $local->format('Y-m-d H:i');
        if ($local->format('Y-m-d') <= $now && !isset($due[$dupKey])) { // same title + time once
            $due[$dupKey] = ['title' => $r['title'], 'when' => $local->format('Y-m-d') < $now ? 'Overdue' : $local->format('H:i'), 'late' => $local->format('Y-m-d') < $now];
        }
    }
    try {
        $walk = rrp_walk_summary($owner, $active);
        $food = rrp_food_today($owner, $active);
    } catch (Throwable $e) {
    }
    $lostOpen = rrp_open_lost_for_pet($activeId);
}
$age = $active ? rrp_vm_age_label($active) : null;

// Today's plan: meals, medicines due, the walk goal, anything not set up yet.
$plan = [];
$unset = null;
$daily = [];
if ($active) {
    try {
        foreach (rrp_feed_list($activeId) as $f) {
            if ((int) ($f['active'] ?? 1) !== 1) { continue; }
            $t = substr((string) $f['feed_time'], 0, 5);
            $h = (int) substr($t, 0, 2);
            $plan[] = ['t' => $t, 'icon' => $h < 11 ? 'sunbowl' : ($h < 17 ? 'plate' : 'moon'), 'color' => 'orange', 'title' => (string) ($f['label'] ?: 'Meal'), 'detail' => date('g:i A', strtotime($t)) . (!empty($f['portion_note']) ? ' · ' . $f['portion_note'] : '')];
        }
    } catch (Throwable $e) {
    }
    try {
        // Medicines and supplements with a daily time (medication_schedules), until their end date.
        $ms = rrp_db()->prepare('SELECT name, dose_note, schedule_time, kind FROM medication_schedules WHERE pet_id = ? AND active = 1 AND schedule_time IS NOT NULL AND (ends_on IS NULL OR ends_on >= ?) ORDER BY schedule_time');
        $ms->execute([$activeId, rrp_sipo_local_now($owner)->format('Y-m-d')]);
        foreach ($ms->fetchAll() as $m) {
            $t = substr((string) $m['schedule_time'], 0, 5);
            $plan[] = ['t' => $t, 'icon' => 'pill', 'color' => 'green', 'title' => (string) $m['name'], 'detail' => date('g:i A', strtotime($t)) . (!empty($m['dose_note']) ? ' · ' . $m['dose_note'] : '')];
        }
    } catch (Throwable $e) {
    }
    foreach ($due as $d) {
        $plan[] = ['t' => $d['late'] ? '00:00' : (string) $d['when'], 'icon' => rrp_ui_icon_for_title((string) $d['title']), 'color' => $d['late'] ? 'red' : 'blue', 'title' => (string) $d['title'], 'detail' => $d['late'] ? 'Overdue' : 'Due ' . $d['when']];
    }
    usort($plan, static fn($a, $b) => strcmp($a['t'], $b['t']));
    if ($walk && !empty($walk['goal'])) {
        $plan[] = ['t' => '99', 'icon' => 'walk', 'color' => 'blue', 'title' => 'Walk · ' . (int) $walk['goal'] . ' min', 'detail' => (int) $walk['today_minutes'] . ' min so far today'];
    }
    try {
        foreach (rrp_care_status($owner, $active) as $s0) {
            if (($s0['state'] ?? '') === 'unknown' && !preg_match('/vaccin|rabies|lepto|kennel|bordetella/i', (string) $s0['title'])) { $unset = $s0; break; }
        }
        $daily = rrp_daily_today($owner, $active);
    } catch (Throwable $e) {
    }
}
$dayLabel = rrp_sipo_local_now($owner)->format('l, M j');
$noWeight = $active && empty($active['weight_kg']);
$csrf = rrp_csrf_token();
// Birthday party on Home: the active pet first, else any of the owner's pets born on this day.
$bday = null;
foreach ($active ? array_merge([$active], $pets) : $pets as $bp) {
    $turns = rrp_pet_birthday_today($owner, $bp);
    if ($turns !== null) {
        $bday = ['id' => (int) $bp['id'], 'name' => (string) $bp['name'], 'turns' => $turns, 'photo' => (string) ($bp['image_path'] ?? '')];
        break;
    }
}


rrp_layout_head('Today — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
    'body_class' => 'page-care page-home has-pg-head',
]);
rrp_app_start(['nav' => 'settings']);
?>
<div class="topbar home2-top"><span></span><span></span><?php rrp_coin_badge($owner); ?></div>
<?php if ($bday): ?>
<div class="bday" id="bday" role="dialog" aria-modal="true" aria-labelledby="bdayTitle" hidden data-key="bday-<?= (int) $bday['id'] ?>-<?= rrp_h(rrp_sipo_local_now($owner)->format('Y-m-d')) ?>">
  <div class="bday-sky" aria-hidden="true">
    <?php foreach (['🎈', '🎈', '🎉', '🎈', '🎊', '🎈', '💙', '🎈', '🎉', '🎈', '🧡', '🎈'] as $i => $e): ?>
      <span style="--x:<?= (5 + $i * 8) % 96 ?>%;--d:<?= 5 + ($i % 4) ?>s;--w:<?= ($i * 0.45) ?>s;--s:<?= 1 + ($i % 3) * 0.35 ?>"><?= $e ?></span>
    <?php endforeach; ?>
  </div>
  <div class="bday-card">
    <?php if ($bday['photo'] !== ''): ?><img class="bday-photo" src="<?= rrp_h($bday['photo']) ?>" alt="" /><?php else: ?><div class="bday-cake" aria-hidden="true">🎂</div><?php endif; ?>
    <p class="bday-emoji" aria-hidden="true">🎈 🎂 🎁 🎉</p>
    <h2 id="bdayTitle">Happy birthday, <?= rrp_h($bday['name']) ?>!</h2>
    <p><?= $bday['turns'] > 0 ? rrp_h($bday['name']) . ' turns ' . (int) $bday['turns'] . ' today 🐾' : 'Today is ' . rrp_h($bday['name']) . '’s special day 🐾' ?></p>
    <button type="button" class="ui-btn block" data-bday-close>Thank you, SIPO 💙</button>
  </div>
</div>
<script>
(function () {
  var el = document.getElementById('bday'), key = el.getAttribute('data-key'), seen = false;
  try { seen = localStorage.getItem(key) === '1'; } catch (e) {}
  if (seen && !/[?&]birthday=1/.test(location.search)) return;
  document.body.appendChild(el); // above the Ask SIPO button and the page's own layers
  el.hidden = false;
  function close() { el.classList.add('is-out'); setTimeout(function () { el.hidden = true; }, 300); try { localStorage.setItem(key, '1'); } catch (e) {} }
  el.querySelector('[data-bday-close]').addEventListener('click', close);
  el.addEventListener('click', function (e) { if (e.target === el) close(); });
})();
</script>
<?php endif; ?>

<div class="pad stack home2 page-has-fab">
  <?php rrp_render_flash(); ?>
  <?php if ($nearbyLost): ?>
    <a class="home2-lost" href="lost-alert.php?id=<?= (int) $nearbyLost[0]['id'] ?>">
      <b>Lost nearby: <?= rrp_h($nearbyLost[0]['pet_name']) ?></b><small>Keep an eye out on your walks. Tap for the photo.</small>
    </a>
  <?php endif; ?>

  <?php if (!$pets): ?>
    <header class="pg-head"><div class="pg-head-txt"><h1 class="pg-title">Today</h1><p class="pg-date"><?= rrp_h($dayLabel) ?></p><p class="pg-pet">Hi, <?= rrp_h($name) ?></p></div></header>
    <section class="ui-card">
      <h2>Add your first pet</h2>
      <p class="sub">Tell SIPO your pet’s name and kind. Health, routines and reminders fill in as you chat.</p>
      <p style="margin-top:14px"><a class="ui-btn block" href="si-chat.php?new=1">Add my pet with SIPO</a></p>
    </section>
  <?php else: ?>
    <?php $hasPhoto = !empty($active['image_path']); ?>
    <?php rrp_ui_head('Today', $active, ['date' => $dayLabel, 'sub' => $active['name'] . '’s day', 'layout' => 'today', 'avatar_attrs' => 'data-photo-sheet aria-haspopup="dialog"']); ?>

    <section class="ui-card is-plan">
      <h2>Today’s plan</h2>
      <?php foreach (array_slice($plan, 0, 5) as $p): echo rrp_ui_row($p['icon'], $p['title'], $p['detail'], $p['color']); endforeach; ?>
      <?php if ($unset): echo rrp_ui_row('shield', (string) $unset['title'], 'tell SIPO when last done.', 'green', '', 'si-chat.php'); endif; ?>
      <?php if (!$plan && !$unset): ?>
        <p class="sub">Nothing planned yet. Ask SIPO to plan <?= rrp_h($active['name']) ?>’s routines.</p>
        <a class="ui-add" href="routines.php"><?= rrp_ui_icon('plus', 'blue', 24) ?> Add a routine</a>
      <?php endif; ?>
    </section>

    <?php
    $qt = rrp_quick_today($owner, $active);
    $wUnit = rrp_units($owner)['weight'];
    $hidden = '<input type="hidden" name="csrf" value="' . rrp_h($csrf) . '" /><input type="hidden" name="action" value="quick" /><input type="hidden" name="pet_id" value="' . (int) $activeId . '" />';
    $chip = static fn(string $what, string $icon, string $label, int $n): string
        => rrp_ui_quick_chip($hidden . '<input type="hidden" name="what" value="' . $what . '" />', $what, $icon, $label, $n);
    ?>
    <section class="ui-card quick-log" aria-labelledby="quickTitle">
      <h2 id="quickTitle">Quick log</h2>
      <div class="quick-grid">
        <?= $chip('fed', 'bowl', 'Fed', $qt['fed']) ?>
        <button type="button" class="ui-chip<?= $qt['water'] ? ' is-done' : '' ?>" data-quick-open="qWater" aria-expanded="false"><?= rrp_ui_icon('drop', $qt['water'] ? 'blue' : 'ink', 20) ?><?= $qt['water_ml'] ? $qt['water_ml'] . ' ml' : 'Water' ?></button>
        <?= $chip('pee', 'pee', 'Pee', $qt['pee']) ?>
        <?= $chip('poop', 'poop', 'Poop', $qt['poop']) ?>
        <?= $chip('meds', 'pill', 'Meds', $qt['meds']) ?>
        <button type="button" class="ui-chip<?= $qt['weighed'] ? ' is-done' : '' ?>" data-quick-open="qWeight" aria-expanded="false"><?= rrp_ui_icon('scale', $qt['weighed'] ? 'blue' : 'ink', 20) ?><?= $qt['weighed'] ? 'Weighed' : 'Weigh' ?></button>
      </div>
      <form method="post" class="quick-panel" id="qWater" hidden>
        <?= $hidden ?><input type="hidden" name="what" value="water" />
        <p class="quick-q">How much water did <?= rrp_h($active['name']) ?> get?</p>
        <div class="quick-presets">
          <?php foreach ([50, 100, 250] as $ml): ?><button type="submit" name="ml" value="<?= $ml ?>" class="ui-chip"><?= $ml ?> ml</button><?php endforeach; ?>
        </div>
        <label class="quick-own"><span>Other amount</span><input type="number" name="ml_other" inputmode="numeric" min="1" max="5000" placeholder="ml" /><button type="submit" class="ui-btn sm">Save</button></label>
      </form>
      <form method="post" class="quick-panel" id="qWeight" hidden>
        <?= $hidden ?><input type="hidden" name="what" value="weight" />
        <label class="quick-own"><span><?= rrp_h($active['name']) ?>’s weight today</span><input type="text" name="weight" inputmode="decimal" required placeholder="<?= rrp_h($wUnit) ?>" value="<?= !empty($active['weight_kg']) ? rrp_h(rrp_units_num(rrp_weight_show((float) $active['weight_kg'], $owner))) : '' ?>" /><b><?= rrp_h($wUnit) ?></b><button type="submit" class="ui-btn sm">Save</button></label>
      </form>
    </section>
    <script>
    (function () {
      // Delegated: the "Log weight" button further down opens the same box.
      document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-quick-open]');
        if (!b) return;
        var id = b.getAttribute('data-quick-open'), p = document.getElementById(id), open = p.hidden;
        document.querySelectorAll('.quick-panel').forEach(function (x) { x.hidden = true; });
        document.querySelectorAll('[data-quick-open]').forEach(function (x) { x.setAttribute('aria-expanded', 'false'); });
        p.hidden = !open;
        document.querySelectorAll('[data-quick-open="' + id + '"]').forEach(function (x) { x.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) { p.scrollIntoView({block: 'nearest', behavior: 'smooth'}); if (id === 'qWeight') p.querySelector('input[name=weight]').focus(); }
      });
    })();
    </script>

    <?php if ($noWeight): ?>
      <section class="ui-card ui-split">
        <span class="ui-split" style="gap:14px"><?= rrp_ui_icon('scale', 'blue', 34) ?><b class="ui-wprompt">Add <?= rrp_h($active['name']) ?>’s weight to get a calorie target</b></span>
        <button type="button" class="ui-btn sm" data-quick-open="qWeight" aria-expanded="false">Log weight</button>
      </section>
    <?php endif; ?>

    <section class="ui-card">
      <div class="ui-row" style="border:0;padding-top:4px"><?= rrp_ui_icon('walk', 'blue', 34) ?><span class="ui-row-txt"><b style="color:var(--blue)"><?= (int) ($walk['today_minutes'] ?? 0) ?> min today</b></span><a class="ui-link" href="walk.php">Start a walk</a></div>
      <div class="ui-row"><?= rrp_ui_icon('plate', 'blue', 34) ?><span class="ui-row-txt"><b class="ui-kcal"><?php if ($noWeight): ?>Add weight to see today’s food target<?php elseif (!empty($food['target_kcal'])): ?><span><?= (int) ($food['eaten_kcal'] ?? 0) ?> of <?= (int) $food['target_kcal'] ?> kcal</span> today<?php if (!empty($food['unknown_meals'])): ?> · <?= (int) $food['unknown_meals'] ?> meal<?= $food['unknown_meals'] == 1 ? '' : 's' ?> without kcal<?php endif; ?><?php else: ?><span><?= (int) ($food['eaten_kcal'] ?? 0) ?> kcal</span> today<?php endif; ?></b></span></div>
      <?php if (!$openReminders): ?>
        <p class="ui-banner" style="margin-top:6px"><?= rrp_ui_icon('info', 'orange', 26) ?><span>No routines set up yet. Tell SIPO when <?= rrp_h($active['name']) ?> was last vaccinated.</span></p>
      <?php elseif (!$due): $nx = $openReminders[0]; $nxAt = (new DateTimeImmutable((string) $nx['due_at'], new DateTimeZone('UTC')))->setTimezone(rrp_sipo_owner_tz($owner)); ?>
        <p class="ui-banner is-calm" style="margin-top:6px"><?= rrp_ui_icon('info', 'blue', 26) ?><span>Nothing due today. Next: <?= rrp_h((string) $nx['title']) ?>, <?= rrp_h($nxAt->format('M j')) ?>.</span></p>
      <?php endif; ?>
    </section>

    <form method="post" enctype="multipart/form-data" id="petPhotoForm" hidden>
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="action" value="pet_photo" /><input type="hidden" name="pet_id" value="<?= (int) $activeId ?>" />
      <input id="petPhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/heic" data-crop hidden />
    </form>
    <dialog class="photo-sheet" id="photoSheet" aria-labelledby="photoSheetTitle">
      <p class="photo-sheet-title" id="photoSheetTitle"><?= rrp_h($active['name']) ?>’s photo</p>
      <label class="photo-sheet-btn" for="petPhoto"><?= $hasPhoto ? 'Choose a new photo' : 'Take or choose a photo' ?></label>
      <?php if ($hasPhoto): ?>
        <button type="button" class="photo-sheet-btn" data-crop-adjust="petPhoto" data-src="<?= rrp_h($active['image_path']) ?>">Adjust this photo</button>
        <button type="submit" class="photo-sheet-btn is-danger" form="petPhotoForm" name="remove" value="1">Remove photo</button>
      <?php endif; ?>
      <button type="button" class="photo-sheet-btn is-cancel" data-sheet-close>Cancel</button>
    </dialog>
    <script>
    (function () {
      var sheet = document.getElementById('photoSheet'), file = document.getElementById('petPhoto');
      function open() { sheet.showModal ? sheet.showModal() : sheet.setAttribute('open', ''); }
      document.querySelector('[data-photo-sheet]').addEventListener('click', open);
      if (/[?&]photo=1/.test(location.search)) open();
      sheet.addEventListener('click', function (e) { if (e.target === sheet || e.target.closest('[data-sheet-close],[data-crop-adjust],label')) sheet.close(); });
      file.addEventListener('change', function () { if (file.files && file.files.length && !file.hasAttribute('data-crop')) file.form.submit(); });
    })();
    </script>
  <?php endif; ?>
</div>
<?php
rrp_app_end(['nav' => 'settings', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active']]);
