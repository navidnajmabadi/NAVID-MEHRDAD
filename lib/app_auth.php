<?php
declare(strict_types=1);

/**
 * Signing in to the iPhone app.
 *
 * Google: the app opens oauth/google-start.php?app=1 in Apple's secure browser sheet. When Google is done, the server
 * does not keep the person signed in to that sheet; it hands the app a one-time code (sipaw://auth?code=…, valid two
 * minutes, one use), and the app swaps it for its own session at api/auth/code.php.
 *
 * Apple: the app gets an identity token from Sign in with Apple and sends it to api/auth/apple.php. The token is an
 * RS256 JWT checked against Apple's public keys (https://appleid.apple.com/auth/keys): issuer, audience (our bundle id),
 * expiry and signature. Apple's account id ("sub") is stored in owners.apple_sub.
 */

const RRP_APP_CODE_TTL = 120;

function rrp_app_login_code_issue(int $ownerId): string
{
    $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $db = rrp_db();
    $db->exec('DELETE FROM app_login_codes WHERE expires_at < UTC_TIMESTAMP()');
    $db->prepare('INSERT INTO app_login_codes (code_hash, owner_id, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND))')
        ->execute([hash('sha256', $code), $ownerId, RRP_APP_CODE_TTL]);
    return $code;
}

/** The owner a code belongs to, or 0. The code is gone after this call, used or not. */
function rrp_app_login_code_use(string $code): int
{
    if ($code === '' || strlen($code) > 100) {
        return 0;
    }
    $db = rrp_db();
    $h = hash('sha256', $code);
    $st = $db->prepare('SELECT owner_id FROM app_login_codes WHERE code_hash = ? AND expires_at >= UTC_TIMESTAMP()');
    $st->execute([$h]);
    $owner = (int) $st->fetchColumn();
    $db->prepare('DELETE FROM app_login_codes WHERE code_hash = ?')->execute([$h]);
    return $owner;
}

function rrp_apple_signin_cfg(): array
{
    $c = rrp_config_ready() ? (rrp_load_config()['apple'] ?? []) : [];
    return [
        'audience' => trim((string) ($c['bundle_id'] ?? 'com.nakilab.sipaw.app')),
        'keys_url' => trim((string) ($c['signin_keys_url'] ?? 'https://appleid.apple.com/auth/keys')),   // tests may point elsewhere
        'issuer' => trim((string) ($c['signin_issuer'] ?? 'https://appleid.apple.com')),
    ];
}

/** DER length + an ASN.1 element. */
function rrp_asn1(string $tag, string $body): string
{
    $len = strlen($body);
    $l = $len < 128 ? chr($len) : (($b = ltrim(pack('N', $len), "\0")) !== '' ? chr(0x80 | strlen($b)) . $b : "\x80");
    return $tag . $l . $body;
}

