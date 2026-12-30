<?php
declare(strict_types=1);

/**
 * Purpose: Start a hardened PHP session with strict cookie flags derived from APP_URL / HTTPS.
 * Inputs: Optional $settings (array) containing cookie_secure and base_domain.
 * Outputs: Starts the active PHP session if one is not already active.
 * Security notes: Enforces HttpOnly, SameSite=Lax, strict mode, and Secure cookie flag whenever APP_URL is https or behind TLS.
 * Uses: None.
 */

/**
 * Configure secure session cookie parameters and start the session once.
 *
 * @param array<string, mixed> $settings Optional app settings array.
 * @return void
 */
function start_secure_session(array $settings = []): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $appUrl = (string) ($settings['app_url'] ?? '');
    $isHttps = !empty($settings['cookie_secure'])
        || ($appUrl !== '' && str_starts_with(strtolower($appUrl), 'https://'))
        || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_name('zyvora_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
