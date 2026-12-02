<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

/**
 * Create an account for the iPhone app: JSON {nickname, email, password, accept_terms, timezone} -> signed in (cookie + CSRF token).
 * Same rules as signup.php. The app then opens welcome.php (onboarding) inside itself, never the website in Safari.
 */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    rrp_json(['ok' => false, 'error' => 'POST required'], 405);
}
$d = json_decode((string) file_get_contents('php://input') ?: '[]', true);
$d = is_array($d) ? $d : [];
$r = rrp_register_owner([
    'nickname' => (string) ($d['nickname'] ?? ''),
    'email' => (string) ($d['email'] ?? ''),
    'password' => (string) ($d['password'] ?? ''),
    'accept_terms' => !empty($d['accept_terms']) ? '1' : '',
    'timezone' => (string) ($d['tz'] ?? $d['timezone'] ?? ''),
]);
if (empty($r['ok'])) {
    rrp_json(['ok' => false, 'error' => $r['error'] ?? 'Could not create account.'], 422);
}
try {
    rrp_referral_attach((int) $r['owner_id'], null);
} catch (Throwable $e) {
}
rrp_json(['ok' => true, 'csrf' => rrp_csrf_token()]);
