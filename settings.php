<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

// Settings hub (left tab): profile, pets, home area, Lost mode, plan, help.
$owner = rrp_require_owner();
$pets = rrp_pets_by_owner((int) $owner['id']);
$nav = rrp_owner_nav_context((int) $owner['id']);
$plan = rrp_owner_plan($owner);
$canAdd = rrp_vm_pet_switcher($owner)['can_add'];
$initial = strtoupper(substr((string) ($owner['name'] ?? 'U'), 0, 1));
$pwError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && rrp_verify_csrf($_POST['csrf'] ?? null)) {
    $act = (string) ($_POST['act'] ?? '');
    if ($act === 'password') {
        $r = rrp_owner_change_password((int) $owner['id'], (string) ($_POST['current'] ?? ''), (string) ($_POST['new'] ?? ''), (string) ($_POST['new2'] ?? ''));
        if (!empty($r['ok'])) {
            rrp_flash_set('ok', 'Password changed 🔒 Other devices were logged out.');
            rrp_redirect('settings.php');
        }
        $pwError = $r['error'] ?? 'Could not change it.';
    } elseif ($act === 'timezone') {
        $tz = rrp_auth_clean_timezone((string) ($_POST['tz'] ?? ''));
        $auto = !empty($_POST['auto']) ? 1 : 0;
        if ($tz !== null) {
            rrp_db()->prepare('UPDATE owners SET timezone = ?, timezone_auto = ? WHERE id = ?')->execute([$tz, $auto, (int) $owner['id']]);
            rrp_flash_set('ok', 'Time zone saved: ' . $tz . ($auto ? ' (follows your phone)' : ' (fixed)'));
        }
        rrp_redirect('settings.php#timezone');
    } elseif ($act === 'skin') {
        rrp_ui_set_skin((string) ($_POST['skin'] ?? RRP_UI_DEFAULT_SKIN), (int) $owner['id']);
        rrp_flash_set('ok', 'Look changed ✨');
        rrp_redirect('settings.php#appearance');
    } elseif ($act === 'profile') {
        $r = rrp_onb_save_profile($owner, $_POST, false);
        rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok']) ? 'Profile saved 💙' : ($r['error'] ?? 'Could not save.'));
        rrp_redirect('settings.php#profile');
    } elseif ($act === 'photo') {
        try {
            if (!empty($_POST['remove'])) {
                $path = rrp_save_pet_image(null, null, 'owners');
                rrp_db()->prepare('UPDATE owners SET avatar_path = NULL WHERE id = ?')->execute([(int) $owner['id']]);
                rrp_flash_set('ok', 'Photo removed.');
            } else {
                $path = rrp_save_pet_image($_FILES['photo'] ?? null, $owner['avatar_path'] ?? null, 'owners');
                if ($path) {
                    rrp_db()->prepare('UPDATE owners SET avatar_path = ? WHERE id = ?')->execute([$path, (int) $owner['id']]);
                    rrp_flash_set('ok', 'Photo saved 💙');
                } else {
                    rrp_flash_set('error', 'Choose a photo first.');
                }
            }
        } catch (Throwable $e) {
            rrp_flash_set('error', $e->getMessage());
        }
        rrp_redirect('settings.php#profile');
    } elseif ($act === 'report_pref') {
        $on = !empty($_POST['report_weekly']) ? 1 : 0;
        rrp_db()->prepare('UPDATE owners SET report_weekly = ? WHERE id = ?')->execute([$on, (int) $owner['id']]);
        rrp_flash_set('ok', $on ? 'Weekly health report is on 📬 It arrives on Sundays.' : 'Weekly health report is off.');
        rrp_redirect('settings.php#reports');
    } elseif ($act === 'report_test') {
        $r = rrp_report_send($owner);
        rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok'])
            ? 'Sent! Check your inbox (and spam) for your health report.'
            : 'We could not send the email right now. Please try again in a little while.');
        if (empty($r['ok'])) {
            error_log('settings report_test: ' . ($r['error'] ?? 'failed'));
        }
        rrp_redirect('settings.php#reports');
    } elseif ($act === 'delete_request') {
        $r = rrp_account_delete_request($owner);
        rrp_flash_set(!empty($r['ok']) ? 'ok' : 'error', !empty($r['ok'])
            ? 'Check your email: we sent a link to confirm deleting the account. It works for 30 minutes.'
            : ($r['error'] ?? 'Could not send the email.'));
        rrp_redirect('settings.php#danger');
    }
}
$csrf = rrp_csrf_token();

