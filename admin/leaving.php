<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/layout.php';
require_once dirname(__DIR__) . '/lib/admin_layout.php';

// Why people deleted their account: the reasons they ticked and what they wrote, newest first.
$admin = rrp_require_admin();
$rows = [];
$counts = array_fill_keys(array_keys(RRP_LEAVE_REASONS), 0);
try {
    $rows = rrp_db()->query('SELECT * FROM leave_feedback ORDER BY id DESC LIMIT 200')->fetchAll();
    foreach (rrp_db()->query('SELECT reasons FROM leave_feedback')->fetchAll(PDO::FETCH_COLUMN) as $r) {
        foreach (array_filter(explode(',', (string) $r)) as $k) {
            if (isset($counts[$k])) {
                $counts[$k]++;
            }
        }
    }
} catch (Throwable $e) {
    $rows = []; // migration 032 not run yet
}
arsort($counts);
rrp_admin_shell_start('Why people left', 'leaving');
?>
  <h1>Why people left</h1>
  <p class="lede">What people ticked and wrote when they deleted their account. No names are kept: the account is gone.</p>
  <div class="kpis">
    <div class="kpi"><b><?= count($rows) ?></b><span>Accounts deleted with feedback</span></div>
    <?php foreach (array_slice($counts, 0, 3, true) as $k => $n): ?>
      <div class="kpi"><b><?= (int) $n ?></b><span><?= rrp_h(RRP_LEAVE_REASONS[$k]) ?></span></div>
    <?php endforeach; ?>
  </div>
  <section class="dash-card" style="margin-top:14px">
    <h2>All reasons</h2>
    <table class="ad-table"><thead><tr><th>Reason</th><th>Times</th></tr></thead><tbody>
      <?php foreach ($counts as $k => $n): ?><tr><td><?= rrp_h(RRP_LEAVE_REASONS[$k]) ?></td><td><?= (int) $n ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>
  <section class="dash-card" style="margin-top:14px">
    <h2>Latest</h2>
    <?php if (!$rows): ?><p class="meta">Nobody has left yet.</p><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <div style="padding:10px 0;border-bottom:1px solid var(--line, #ddd)">
        <span class="meta"><?= rrp_h(substr((string) $r['created_at'], 0, 16)) ?> UTC · <?= rrp_h((string) ($r['plan'] ?? '')) ?><?= $r['days_used'] !== null ? ' · used ' . (int) $r['days_used'] . ' days' : '' ?></span>
        <div><?= rrp_h(implode(', ', array_map(static fn($k) => RRP_LEAVE_REASONS[$k] ?? $k, array_filter(explode(',', (string) $r['reasons']))))) ?: '<span class="meta">No reason ticked</span>' ?></div>
        <?php if (!empty($r['note'])): ?><blockquote style="margin:6px 0 0"><?= rrp_h((string) $r['note']) ?></blockquote><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
<?php rrp_admin_shell_end(); ?>
