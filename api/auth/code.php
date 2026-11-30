<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

/** iPhone app: swap the one-time code from Google sign-in (sipaw://auth?code=…) for a session. */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    rrp_json(['ok' => false, 'error' => 'POST required'], 405);
}
$d = json_decode((string) file_get_contents('php://input') ?: '[]', true);
$ownerId = rrp_app_login_code_use((string) ($d['code'] ?? ''));
if ($ownerId <= 0) {
    rrp_json(['ok' => false, 'error' => 'That sign-in has expired. Please try again.'], 401);
}
rrp_auth_start_owner_session($ownerId, true);
rrp_json(['ok' => true, 'csrf' => rrp_csrf_token()]);