rrp_layout_head('Settings — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
    'body_class' => 'page-care page-settings has-pg-head',
]);
rrp_app_start(['nav' => 'settings']);
$meName = trim((string) ($owner['nickname'] ?? '')) ?: (string) ($owner['name'] ?? 'You');
$chev = '<svg class="st-chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>';
$row = static function (string $href, string $icon, string $color, string $title, string $detail = '') use ($chev): string {
    return '<a class="ui-row st-row" href="' . rrp_h($href) . '"><span class="ui-tile t-' . $color . '">' . rrp_ui_icon($icon, $color, 22) . '</span><span class="ui-row-txt"><b>' . rrp_h($title) . '</b>' . ($detail !== '' ? '<small>' . rrp_h($detail) . '</small>' : '') . '</span>' . $chev . '</a>';
};
?>
<div class="topbar"><span></span><span></span><?php rrp_coin_badge($owner); ?></div>
<div class="pad stack care-page page-has-fab">
  <?php rrp_render_flash(); ?>
  <?php rrp_ui_head('Settings', ['id' => 0, 'name' => $meName, 'image_path' => $owner['avatar_path'] ?? null], ['layout' => 'center', 'avatar_attrs' => 'data-me-photo']); ?>
  <p class="st-email"><?= rrp_h((string) ($owner['email'] ?? '')) ?></p>

  <?php if ($pets): ?>
    <a class="ui-btn red block" href="lost.php"><?= rrp_ui_icon('alert', 'ink', 20) ?><?= $nav['lost_active'] ? 'Lost mode is on. Open it' : 'My pet is lost' ?></a>
  <?php endif; ?>

  <section class="ui-card st-card">
    <h2>My pets</h2>
    <?php foreach ($pets as $p): ?>
      <a class="ui-row st-row" href="pet-profile.php?id=<?= (int) $p['id'] ?>"><?= rrp_ui_avatar($p, 'sm', 'tabindex="-1"') ?><span class="ui-row-txt"><b><?= rrp_h($p['name']) ?></b><small><?= rrp_h(ucfirst((string) ($p['type'] ?? ''))) ?><?= !empty($p['breed']) ? ' · ' . rrp_h($p['breed']) : '' ?></small></span><?= $chev ?></a>
    <?php endforeach; ?>
    <?php if ($canAdd): ?>
      <a class="ui-add" href="si-chat.php?new=1"><?= rrp_ui_icon('plus', 'blue', 20) ?>Add a new pet</a>
    <?php else: ?>
      <p class="ui-note"><?= rrp_ui_icon('info', 'orange', 16) ?> Free includes 1 pet. <a class="ui-link" href="plus.php">Plus adds up to 3</a></p>
    <?php endif; ?>
  </section>

  <section class="ui-card st-card">
    <h2>App</h2>
    <?= $row('alerts.php', 'bell', 'orange', 'Notifications', $nav['unread'] ? (int) $nav['unread'] . ' unread' : 'All caught up') ?>
    <?= $row('area.php', 'pin', 'red', 'Home area', 'Used for nearby Lost pet alerts') ?>
    <?= $row('billing.php', 'wallet', 'green', 'Plus and billing', $plan === 'plus' ? 'Plan, payments and receipts' : 'Subscribe, payments and receipts') ?>
    <?= $row('rewards.php', 'paw', 'orange', 'Rewards', 'Paw coins and invite friends') ?>
    <?= $row('tour.php', 'bulb', 'blue', 'Take the tour', 'See what SIPAW can do') ?>
    <?= $row('support.php', 'chat', 'blue', 'Help and support', 'We reply within 7 days') ?>
    <?php if (rrp_is_super_owner($owner)): ?><?= $row(rrp_asset('admin/'), 'shield', 'green', 'Admin') ?><?php endif; ?>
  </section>

  <section class="ui-card st-card" id="profile">
    <h2>Your profile</h2>
    <form method="post" enctype="multipart/form-data" id="photoForm" hidden>
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="photo" />
      <input id="pfPhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-crop hidden />
      <button type="submit" name="remove" value="1" id="pfRemove">Remove</button>
    </form>
    <form method="post" class="st-form">
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="profile" />
      <label>Name<input name="name" required maxlength="80" value="<?= rrp_h($meName) ?>" autocomplete="nickname" /></label>
      <?php $pfCode = rrp_onb_country_code((string) ($owner['country'] ?? '')); ?>
      <label>Country<select name="country">
        <option value="">Not set</option>
        <?php foreach (rrp_onb_countries() as $code => $cname): ?><option value="<?= rrp_h($code) ?>" <?= $pfCode === $code ? 'selected' : '' ?>><?= rrp_h($cname) ?></option><?php endforeach; ?>
      </select></label>
      <label>City<input name="city" maxlength="80" value="<?= rrp_h((string) ($owner['city'] ?? '')) ?>" autocomplete="address-level2" /></label>
      <button class="ui-btn block" type="submit">Save profile</button>
    </form>
    <?php if (!empty($owner['avatar_path'])): ?><p class="st-links"><button type="button" class="ui-link st-linkbtn" data-crop-adjust="pfPhoto" data-src="<?= rrp_h($owner['avatar_path']) ?>">Adjust photo</button><button type="submit" form="photoForm" name="remove" value="1" class="ui-link st-linkbtn is-red">Remove photo</button></p><?php endif; ?>
    <?= $row('account.php', 'doc', 'blue', 'Phone and address', 'Shown only on a Lost pet poster if you choose') ?>
  </section>

  <section class="ui-card st-card" id="reports">
    <h2>Health report by email</h2>
    <form method="post" class="ui-toggle">
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="report_pref" />
      <span><b>Weekly report</b><small>Every Sunday: walks, potty, weight, vaccines and lab flags</small></span>
      <?php $on = !empty($owner['report_weekly']); ?>
      <?php if (!$on): ?><input type="hidden" name="report_weekly" value="1" /><?php endif; ?>
      <button type="submit" class="ui-switch" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="Weekly report"></button>
    </form>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="report_test" />
      <button type="submit" class="ui-add st-linkbtn"><?= rrp_ui_icon('doc', 'blue', 20) ?>Send me one now</button>
    </form>
  </section>

  <?php $tzNow = (string) ($owner['timezone'] ?? '') ?: rrp_sipo_owner_tz($owner)->getName(); $tzAuto = (int) ($owner['timezone_auto'] ?? 1) === 1; ?>
  <details class="ui-card st-card st-more" id="timezone">
    <summary><span class="ui-tile t-blue"><?= rrp_ui_icon('calendar', 'blue', 22) ?></span><span class="ui-row-txt"><b>Time zone</b><small><?= rrp_h(str_replace('_', ' ', $tzNow)) ?> · <?= rrp_h(rrp_sipo_local_now($owner)->format('H:i')) ?> now<?= $tzAuto ? ' · follows your phone' : '' ?></small></span><?= $chev ?></summary>
    <form method="post" class="st-form">
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="timezone" />
      <label>Zone<select name="tz">
        <?php foreach (DateTimeZone::listIdentifiers() as $z): ?><option value="<?= rrp_h($z) ?>"<?= $z === $tzNow ? ' selected' : '' ?>><?= rrp_h(str_replace('_', ' ', $z)) ?></option><?php endforeach; ?>
      </select></label>
      <label class="st-check"><input type="checkbox" name="auto" value="1"<?= $tzAuto ? ' checked' : '' ?> /> Follow my phone’s time zone</label>
      <button class="ui-btn block" type="submit">Save time zone</button>
    </form>
  </details>

  <details class="ui-card st-card st-more" <?= $pwError ? 'open' : '' ?>>
    <summary><span class="ui-tile t-orange"><?= rrp_ui_icon('shield', 'orange', 22) ?></span><span class="ui-row-txt"><b>Change password</b><small>At least 8 characters</small></span><?= $chev ?></summary>
    <?php if ($pwError): ?><div class="flash flash-error" role="alert"><?= rrp_h($pwError) ?></div><?php endif; ?>
    <form method="post" class="st-form">
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="password" />
      <label>Current password<input type="password" name="current" required autocomplete="current-password" /></label>
      <label>New password<input type="password" name="new" required minlength="8" autocomplete="new-password" /></label>
      <label>Repeat new password<input type="password" name="new2" required minlength="8" autocomplete="new-password" /></label>
      <button class="ui-btn block" type="submit">Save password</button>
    </form>
    <p class="ui-note">Forgot it? <a class="ui-link" href="forgot-password.php">Get a reset link by email</a></p>
  </details>

  <a class="ui-btn block st-logout" href="logout.php">Log out</a>

  <section class="ui-card st-card st-danger" id="danger">
    <h2>Delete my account</h2>
    <p class="sub">This removes your profile, every pet, chats with SIPO, health records, routines, posts and paw coins for good. It cannot be undone.</p>
    <ol class="st-steps"><li>Tap the button. We email <?= rrp_h((string) ($owner['email'] ?? 'you')) ?> a link.</li><li>Open the link within 30 minutes.</li><li>Type DELETE to confirm.</li></ol>
    <form method="post" data-confirm-delete>
      <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="act" value="delete_request" />
      <button class="ui-btn block st-del" type="submit">Delete my account…</button>
    </form>
  </section>
  <p class="st-legal"><a class="ui-link" href="legal.php">Terms and privacy</a></p>
</div>
<script>
(function () {
  var b = document.querySelector('[data-me-photo]'), f = document.getElementById('pfPhoto');
  if (b && f) b.addEventListener('click', function () { f.click(); });
  // The crop step fills the file input; then the photo form is sent.
  f && f.addEventListener('change', function () { if (f.files && f.files.length && !f.hasAttribute('data-crop')) f.form.submit(); });
})();
</script>
<?php
rrp_app_end(['nav' => 'settings', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active']]);
