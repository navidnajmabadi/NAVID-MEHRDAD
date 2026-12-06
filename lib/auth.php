<?php
declare(strict_types=1);

function rrp_current_owner(): ?array
{
    rrp_start_session();
    if (empty($_SESSION['owner_id']) && !rrp_auth_remember_restore()) {
        return null;
    }
    try {
        // Newest columns first (019/020: report_weekly, onboarded_at), then the v1 set (006+), then the
        // oldest, so a deploy that lands before its migration never locks anyone out.
        $v1 = 'id, name, email, phone, address, status, created_at, plan, plan_expires_at, locale, lat, lng, city, country,
               home_lat, home_lng, home_radius_km, home_area_label, first100_promo, first100_promo_ends_at, sip_balance,
               nickname, timezone, sipo_cooldown_until, current_pet_id, is_super';
        $sets = [$v1 . ', report_weekly, onboarded_at, avatar_path', $v1 . ', report_weekly, onboarded_at', $v1, 'id, name, email, phone, address, status, created_at, lat, lng, city, country'];
        $owner = null;
        foreach ($sets as $i => $cols) {
            try {
                $stmt = rrp_db()->prepare('SELECT ' . $cols . ' FROM owners WHERE id = ? LIMIT 1');
                $stmt->execute([(int) $_SESSION['owner_id']]);
                $owner = $stmt->fetch();
                break;
            } catch (Throwable $inner) {
                if ($i === count($sets) - 1) {
                    throw $inner;
                }
            }
        }
        if ($owner) {
            $owner['plan'] = $owner['plan'] ?? 'free';
            $owner['locale'] = $owner['locale'] ?? 'en';
        }
    } catch (Throwable $e) {
        error_log('rrp_current_owner: ' . $e->getMessage());
        return null;
    }
    if (!$owner || $owner['status'] !== 'active') {
        unset($_SESSION['owner_id']);
        rrp_auth_remember_clear();
        return null;
    }
    return $owner;
}

function rrp_require_owner(): array
{
    $owner = rrp_current_owner();
    if (!$owner) {
        rrp_redirect('login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? 'dashboard.php'));
    }
    rrp_onboarding_gate($owner);
    rrp_access_gate($owner, false);
    return $owner;
}

/**
 * New accounts see the welcome screen once, before anything else. Only for page loads (never
 * API calls or form posts), and only when the column exists, so a deploy that runs before the
 * migration cannot trap existing owners.
 */
function rrp_onboarding_gate(array $owner): void
{
    if (!array_key_exists('onboarded_at', $owner) || !empty($owner['onboarded_at'])) {
        return;
    }
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || str_contains($script, '/api/') || str_contains($script, '/cron/')
        || in_array(basename($script), ['welcome.php', 'logout.php', 'legal.php', 'account-delete.php'], true)) {
        return;
    }
    rrp_redirect('welcome.php');
}

