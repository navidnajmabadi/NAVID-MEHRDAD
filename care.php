<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/views/health_dashboard.php';

// Health dashboard for the current pet (brief §A + manual dashboards).
$owner = rrp_require_owner();
$pets = rrp_pets_by_owner((int) $owner['id']);
$nav = rrp_owner_nav_context((int) $owner['id']);
$petId = $pets ? rrp_page_pet_id($owner, $pets) : 0;
$pet = $petId ? rrp_pet_by_id($petId, (int) $owner['id']) : null;
if ($pets && !$pet) {
    // Current pet was archived or never set: show the first pet instead of a blank page.
    $pet = $pets[0];
    rrp_sipo_set_current_pet((int) $owner['id'], (int) $pet['id']);
}
if (!$pet) {
    // No pet yet: a clear empty state instead of bouncing to chat.
    rrp_layout_head('Health — SIPAW', [
        'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
        'body_class' => 'page-care',
    ]);
    rrp_app_start(['nav' => 'health']);
    ?>
<div class="topbar care-top"><div class="center" style="text-align:left"><h2>Health</h2></div><?php rrp_coin_badge($owner); ?></div>
<div class="pad stack care-page">
  <section class="care-status">
    <div>
      <h2>No pet yet 🐾</h2>
      <p class="sub">Tell SIPO your pet's name and kind. The health dashboard (routines, vaccines, medicines, labs, food) fills in as you chat.</p>
      <a class="btn primary" href="si-chat.php?new=1" style="margin-top:12px">Add my pet with SIPO</a>
    </div>
  </section>
</div>
<?php
    rrp_app_end(['nav' => 'health', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active']]);
    exit;
}
$petId = (int) $pet['id'];

$locked = rrp_access($owner)['readonly']; // trial over, no Plus: Health is look-only
$newLink = null;
if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST' && rrp_verify_csrf($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'share') {
        $r = rrp_share_create($owner, $pet);
        if (!empty($r['ok'])) {
            $_SESSION['share_once'] = $r['url'];
        } else {
            rrp_flash_set('error', $r['error'] ?? 'Could not create the link.');
        }
    } elseif ($action === 'revoke') {
        rrp_share_revoke($owner, (int) ($_POST['id'] ?? 0));
        rrp_flash_set('ok', 'Link turned off.');
    }
    rrp_redirect('care.php#share'); // back to the vet link card, not the top of the page
}
if (!empty($_SESSION['share_once'])) {
    $newLink = (string) $_SESSION['share_once'];
    unset($_SESSION['share_once']);
}

$vm = rrp_vm_health($owner, $pet);
$thread = rrp_sipo_thread_for_pet((int) $owner['id'], (int) $pet['id']);
$links = rrp_share_list((int) $pet['id']);
$csrf = rrp_csrf_token();

