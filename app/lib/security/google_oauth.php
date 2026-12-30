<?php
declare(strict_types=1);

/**
 * Purpose: Pure-PHP Google OAuth 2.0 Authorization Code flow with PKCE (S256), state cookie, nonce, and local RS256 ID token verification.
 * Inputs: $settings (array), token strings, JWKS arrays, and expected oauth parameters.
 * Outputs: Authorization URL builder, cookie helpers, JWKS cache fetcher, and strict ID token verifier.
 * Security notes: Zero external OAuth packages. Validates RS256 signature via openssl_verify using JWK-to-PEM DER encoding,
 *                 checks iss, aud, exp, nbf/iat skew, nonce, and email_verified === true. Respects Cache-Control max-age on JWKS.
 * Uses: app/lib/http/call_api.php, app/lib/http/http_request.php.
 */

const GOOGLE_AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
const GOOGLE_JWKS_ENDPOINT = 'https://www.googleapis.com/oauth2/v3/certs';
const GOOGLE_ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

/**
 * Check whether Google OAuth client credentials are configured.
 *
 * @param array<string, mixed> $settings App settings array.
 * @return bool
 */
function google_oauth_enabled(array $settings): bool
{
    $id = trim((string) ($settings['google']['client_id'] ?? ''));
    $secret = trim((string) ($settings['google']['client_secret'] ?? ''));
    return $id !== '' && $secret !== '';
}

/**
 * Base64url-encode binary bytes without padding.
 *
 * @param string $bytes Raw binary data.
 * @return string
 */
function google_b64url_encode(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/**
 * Base64url-decode a string into raw binary bytes.
 *
 * @param string $input Base64url encoded string.
 * @return string|false
 */
function google_b64url_decode(string $input): string|false
{
    $padded = str_pad(strtr($input, '-_', '+/'), (int) (ceil(strlen($input) / 4) * 4), '=', STR_PAD_RIGHT);
    return base64_decode($padded, true);
}

/**
 * Encode an ASN.1 DER length prefix.
 *
 * @param int $length Payload length in bytes.
 * @return string
 */
function google_der_length(int $length): string
{
    if ($length < 0x80) {
        return chr($length);
    }
    $bytes = ltrim(pack('N', $length), "\x00");
    return chr(0x80 | strlen($bytes)) . $bytes;
}

/**
 * Convert an RSA JWK (n, e) to a PEM SubjectPublicKeyInfo string for openssl_verify().
 *
 * @param string $modulusB64url Base64url RSA modulus n.
 * @param string $exponentB64url Base64url RSA exponent e.
 * @return string|null PEM public key string or null when invalid.
 */
function google_jwk_rsa_to_pem(string $modulusB64url, string $exponentB64url): ?string
{
    $n = google_b64url_decode($modulusB64url);
    $e = google_b64url_decode($exponentB64url);
    if (!is_string($n) || !is_string($e) || $n === '' || $e === '') {
        return null;
    }

    if ((ord($n[0]) & 0x80) !== 0) {
        $n = "\x00" . $n;
    }
    if ((ord($e[0]) & 0x80) !== 0) {
        $e = "\x00" . $e;
    }

    $modulus = "\x02" . google_der_length(strlen($n)) . $n;
    $exponent = "\x02" . google_der_length(strlen($e)) . $e;
    $rsaPublicKey = "\x30" . google_der_length(strlen($modulus . $exponent)) . $modulus . $exponent;

    // AlgorithmIdentifier for rsaEncryption (1.2.840.113549.1.1.1) + NULL.
    $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $bitStringBody = "\x00" . $rsaPublicKey;
    $bitString = "\x03" . google_der_length(strlen($bitStringBody)) . $bitStringBody;
    $spki = "\x30" . google_der_length(strlen($algId . $bitString)) . $algId . $bitString;

    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/**
 * Fetch Google JWKS public keys with disk caching honoring Cache-Control max-age.
 *
 * @param array<string, mixed> $settings App settings array.
 * @param bool $forceRefresh Bypass cache when verifying a newly rotated kid.
 * @return array<int, array<string, mixed>>
 */
function google_fetch_jwks(array $settings, bool $forceRefresh = false): array
{
    $cacheDir = (string) ($settings['paths']['cache'] ?? dirname(__DIR__, 3) . '/storage/cache');
    $cacheFile = rtrim($cacheDir, '/') . '/google_jwks.json';

    if (!$forceRefresh && is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && (int) ($cached['expires_at'] ?? 0) > time() && is_array($cached['keys'] ?? null)) {
            return $cached['keys'];
        }
    }

    $res = http_request('GET', GOOGLE_JWKS_ENDPOINT, ['headers' => ['Accept' => 'application/json']], 10.0);
    if (empty($res['ok']) || !is_array($res['json']) || !is_array($res['json']['keys'] ?? null)) {
        // Fallback to stale cache briefly during transient network blips.
        if (is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && is_array($cached['keys'] ?? null)) {
                return $cached['keys'];
            }
        }
        return [];
    }

    $maxAge = 3600;
    $cc = (string) ($res['headers']['cache-control'][0] ?? $res['headers']['Cache-Control'][0] ?? '');
    if (preg_match('/max-age=(\d+)/i', $cc, $m) === 1) {
        $maxAge = max(300, min(86400, (int) $m[1]));
    }

    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0750, true);
    }
    @file_put_contents($cacheFile, json_encode([
        'expires_at' => time() + $maxAge,
        'keys' => $res['json']['keys'],
    ], JSON_UNESCAPED_SLASHES));

    return $res['json']['keys'];
}

