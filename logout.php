<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

// Log out asks once (SIPO waves goodbye). The real log out is a POST with the CSRF token, so a link
// or a prefetch can never log anyone out by accident.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (rrp_verify_csrf($_POST['csrf'] ?? null)) {
        rrp_logout();
    }
    rrp_redirect('index.php');
}
if (!rrp_current_owner()) {
    rrp_redirect('index.php');
}
rrp_layout_head('Log out — SIPAW', ['body_class' => 'page-auth page-bye']);
?>
<main class="bye">
  <img class="bye-sipo" src="<?= rrp_h(rrp_asset('assets/mascot/v2/fullbody.webp')) ?>" alt="SIPO waving goodbye" width="285" height="380" />
  <h1>Leaving already?</h1>
  <p class="sub">I’ll keep your pet’s records safe until you come back.</p>
  <a class="btn primary" href="dashboard.php">Stay</a>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= rrp_h(rrp_csrf_token()) ?>" />
    <button class="btn outline" type="submit">Log out</button>
  </form>
</main>
<?php
rrp_layout_foot(['push' => false]);
