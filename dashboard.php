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
$walk = null;
$food = null;
$lostOpen = null;
if ($active) {
    try {
        $status = rrp_vm_health($owner, $active)['status'];
    } catch (Throwable $e) {
    }
    $now = rrp_sipo_local_now($owner)->format('Y-m-d');
    foreach (rrp_care_open_reminders($activeId, 20) as $r) {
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

rrp_layout_head('Home — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
    'body_class' => 'page-care page-home',
]);
rrp_app_start(['nav' => 'settings']);
?>
<div class="topbar home2-top">
  <a href="dashboard.php" aria-label="SIPAW home" class="home2-logo"><?php rrp_logo_wordmark(); ?></a>
  <?php rrp_coin_badge($owner); ?>
</div>

<div class="pad stack home2">
  <?php rrp_render_flash(); ?>
  <div class="home2-hello">
    <h1><?= rrp_h($greet) ?>, <?= rrp_h($name) ?></h1>
    <p class="sub"><?= $active ? 'Here is ' . rrp_h($active['name']) . '’s day. Ask SIPO anything.' : 'Let’s meet your pet. SIPO sets everything up with you.' ?></p>
  </div>

  <?php if ($nearbyLost): ?>
    <a class="home2-lost" href="lost-alert.php?id=<?= (int) $nearbyLost[0]['id'] ?>">
      <b>🚨 Lost nearby: <?= rrp_h($nearbyLost[0]['pet_name']) ?></b><small>Keep an eye out on your walks. Tap for the photo.</small>
    </a>
  <?php endif; ?>

  <?php if (!$pets): ?>
    <section class="care-card home2-empty">
      <h2>Add your first pet 🐾</h2>
      <p class="sub">Tell SIPO your pet’s name and kind. Health, routines and reminders fill in as you chat.</p>
      <a class="btn primary" href="si-chat.php?new=1">Add my pet with SIPO</a>
    </section>
  <?php else: ?>
    <section class="care-card home2-hero has-ears">
      <?php $hasPhoto = !empty($active['image_path']); ?>
      <button type="button" class="home2-photo" data-photo-sheet aria-haspopup="dialog" aria-label="<?= $hasPhoto ? 'Change ' . rrp_h($active['name']) . '’s photo' : 'Add a photo of ' . rrp_h($active['name']) ?>">
        <?php if ($hasPhoto): ?>
          <img src="<?= rrp_h($active['image_path']) ?>" alt="" />
        <?php else: ?>
          <svg viewBox="0 0 200 200" aria-hidden="true"><use href="#<?= ($active['type'] ?? '') === 'cat' ? 'pet-cat' : 'pet-dog' ?>"/></svg>
        <?php endif; ?>
        <span class="home2-cam" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 8h3l2-3h6l2 3h3v11H4z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="2.2"/></svg></span>
      </button>
      <div class="home2-info">
        <h2><?= rrp_h($active['name']) ?></h2>
        <p class="sub"><?= rrp_h(rrp_pet_type_label($active)) ?><?= $active['breed'] ? ' · ' . rrp_h($active['breed']) : '' ?><?= $age ? ' · ' . rrp_h($age) : '' ?></p>
        <?php if ($lostOpen): ?>
          <a class="home2-status is-lost" href="lost.php">Lost mode is on</a>
        <?php elseif ($status): ?>
          <a class="home2-status is-<?= rrp_h($status['state']) ?>" href="care.php"><?= rrp_h($status['headline']) ?></a>
        <?php endif; ?>
      </div>
      <div class="home2-actions">
        <a class="btn outline" href="pet-profile.php?id=<?= (int) $activeId ?>">Profile</a>
      </div>
      <form method="post" enctype="multipart/form-data" id="petPhotoForm" hidden>
        <input type="hidden" name="csrf" value="<?= rrp_h(rrp_csrf_token()) ?>" /><input type="hidden" name="action" value="pet_photo" /><input type="hidden" name="pet_id" value="<?= (int) $activeId ?>" />
        <input id="petPhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/heic" data-crop hidden />
      </form>
    </section>

    <?php /* Tap the photo: one standard sheet, like any app (take or choose a photo, adjust, remove). */ ?>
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
      document.querySelector('[data-photo-sheet]').addEventListener('click', function () { sheet.showModal ? sheet.showModal() : sheet.setAttribute('open', ''); });
      sheet.addEventListener('click', function (e) { if (e.target === sheet || e.target.closest('[data-sheet-close],[data-crop-adjust],label')) sheet.close(); });
      // The crop step fills the file input, then the form is sent.
      file.addEventListener('change', function () { if (file.files && file.files.length && !file.hasAttribute('data-crop')) file.form.submit(); });
    })();
    </script>


    <nav class="home2-tiles has-sipo" aria-label="Sections">
      <a href="care.php" class="t-health"><img src="<?= rrp_h(rrp_sipo_role_url('doctor')) ?>" alt="" width="84" height="84" /><b>Health</b><small>Vaccines, labs, weight</small></a>
      <a href="routines.php" class="t-routines"><img src="<?= rrp_h(rrp_sipo_role_url('plain')) ?>" alt="" width="84" height="84" /><b>Routines</b><small>What is due</small></a>
      <a href="finance.php" class="t-money"><img src="<?= rrp_h(rrp_sipo_role_url('accountant')) ?>" alt="" width="84" height="84" /><b>Expenses</b><small>What you spend</small></a>
      <a href="lost.php" class="t-lost<?= $lostOpen ? ' is-lost' : '' ?>"><img src="<?= rrp_h(rrp_sipo_role_url('police')) ?>" alt="" width="84" height="84" /><b>Lost pet</b><small><?= $lostOpen ? 'Lost mode is on' : 'One tap to start' ?></small></a>
    </nav>

    <section class="care-card">
      <h3 class="label">Today</h3>
      <ul class="rt-list">
        <?php foreach (array_slice(array_values($due), 0, 4) as $d): ?>
          <li><span class="rt-when data<?= $d['late'] ? ' is-late' : '' ?>"><?= rrp_h($d['when']) ?></span><b class="rt-title"><?= rrp_h((string) $d['title']) ?></b></li>
        <?php endforeach; ?>
        <?php if (!$due): ?><li><span class="rt-when data">✓</span><b class="rt-title">Nothing due today</b><a class="link" href="routines.php">See all</a></li><?php endif; ?>
        <?php if ($walk): ?>
          <li><span class="rt-when data"><?= (int) $walk['today_minutes'] ?><?= $walk['goal'] ? '/' . (int) $walk['goal'] : '' ?> min</span><b class="rt-title">🦮 Walks</b><a class="link" href="walk.php">Start a walk</a></li>
        <?php endif; ?>
        <?php if ($food): ?>
          <li><span class="rt-when data"><?= (int) $food['eaten_kcal'] ?> kcal</span><b class="rt-title">🍽️ Food<?= $food['percent'] !== null ? ' · ' . (int) $food['percent'] . '% of the day' : '' ?></b><a class="link" href="care.php#sec-food">Details</a></li>
        <?php endif; ?>
      </ul>
    </section>
  <?php endif; ?>
</div>
<?php
rrp_app_end(['nav' => 'settings', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active']]);