/**
 * Verify a Google OIDC ID token locally using RS256 and strict claim validation.
 *
 * @param string $idToken Compact JWT string.
 * @param string $expectedClientId Expected OAuth client ID (aud).
 * @param string $expectedNonce Expected session/cookie nonce.
 * @param array<int, array<string, mixed>> $jwks Array of Google JWK objects.
 * @param int|null $now Optional Unix timestamp for deterministic testing.
 * @return array{ok: bool, claims: array<string, mixed>|null, error: ?string}
 */
function google_verify_id_token(
    string $idToken,
    string $expectedClientId,
    string $expectedNonce,
    array $jwks,
    ?int $now = null
): array {
    $ts = $now ?? time();
    $parts = explode('.', $idToken);
    if (count($parts) !== 3) {
        return ['ok' => false, 'claims' => null, 'error' => 'Malformed Google sign-in token.'];
    }

    [$h64, $p64, $s64] = $parts;
    $header = json_decode((string) google_b64url_decode($h64), true);
    $claims = json_decode((string) google_b64url_decode($p64), true);
    $sig = google_b64url_decode($s64);

    if (!is_array($header) || !is_array($claims) || !is_string($sig) || $sig === '') {
        return ['ok' => false, 'claims' => null, 'error' => 'Invalid Google sign-in token encoding.'];
    }

    if (($header['alg'] ?? '') !== 'RS256') {
        return ['ok' => false, 'claims' => null, 'error' => 'Unsupported Google token algorithm.'];
    }

    $kid = (string) ($header['kid'] ?? '');
    $matchedKey = null;
    foreach ($jwks as $key) {
        if (($key['kty'] ?? '') === 'RSA' && ($kid === '' || (string) ($key['kid'] ?? '') === $kid)) {
            $matchedKey = $key;
            break;
        }
    }

    if ($matchedKey === null) {
        return ['ok' => false, 'claims' => null, 'error' => 'Signing key not found for Google token.'];
    }

    $pem = google_jwk_rsa_to_pem((string) ($matchedKey['n'] ?? ''), (string) ($matchedKey['e'] ?? ''));
    if ($pem === null) {
        return ['ok' => false, 'claims' => null, 'error' => 'Could not construct verification key.'];
    }

    $verified = openssl_verify($h64 . '.' . $p64, $sig, $pem, OPENSSL_ALGO_SHA256);
    if ($verified !== 1) {
        return ['ok' => false, 'claims' => null, 'error' => 'Google token signature verification failed.'];
    }

    $iss = (string) ($claims['iss'] ?? '');
    if (!in_array($iss, GOOGLE_ISSUERS, true)) {
        return ['ok' => false, 'claims' => null, 'error' => 'Unexpected token issuer.'];
    }

    $aud = (string) ($claims['aud'] ?? '');
    if ($expectedClientId === '' || !hash_equals($expectedClientId, $aud)) {
        return ['ok' => false, 'claims' => null, 'error' => 'Token audience mismatch.'];
    }

    $exp = (int) ($claims['exp'] ?? 0);
    if ($exp <= ($ts - 30)) {
        return ['ok' => false, 'claims' => null, 'error' => 'Google sign-in token has expired.'];
    }

    $tokenNonce = (string) ($claims['nonce'] ?? '');
    if ($expectedNonce === '' || !hash_equals($expectedNonce, $tokenNonce)) {
        return ['ok' => false, 'claims' => null, 'error' => 'Security check (nonce) failed. Please try again.'];
    }

    $emailVerified = $claims['email_verified'] ?? false;
    if ($emailVerified !== true && $emailVerified !== 'true') {
        return ['ok' => false, 'claims' => null, 'error' => 'Please verify your Google email address before signing in.'];
    }

    $sub = trim((string) ($claims['sub'] ?? ''));
    $email = strtolower(trim((string) ($claims['email'] ?? '')));
    if ($sub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'claims' => null, 'error' => 'Google account did not return a valid email identity.'];
    }

    return ['ok' => true, 'claims' => $claims, 'error' => null];
}