function rrp_login(string $email, string $password, bool $remember = true): array
{
    $email = strtolower(trim($email));
    try {
        if (rrp_auth_throttled($email)) {
            return ['ok' => false, 'error' => 'Too many tries. Wait 15 minutes, or reset your password.'];
        }
        $stmt = rrp_db()->prepare('SELECT * FROM owners WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $owner = $stmt->fetch();
        if (!$owner || !password_verify($password, $owner['password_hash'])) {
            rrp_auth_record_attempt($email, false);
            return ['ok' => false, 'error' => 'Email or password is incorrect.'];
        }
        if ($owner['status'] !== 'active') {
            return ['ok' => false, 'error' => 'This account is paused for review because several posts were removed. Our Support team will email you within 7 days. Your pets\' data is safe.'];
        }
        rrp_auth_record_attempt($email, true);
        if (password_needs_rehash($owner['password_hash'], PASSWORD_DEFAULT)) {
            $upd = rrp_db()->prepare('UPDATE owners SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), (int) $owner['id']]);
        }
        rrp_auth_start_owner_session((int) $owner['id'], $remember);
        // Keep super emails flagged + Admin rows present (idempotent).
        // Never touches owners.password_hash.
        if (in_array(strtolower((string) $owner['email']), rrp_super_owner_emails(), true)) {
            try {
                rrp_elevate_super_owners(null);
            } catch (Throwable $e) {
                error_log('rrp_login elevate: ' . $e->getMessage());
            }
        }
        return ['ok' => true, 'owner' => $owner];
    } catch (Throwable $e) {
        error_log('rrp_login: ' . $e->getMessage());
        return ['ok' => false, 'error' => rrp_safe_db_error($e, 'Could not log in')];
    }
}

function rrp_logout(): void
{
    rrp_start_session();
    rrp_auth_remember_clear();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}

/**
 * Signup asks only what SIPO should call the owner, email and password.
 * No legal name, phone or address (brief §4: no human PII).
 */
function rrp_register_owner(array $data): array
{
    $nickname = trim(preg_replace('/\s+/u', ' ', (string) ($data['nickname'] ?? $data['name'] ?? '')));
    $email = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $acceptTerms = !empty($data['accept_terms']);
    $timezone = rrp_auth_clean_timezone((string) ($data['timezone'] ?? ''));

    if ($nickname === '' || $email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Fill in a nickname, email and password.'];
    }
    if (mb_strlen($nickname) > 60) {
        return ['ok' => false, 'error' => 'Nickname is too long (max 60).'];
    }
    if (!$acceptTerms) {
        return ['ok' => false, 'error' => 'Accept the Terms and Privacy Policy to continue.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Enter a valid email address.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = rrp_db()->prepare(
            'INSERT INTO owners (name, nickname, email, phone, address, password_hash, plan, locale, timezone, terms_accepted_at, privacy_accepted_at)
             VALUES (?, ?, ?, NULL, NULL, ?, \'free\', \'en\', ?, NOW(), NOW())'
        );
        $stmt->execute([$nickname, $nickname, $email, $hash, $timezone]);
        $id = (int) rrp_db()->lastInsertId();
        rrp_trial_start($id);
        rrp_auth_start_owner_session($id, true);
        return ['ok' => true, 'owner_id' => $id];
    } catch (Throwable $e) {
        error_log('rrp_register_owner: ' . $e->getMessage());
        if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
            return ['ok' => false, 'error' => 'An account with that email already exists. Try logging in.'];
        }
        return ['ok' => false, 'error' => rrp_safe_db_error($e, 'Could not create account')];
    }
}

/**
 * Update owner profile fields used by LOST HELP ME (address → re-geocode).
 * @return array{ok:bool, error?:string}
 */
function rrp_update_owner_profile(int $ownerId, array $data): array
{
    $nickname = trim((string) ($data['nickname'] ?? $data['name'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $address = trim((string) ($data['address'] ?? ''));

    if ($nickname === '' || mb_strlen($nickname) > 60) {
        return ['ok' => false, 'error' => 'Tell SIPO what to call you (max 60 characters).'];
    }

    try {
        $prev = rrp_db()->prepare('SELECT address FROM owners WHERE id = ? LIMIT 1');
        $prev->execute([$ownerId]);
        $old = $prev->fetch();
        if (!$old) {
            return ['ok' => false, 'error' => 'Account not found.'];
        }

        $stmt = rrp_db()->prepare(
            'UPDATE owners SET name = ?, nickname = ?, phone = ?, address = ? WHERE id = ?'
        );
        $stmt->execute([$nickname, $nickname, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $ownerId]);

        if ($address !== '' && rrp_geocode_normalize_address($address) !== rrp_geocode_normalize_address((string) $old['address'])) {
            rrp_owner_apply_geocode($ownerId, $address);
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => rrp_safe_db_error($e, 'Could not update profile')];
    }
}

// -----------------------------------------------------------------------------
// Session + remember-me + throttle
// -----------------------------------------------------------------------------

const RRP_REMEMBER_COOKIE = 'sipaw_remember';
const RRP_REMEMBER_DAYS = 60;
const RRP_LOGIN_MAX_FAILS = 5;
const RRP_LOGIN_WINDOW_MIN = 15;

/** The owner ticked "I accept the Terms and Privacy Policy" (sign up or log in): keep when they last accepted. */
function rrp_auth_record_terms(int $ownerId): void
{
    if ($ownerId <= 0) {
        return;
    }
    try {
        rrp_db()->prepare('UPDATE owners SET terms_accepted_at = UTC_TIMESTAMP(), privacy_accepted_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$ownerId]);
    } catch (Throwable $e) {
        // never block a login over this
    }
}

function rrp_auth_start_owner_session(int $ownerId, bool $remember): void
{
    rrp_start_session();
    session_regenerate_id(true);
    $_SESSION['owner_id'] = $ownerId;
    // Fresh CSRF per login so a token from before login can't be replayed.
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    rrp_csrf_cookie(true);
    if ($remember) {
        rrp_auth_remember_issue($ownerId);
    }
}

/**
 * iOS/Android PWAs drop session cookies when closed, and Hostinger GC kills idle
 * sessions after ~24 min. A rotating 60-day token keeps owners logged in.
 */
function rrp_auth_remember_issue(int $ownerId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + RRP_REMEMBER_DAYS * 86400;
    try {
        $stmt = rrp_db()->prepare(
            'INSERT INTO auth_remember_tokens (owner_id, selector, validator_hash, expires_at, user_agent)
             VALUES (?, ?, ?, FROM_UNIXTIME(?), ?)'
        );
        $stmt->execute([$ownerId, $selector, hash('sha256', $validator), $expires, mb_substr((string) rrp_client_ua(), 0, 255)]);
    } catch (Throwable $e) {
        error_log('remember issue (run sql/009?): ' . $e->getMessage());
        return;
    }
    rrp_auth_set_remember_cookie($selector . ':' . $validator, $expires);
}

function rrp_auth_remember_restore(): bool
{
    $raw = (string) ($_COOKIE[RRP_REMEMBER_COOKIE] ?? '');
    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
        return false;
    }
    try {
        $stmt = rrp_db()->prepare(
            'SELECT id, owner_id, validator_hash FROM auth_remember_tokens WHERE selector = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([$m[1]]);
        $row = $stmt->fetch();
        if (!$row || !hash_equals((string) $row['validator_hash'], hash('sha256', $m[2]))) {
            rrp_auth_set_remember_cookie('', time() - 3600);
            return false;
        }
        // Rotate: one token, one use.
        rrp_db()->prepare('DELETE FROM auth_remember_tokens WHERE id = ?')->execute([(int) $row['id']]);
    } catch (Throwable $e) {
        return false;
    }
    rrp_auth_start_owner_session((int) $row['owner_id'], true);
    return true;
}

function rrp_auth_remember_clear(): void
{
    $raw = (string) ($_COOKIE[RRP_REMEMBER_COOKIE] ?? '');
    if (preg_match('/^([a-f0-9]{24}):/', $raw, $m)) {
        try {
            rrp_db()->prepare('DELETE FROM auth_remember_tokens WHERE selector = ?')->execute([$m[1]]);
        } catch (Throwable $e) {
        }
    }
    if ($raw !== '') {
        rrp_auth_set_remember_cookie('', time() - 3600);
    }
}

/** Password reset / suspension: log out every device. */
function rrp_auth_forget_all_devices(int $ownerId): void
{
    try {
        rrp_db()->prepare('DELETE FROM auth_remember_tokens WHERE owner_id = ?')->execute([$ownerId]);
    } catch (Throwable $e) {
    }
}

function rrp_auth_set_remember_cookie(string $value, int $expires): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(RRP_REMEMBER_COOKIE, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => rrp_request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($value === '') {
        unset($_COOKIE[RRP_REMEMBER_COOKIE]);
    } else {
        $_COOKIE[RRP_REMEMBER_COOKIE] = $value;
    }
}

function rrp_auth_throttled(string $email): bool
{
    // QA B02: the DB check failed silently on live (8 wrong tries, no block). A file counter now backs it up.
    if (rrp_auth_file_fails('e' . hash('sha256', $email)) >= RRP_LOGIN_MAX_FAILS
        || rrp_auth_file_fails('i' . hash('sha256', (string) rrp_auth_ip())) >= RRP_LOGIN_MAX_FAILS) {
        return true;
    }
    try {
        $stmt = rrp_db()->prepare(
            'SELECT COUNT(*) FROM auth_login_attempts
             WHERE succeeded = 0 AND created_at > (UTC_TIMESTAMP() - INTERVAL ' . RRP_LOGIN_WINDOW_MIN . ' MINUTE)
               AND (email_hash = ? OR ip = ?)'
        );
        $stmt->execute([hash('sha256', $email), (string) rrp_auth_ip()]);
        return (int) $stmt->fetchColumn() >= RRP_LOGIN_MAX_FAILS;
    } catch (Throwable $e) {
        error_log('rrp_auth_throttled (using file counter): ' . $e->getMessage());
        return false;
    }
}

function rrp_auth_record_attempt(string $email, bool $ok): void
{
    $keys = ['e' . hash('sha256', $email), 'i' . hash('sha256', (string) rrp_auth_ip())];
    if ($ok) {
        @unlink(rrp_auth_file_path($keys[0]));
    } else {
        foreach ($keys as $k) {
            rrp_auth_file_bump($k);
        }
    }
    try {
        if ($ok) {
            rrp_db()->prepare('DELETE FROM auth_login_attempts WHERE email_hash = ?')->execute([hash('sha256', $email)]);
            return;
        }
        $stmt = rrp_db()->prepare(
            'INSERT INTO auth_login_attempts (email_hash, ip, succeeded, created_at) VALUES (?, ?, 0, UTC_TIMESTAMP())'
        );
        $stmt->execute([hash('sha256', $email), (string) rrp_auth_ip()]);
    } catch (Throwable $e) {
        error_log('rrp_auth_record_attempt: ' . $e->getMessage());
    }
}

/**
 * Visitor address for login throttling. Behind Hostinger's CDN REMOTE_ADDR is the edge, shared by
 * everyone, so use the first X-Forwarded-For hop when present (spoofing it only dodges the IP limit;
 * the per-email limit still holds).
 */
function rrp_auth_ip(): string
{
    $xff = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    $first = trim(explode(',', $xff)[0] ?? '');
    if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
        return $first;
    }
    return (string) rrp_client_ip();
}

function rrp_auth_file_path(string $key): string
{
    $dir = sys_get_temp_dir() . '/sipaw-login';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir . '/' . $key;
}

/** Failures in the current window for this key (email or IP hash). */
function rrp_auth_file_fails(string $key): int
{
    $times = json_decode((string) @file_get_contents(rrp_auth_file_path($key)), true);
    if (!is_array($times)) {
        return 0;
    }
    $since = time() - RRP_LOGIN_WINDOW_MIN * 60;
    return count(array_filter($times, static fn($t) => (int) $t > $since));
}

function rrp_auth_file_bump(string $key): void
{
    $p = rrp_auth_file_path($key);
    $times = json_decode((string) @file_get_contents($p), true);
    $since = time() - RRP_LOGIN_WINDOW_MIN * 60;
    $times = array_values(array_filter(is_array($times) ? $times : [], static fn($t) => (int) $t > $since));
    $times[] = time();
    @file_put_contents($p, json_encode(array_slice($times, -50)), LOCK_EX);
}

/**
 * Only same-site page paths: "dashboard.php", "/si-chat.php?pet=2".
 * Rejects "//evil.com/x.php", "https://…", backslashes.
 */
function rrp_safe_next(mixed $next, string $fallback = 'si-chat.php'): string
{
    if (!is_string($next) || $next === '' || strlen($next) > 300) {
        return $fallback;
    }
    if (str_contains($next, '\\') || str_starts_with($next, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $next)) {
        return $fallback;
    }
    // Accept app pages with or without .php (clean URLs like /dashboard), still same-site paths only.
    if (!preg_match('#^/?[a-z0-9_\-]+(/[a-z0-9_\-]+)*(\.php)?(\?[^\s]*)?$#i', $next)) {
        return $fallback;
    }
    return $next;
}

function rrp_auth_clean_timezone(string $tz): ?string
{
    $tz = trim($tz);
    if ($tz === '' || !in_array($tz, DateTimeZone::listIdentifiers(), true)) {
        return null;
    }
    return $tz;
}

/**
 * Keep owners.timezone equal to the phone's timezone (Intl API). Accounts made before PR 1 had
 * none, so SIPO used Toronto time: reminders and "good morning" were hours off (live bug).
 */
function rrp_auth_sync_timezone(array $owner, mixed $tz): array
{
    $clean = is_string($tz) ? rrp_auth_clean_timezone($tz) : null;
    if ($clean === null || $clean === (string) ($owner['timezone'] ?? '')) {
        return $owner;
    }
    if (array_key_exists('timezone_auto', $owner) && (int) $owner['timezone_auto'] === 0) {
        return $owner; // owner fixed the zone in Settings: other devices can't move it (QA v3 B37)
    }
    try {
        rrp_db()->prepare('UPDATE owners SET timezone = ? WHERE id = ?')->execute([$clean, (int) $owner['id']]);
        $owner['timezone'] = $clean;
    } catch (Throwable $e) {
    }
    return $owner;
}
