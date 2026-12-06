<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/layout.php';

// "Continue with Google": send the browser to Google's account chooser.
if (!rrp_google_configured()) {
    rrp_flash_set('error', 'Google sign-in is not set up yet. Use your email and password.');
    rrp_redirect('/login.php');
}
$url = rrp_google_start_url((string) ($_GET['next'] ?? ''));
// From the iPhone app: when Google is done, hand the app a one-time code instead (lib/app_auth.php).
$_SESSION['google_sso_app'] = !empty($_GET['app']);
$_SESSION['google_terms'] = !empty($_GET['terms']); // ticked "I accept the Terms and Privacy Policy" before Google
header('Location: ' . $url, true, 302);
exit;