rrp_layout_head('Health — SIPAW', [
    'extra_head' => '<link rel="stylesheet" href="' . rrp_h(rrp_asset('assets/css/care.css', true)) . '" />',
    'body_class' => 'page-care has-pg-head',
]);
rrp_app_start(['nav' => 'health']);
?>
<div class="topbar care-top"><span></span><span></span><?php rrp_coin_badge($owner); ?></div>
<div class="pad stack care-page">
  <?php rrp_render_flash(); ?>
  <?php rrp_ui_head('Health', $pet, ['layout' => 'center']); ?>
  <?php
    $uiAge = rrp_vm_age_label($pet);
    $uiVax = [];
    try { $q = rrp_db()->prepare('SELECT name, given_on, next_due FROM vaccination_records WHERE pet_id = ? ORDER BY COALESCE(given_on, created_at) DESC LIMIT 3'); $q->execute([(int) $pet['id']]); $uiVax = $q->fetchAll(); } catch (Throwable $e) {}
    $uiSpent = null;
    try {
        require_once __DIR__ . '/lib/finance.php';
        $sp = rrp_expense_summary($owner, $pet, 12);
        foreach (array_reverse($sp['months']) as $mo) { if ($mo['total'] > 0) { $uiSpent = ($sp['currency'] ?? 'USD') . ' ' . number_format((float) $mo['total'], $mo['total'] >= 100 ? 0 : 2) . ' spent in ' . date('F', strtotime($mo['month'] . '-01')); break; } }
    } catch (Throwable $e) {}
    $uiWeight = !empty($pet['weight_kg']) ? rrp_fmt_weight((float) $pet['weight_kg']) : null;
  ?>
  <div class="ui-stack hs">
    <div class="ui-stat"><?= rrp_ui_icon('scale', 'blue', 30) ?><span class="ui-stat-txt"><b>Weight —<?= $uiWeight ? ' ' . rrp_h($uiWeight) : '' ?></b><?php if (!$uiWeight): ?><em>not recorded</em><span>Weight needed to estimate calories</span><?php endif; ?></span><a class="ui-btn sm" href="si-chat.php?ask=health">Log weight</a></div>
    <div class="ui-stat is-one"><?= rrp_ui_icon('calendar', 'orange', 30) ?><span class="ui-stat-txt"><b class="is-light">Age · <?= $uiAge ? rrp_h($uiAge) : 'Not set' ?></b></span><?php if (!$uiAge): ?><a class="ui-addlink" href="pet-profile.php?id=<?= (int) $pet['id'] ?>">+ Add</a><?php endif; ?></div>
    <div class="ui-stat"><?= rrp_ui_icon('syringe', 'orange', 30) ?><span class="ui-stat-txt"><b>Vaccines</b><span><?= $uiVax ? rrp_h(implode(', ', array_map(static fn($v) => $v['name'] . (!empty($v['given_on']) ? ' (' . date('j M Y', strtotime((string) $v['given_on'])) . ')' : ''), $uiVax))) : 'No vaccines recorded yet — add ' . rrp_h($pet['name']) . '’s first vaccines' ?></span></span><a class="ui-addlink" href="health-care.php">+ Add</a></div>
    <div class="ui-stat"><?= rrp_ui_icon('stethoscope', 'orange', 30) ?><span class="ui-stat-txt"><b>Vet visits</b><span>No vet visits recorded</span></span></div>
    <a class="ui-stat" href="finance.php?pet=<?= (int) $pet['id'] ?>"><?= rrp_ui_icon('receipt', 'orange', 30) ?><span class="ui-stat-txt"><b>Spending</b><span><?= $uiSpent ? rrp_h($uiSpent) : 'Nothing spent yet' ?></span></span></a>
    <?php if (!$uiWeight && !$uiVax): ?><p class="ui-foot"><?= rrp_ui_icon('info', 'orange', 16) ?> No health records yet — add <?= rrp_h($pet['name']) ?>’s weight and first vet visit.</p><?php endif; ?>
  </div>
  <nav class="daily-tabs" aria-label="Health sections">
    <a href="care.php" aria-current="page">Health</a><?php if (!$locked): ?><a href="daily.php">Daily</a><?php endif; ?>
  </nav>

  <?php if ($locked): ?>
    <div class="care-card lock-note" role="status">
      <h3 class="label">Your trial has ended</h3>
      <p class="sub">You can still look at <?= rrp_h($pet['name']) ?>'s health records here, but only to read them. Subscribe to Plus to ask SIPO, add records and use everything else.</p>
      <a class="btn primary" href="billing.php?trial=ended">See Billing and subscribe</a>
    </div>
  <?php endif; ?>

  <?php if (!$locked): ?>
  <div class="care-actions">
    <label class="btn primary care-upload">
      <input type="file" id="careFile" accept="image/jpeg,image/png,image/webp,application/pdf" multiple hidden />
      <svg aria-hidden="true"><use href="#i-doc"/></svg><span>Add lab reports or a label</span>
    </label>
    <a class="btn outline" href="si-chat.php?ask=health">Ask SIPO</a>
    <a class="btn outline" href="health-care.php">Edit records</a>
  </div>
  <?php endif; ?>
  <p class="meta" id="careUploadNote" aria-live="polite"<?= $locked ? ' hidden' : '' ?>>Photos or PDFs (several at once, any order), up to 10 MB each. SIPO saves the numbers and deletes the file.</p>

  <?php $top = rrp_vm_health_top($owner, $pet, $vm); rrp_view_health_top($top); ?>
  <?php rrp_view_health_dashboard($vm, $locked); ?>

  <section class="care-card" id="sec-activity">
    <h3 class="label">Activity · last 7 days</h3>
    <?php if ($top['walk'] && $top['walk']['week_minutes'] > 0): ?>
      <?php rrp_view_bar_chart(array_map(static fn($d) => ['label' => substr($d['dow'], 0, 2), 'value' => $d['minutes']], $top['walk']['week']), 'min', $top['walk']['goal'] ? (float) $top['walk']['goal'] : null); ?>
      <p class="meta"><?= (int) $top['walk']['week_minutes'] ?> min · <?= rrp_h(rrp_fmt_distance((float) $top['walk']['week_km'])) ?> this week<?= $top['walk']['goal'] ? ' · goal ' . (int) $top['walk']['goal'] . ' min a day' : '' ?></p>
    <?php else: ?>
      <p class="sub">No walks logged this week. <a class="link" href="walk.php">Start a walk</a> or tell SIPO.</p>
    <?php endif; ?>
  </section>

  <section class="care-card" id="sec-spending">
    <h3 class="label">Spending on <?= rrp_h($pet['name']) ?> · last 6 months</h3>
    <?php $sp = $top['spend']; if ($sp && array_sum(array_column($sp['months'], 'total')) > 0): ?>
      <?php rrp_view_bar_chart(array_map(static fn($m) => ['label' => $m['label'], 'value' => round($m['total'])], $sp['months']), $sp['currency']); ?>
      <p class="meta">This year <?= rrp_h(($top['money'])($sp['year'], $sp['currency'])) ?><?php foreach ($sp['by_category'] as $c => $v): ?> · <?= rrp_h(RRP_EXPENSE_CATEGORIES[$c] ?? $c) ?> <?= rrp_h(($top['money'])($v, $sp['currency'])) ?><?php endforeach; ?></p>
      <a class="link" href="finance.php">Open Expenses</a>
    <?php else: ?>
      <p class="sub">No spending yet. Tell SIPO "I spent 30 on food" or add it in <a class="link" href="finance.php">Expenses</a>.</p>
    <?php endif; ?>
  </section>

  <?php if (!$locked): ?>
  <section class="care-card" id="share">
    <h3 class="label">Share with your vet</h3>
    <p class="sub">A private, read-only link to this page. Works for <?= RRP_SHARE_DAYS ?> days; turn it off anytime.</p>
    <?php if ($newLink): ?>
      <div class="care-sharebox">
        <input type="text" readonly value="<?= rrp_h($newLink) ?>" id="shareUrl" aria-label="Share link" />
        <button type="button" class="btn primary" id="copyShare">Copy</button>
      </div>
      <p class="meta">Copy it now — for privacy it is shown only once.</p>
    <?php endif; ?>
    <form method="post"><input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="action" value="share" />
      <button class="btn outline" type="submit">Create vet link</button></form>
    <?php foreach ($links as $l): ?>
      <form method="post" class="care-linkrow">
        <input type="hidden" name="csrf" value="<?= rrp_h($csrf) ?>" /><input type="hidden" name="action" value="revoke" /><input type="hidden" name="id" value="<?= (int) $l['id'] ?>" />
        <span class="meta">Link from <?= rrp_h(substr((string) $l['created_at'], 0, 10)) ?> · <span class="share-views" title="Times your vet opened this link" aria-label="Opened <?= (int) $l['view_count'] ?> times"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><b><?= (int) $l['view_count'] ?></b></span> · until <?= rrp_h(substr((string) $l['expires_at'], 0, 10)) ?></span>
        <button class="link" type="submit">Turn off</button>
      </form>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