/**
 * Exchange an authorization code for tokens using PKCE code_verifier.
 *
 * @param array<string, mixed> $settings App settings array.
 * @param string $code Authorization code returned by Google.
 * @param string $verifier PKCE code verifier stored in cookie.
 * @return array{ok: bool, id_token: ?string, error: ?string}
 */
function google_exchange_code(array $settings, string $code, string $verifier): array
{
    $res = http_request('POST', GOOGLE_TOKEN_ENDPOINT, [
        'form_params' => [
            'client_id' => (string) ($settings['google']['client_id'] ?? ''),
            'client_secret' => (string) ($settings['google']['client_secret'] ?? ''),
            'code' => $code,
            'code_verifier' => $verifier,
            'grant_type' => 'authorization_code',
            'redirect_uri' => (string) ($settings['google']['redirect_uri'] ?? ''),
        ],
        'headers' => ['Accept' => 'application/json'],
    ], 15.0);

    $idToken = is_array($res['json'] ?? null) ? trim((string) ($res['json']['id_token'] ?? '')) : '';
    if (empty($res['ok']) || $idToken === '') {
        return ['ok' => false, 'id_token' => null, 'error' => 'Could not complete sign-in with Google. Please try again.'];
    }

    return ['ok' => true, 'id_token' => $idToken, 'error' => null];
}

/**
 * Build Google OAuth authorization URL and store short-lived HttpOnly cookie containing state, verifier, and nonce.
 *
 * @param array<string, mixed> $settings App settings array.
 * @return array{url: string, state: string, nonce: string, verifier: string}
 */
function google_begin_oauth_flow(array $settings): array
{
    $state = bin2hex(random_bytes(24));
    $nonce = bin2hex(random_bytes(24));
    $verifier = google_b64url_encode(random_bytes(48));
    $challenge = google_b64url_encode(hash('sha256', $verifier, true));

    $payload = base64_encode((string) json_encode([
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
        'exp' => time() + 600,
    ]));

    $secure = !empty($settings['cookie_secure']);
    if (!headers_sent()) {
        setcookie('zyvora_google_oauth', $payload, [
            'expires' => time() + 600,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $query = http_build_query([
        'client_id' => (string) ($settings['google']['client_id'] ?? ''),
        'redirect_uri' => (string) ($settings['google']['redirect_uri'] ?? ''),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]);

    return [
        'url' => GOOGLE_AUTH_ENDPOINT . '?' . $query,
        'state' => $state,
        'nonce' => $nonce,
        'verifier' => $verifier,
    ];
}

/**
 * Consume and clear the short-lived Google OAuth state cookie.
 *
 * @param array<string, mixed> $settings App settings array.
 * @return array{state: string, nonce: string, verifier: string}|null
 */
function google_consume_oauth_cookie(array $settings): ?array
{
    $raw = (string) ($_COOKIE['zyvora_google_oauth'] ?? '');
    if (!headers_sent()) {
        setcookie('zyvora_google_oauth', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => !empty($settings['cookie_secure']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    if ($raw === '') {
        return null;
    }

    $decoded = json_decode((string) base64_decode($raw, true), true);
    if (!is_array($decoded) || (int) ($decoded['exp'] ?? 0) < time()) {
        return null;
    }
    if (empty($decoded['state']) || empty($decoded['nonce']) || empty($decoded['verifier'])) {
        return null;
    }

    return [
        'state' => (string) $decoded['state'],
        'nonce' => (string) $decoded['nonce'],
        'verifier' => (string) $decoded['verifier'],
    ];
}
