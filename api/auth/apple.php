<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

/** iPhone app: Sign in with Apple. Body {identity_token, name?}; the token is checked against Apple's keys. */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    rrp_json(['ok' => false, 'error' => 'POST required'], 405);
}
$d = json_decode((string) file_get_contents('php://input') ?: '[]', true);
$claims = rrp_apple_identity_verify((string) ($d['identity_token'] ?? ''));
if (!$claims) {
    rrp_json(['ok' => false, 'error' => 'Apple sign-in could not be checked. Please try again.'], 401);
}
$r = rrp_apple_login_or_create($claims, (string) ($d['name'] ?? ''), !empty($d['accept_terms']));
if (empty($r['ok'])) {
    rrp_json(['ok' => false, 'error' => $r['error'] ?? 'Apple sign-in failed.'], 400);
}
if (!empty($d['accept_terms'])) {
    rrp_auth_record_terms((int) ($_SESSION['owner_id'] ?? 0));
}
rrp_json(['ok' => true, 'new' => !empty($r['new']), 'csrf' => rrp_csrf_token()]);