/** An RSA public key (JWK n, e) as PEM. */
function rrp_jwk_rsa_pem(string $n, string $e): ?string
{
    $n = rrp_apple_b64url_decode($n);
    $e = rrp_apple_b64url_decode($e);
    if ($n === '' || $e === '') {
        return null;
    }
    $int = static fn(string $x) => rrp_asn1("\x02", (ord($x[0]) & 0x80) ? "\0" . $x : $x);
    $rsa = rrp_asn1("\x30", $int($n) . $int($e));
    $algo = rrp_asn1("\x30", "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
    $spki = rrp_asn1("\x30", $algo . rrp_asn1("\x03", "\0" . $rsa));
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** @return array<string,mixed>|null the token's claims when it is a valid, current Apple identity token for our app */
function rrp_apple_identity_verify(string $jwt): ?array
{
    $p = explode('.', trim($jwt));
    if (count($p) !== 3) {
        return null;
    }
    $head = json_decode(rrp_apple_b64url_decode($p[0]), true);
    $claims = json_decode(rrp_apple_b64url_decode($p[1]), true);
    if (!is_array($head) || !is_array($claims) || ($head['alg'] ?? '') !== 'RS256' || empty($head['kid'])) {
        return null;
    }
    $cfg = rrp_apple_signin_cfg();
    $key = 'apple-signin-keys:' . $cfg['keys_url'];
    $keys = function_exists('rrp_sipo_cache_get') ? rrp_sipo_cache_get($key, 6 * 3600) : null;
    $find = static function ($keys) use ($head) {
        foreach ((array) ($keys['keys'] ?? []) as $k) {
            if (($k['kid'] ?? '') === $head['kid'] && ($k['kty'] ?? '') === 'RSA') {
                return $k;
            }
        }
        return null;
    };
    $jwk = is_array($keys) ? $find($keys) : null;
    if (!$jwk) {   // Apple rotates keys: fetch again when the key id is new
        $keys = rrp_sipo_http_json($cfg['keys_url'], 6);
        if (is_array($keys)) {
            rrp_sipo_cache_set($key, $keys);
        }
        $jwk = is_array($keys) ? $find($keys) : null;
    }
    $pem = $jwk ? rrp_jwk_rsa_pem((string) $jwk['n'], (string) $jwk['e']) : null;
    if (!$pem || openssl_verify($p[0] . '.' . $p[1], rrp_apple_b64url_decode($p[2]), $pem, OPENSSL_ALGO_SHA256) !== 1) {
        return null;
    }
    $aud = (array) ($claims['aud'] ?? []);
    if (($claims['iss'] ?? '') !== $cfg['issuer'] || !in_array($cfg['audience'], $aud, true)
        || (int) ($claims['exp'] ?? 0) < time() - 60 || empty($claims['sub'])) {
        return null;
    }
    return $claims;
}

/** Sign in (or create the account) from a verified Apple token. @return array{ok:bool, error?:string, new?:bool} */
function rrp_apple_login_or_create(array $claims, string $name, bool $acceptedTerms): array
{
    $db = rrp_db();
    $sub = substr((string) $claims['sub'], 0, 64);
    $email = strtolower(trim((string) ($claims['email'] ?? '')));
    $verified = in_array($claims['email_verified'] ?? false, [true, 'true'], true);
    $st = $db->prepare('SELECT * FROM owners WHERE apple_sub = ? LIMIT 1');
    $st->execute([$sub]);
    $owner = $st->fetch();
    if (!$owner && $email !== '' && $verified) {
        $st = $db->prepare('SELECT * FROM owners WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $owner = $st->fetch();
        if ($owner) {
            if (!empty($owner['apple_sub']) && $owner['apple_sub'] !== $sub) {
                return ['ok' => false, 'error' => 'This email is already linked to another Apple account. Log in with your password.'];
            }
            $db->prepare('UPDATE owners SET apple_sub = ? WHERE id = ?')->execute([$sub, (int) $owner['id']]);
        }
    }
    if ($owner) {
        if (($owner['status'] ?? 'active') !== 'active') {
            return ['ok' => false, 'error' => 'This account is paused for review. Our Support team will email you within 7 days.'];
        }
        rrp_auth_start_owner_session((int) $owner['id'], true);
        return ['ok' => true, 'new' => false];
    }
    if (!$acceptedTerms) {
        return ['ok' => false, 'error' => 'Accept the Terms and Privacy Policy to continue.'];
    }
    if ($email === '') {
        return ['ok' => false, 'error' => 'Apple did not share an email. Please sign in with email instead.'];
    }
    $nick = mb_substr(trim(preg_replace('/\s+/u', ' ', $name) ?? '') ?: 'Friend', 0, 60);
    try {
        $db->prepare(
            'INSERT INTO owners (name, nickname, email, phone, address, password_hash, apple_sub, plan, locale, timezone, terms_accepted_at, privacy_accepted_at)
             VALUES (?, ?, ?, NULL, NULL, ?, ?, \'free\', \'en\', NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        )->execute([$nick, $nick, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $sub]);
        $id = (int) $db->lastInsertId();
        rrp_trial_start($id);
    } catch (Throwable $e) {
        error_log('apple sign-in create: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Could not create your account. Please try again.'];
    }
    rrp_auth_start_owner_session($id, true);
    return ['ok' => true, 'new' => true];
}
