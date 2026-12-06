<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

// Our own "page not found" (ErrorDocument in .htaccess), instead of the host's default wording.
http_response_code(404);
rrp_layout_head('Page not found — SIPAW');
rrp_app_start(['nav' => false]);
?>
<div class="pad stack" style="gap:16px;max-width:520px;margin:0 auto;padding-top:48px;text-align:center">
  <?php rrp_logo_endorsed(); ?>
  <img src="assets/mascot/v2/fullbody-s.webp" alt="" width="140" style="margin:0 auto" />
  <h1 class="title" style="font-size:26px">We couldn’t find that page</h1>
  <p class="sub">The link may be old or mistyped. Let’s get you back to your pet.</p>
  <p><a class="btn" href="dashboard.php">Go to Today</a></p>
  <p><a class="link" href="finance.php">Expenses</a> · <a class="link" href="care.php">Health</a> · <a class="link" href="support.php">Help</a></p>
</div>
<?php rrp_app_end(['nav' => false, 'push' => false]); ?>