</div>
<script>
(function(){
  var input = document.getElementById('careFile');
  var note = document.getElementById('careUploadNote');
  input && input.addEventListener('change', function(){
    var files = [].slice.call(input.files || []).slice(0, 10);
    input.value = '';
    if (!files.length) return;
    if (files.some(function(f){ return f.size > 10 * 1024 * 1024; })) { note.textContent = 'A file is over 10 MB.'; return; }
    note.textContent = files.length > 1 ? 'SIPO is reading ' + files.length + ' files…' : 'SIPO is reading it…';
    window.sipoUploadMany(files, {url: <?= json_encode(rrp_asset('api/si/upload.php')) ?>, csrf: <?= json_encode($csrf) ?>, threadId: <?= (int) ($thread['id'] ?? 0) ?>,
      onStep: function(i, n){ note.textContent = 'Reading file ' + i + ' of ' + n + '…'; }})
      .then(function(j){
        if (!j.ok) { note.textContent = j.error || 'Could not read that file.'; return; }
        note.textContent = 'Saved. SIPO replied in your chat.';
        setTimeout(function(){ location.reload(); }, 600);
      })
      .catch(function(){ note.textContent = 'Upload failed. Check your connection.'; });
  });
  var copy = document.getElementById('copyShare');
  copy && copy.addEventListener('click', function(){
    var u = document.getElementById('shareUrl');
    u.select();
    (navigator.clipboard ? navigator.clipboard.writeText(u.value) : Promise.reject()).then(function(){ copy.textContent = 'Copied'; }, function(){ document.execCommand('copy'); copy.textContent = 'Copied'; });
  });
})();
</script>
<?php
rrp_app_end(['nav' => 'health', 'unread' => $nav['unread'], 'lost_active' => $nav['lost_active'], 'scripts' => ['assets/js/upload-many.js']]);
