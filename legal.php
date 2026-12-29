<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/legal_text.php';

// Terms of Service and Privacy Policy. The text itself lives in lib/legal_text.php (also shown on log in and sign up).
$doc = (string) ($_GET['doc'] ?? 'terms');
$titles = [
    'terms' => 'Terms of Service',
    'privacy' => 'Privacy Policy',
];
if (!isset($titles[$doc])) {
    $doc = 'terms';
}

rrp_layout_head($titles[$doc] . ' — SIPAW', ['index' => true, 'description' => 'SIPAW ' . $titles[$doc] . '.']);
rrp_app_start(['nav' => false]);
?>
<style>
  .legal{max-width:680px;margin:0 auto;padding:28px 16px 40px;display:flex;flex-direction:column;gap:14px}
  .legal h1{font-size:28px;margin:0}
  .legal h2{font-size:18px;margin:14px 0 0}
  .legal p,.legal li{font-size:15px;line-height:1.55;font-weight:500;color:var(--text)}
  .legal ul{margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px}
  .legal .key{background:var(--panel,#fff);border:1.5px solid var(--edge,#EBD9C3);border-radius:16px;padding:14px 16px}
  .legal .tabs{display:flex;gap:10px;flex-wrap:wrap}
  .legal .tabs a{min-height:44px;display:inline-flex;align-items:center;padding:0 16px;border-radius:999px;border:1.5px solid var(--edge,#EBD9C3);font-weight:700;text-decoration:none;color:var(--text)}
  .legal .tabs a[aria-current="page"]{background:var(--blue,#2F6BFF);border-color:var(--blue,#2F6BFF);color:#fff}
</style>
<div class="legal">
  <?php rrp_logo_endorsed(); ?>
  <nav class="tabs" aria-label="Legal documents">
    <a href="legal.php?doc=terms" <?= $doc === 'terms' ? 'aria-current="page"' : '' ?>>Terms of Service</a>
    <a href="legal.php?doc=privacy" <?= $doc === 'privacy' ? 'aria-current="page"' : '' ?>>Privacy Policy</a>
  </nav>
  <h1><?= rrp_h($titles[$doc]) ?></h1>
  <p class="meta">Last updated <?= RRP_LEGAL_UPDATED ?>. SIPAW is made by NAKILAB (“we”, “us”).</p>

<?php rrp_legal_text($doc); ?>

  <h2>Contact</h2>
  <p>Questions? Reach us through the <a class="link" href="support.php">Help page</a>.</p>
  <p><a class="link" href="javascript:history.back()">Back</a> · <a class="link" href="index.php">Home</a></p>
</div>
<?php rrp_app_end(['nav' => false, 'push' => false]); ?>
