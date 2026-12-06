<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';
require_once dirname(__DIR__) . '/lib/layout.php';

// Google sends the owner back here (authorised redirect URI in Google Cloud Console).
if (!rrp_google_configured()) {
    rrp_redirect('/login.php');
}
// Open the session before reading it: without this the "came from the iPhone app" flag always read empty, so the app's
// browser sheet was signed in to the website and never handed the app its code.
rrp_start_session();
if (!empty($_GET['error']) && !empty($_SESSION['google_sso_app'])) {
    unset($_SESSION['google_sso_app']);
    header('Location: sipaw://auth?error=' . rawurlencode('Google sign-in was cancelled.'), true, 302);
    exit;
}
if (!empty($_GET['error'])) {
    // Owner pressed Cancel on Google's screen, or Google refused.
    rrp_flash_set('error', $_GET['error'] === 'access_denied' ? 'Google sign-in was cancelled.' : 'Google sign-in failed. Please try again.');
    rrp_redirect('/login.php');
}
$forApp = !empty($_SESSION['google_sso_app']);
unset($_SESSION['google_sso_app']);
$res = rrp_google_finish((string) ($_GET['code'] ?? ''), (string) ($_GET['state'] ?? ''));
if (!empty($res['ok']) && !empty($_SESSION['google_terms'])) {
    rrp_auth_record_terms((int) ($_SESSION['owner_id'] ?? 0));
}
unset($_SESSION['google_terms']);
if ($forApp) {
    // Back to the iPhone app with a one-time code; this browser sheet does not stay signed in.
    $me = !empty($res['ok']) ? rrp_current_owner() : null;
    if ($me) {
        $code = rrp_app_login_code_issue((int) $me['id']);
        rrp_logout();
        header('Location: sipaw://auth?code=' . rawurlencode($code) . (!empty($res['new']) ? '&new=1' : ''), true, 302);
    } else {
        header('Location: sipaw://auth?error=' . rawurlencode($res['error'] ?? 'Google sign-in failed.'), true, 302);
    }
    exit;
}
if (empty($res['ok'])) {
    rrp_flash_set('error', $res['error'] ?? 'Google sign-in failed.');
    rrp_redirect('/login.php');
}
if (!empty($res['new'])) {
    rrp_redirect('/welcome.php'); // brand-new owner: SIPO says hello first, then starts the pet chat
}
rrp_redirect('/' . ltrim(($res['next'] ?? '') ?: 'dashboard.php', '/'));
