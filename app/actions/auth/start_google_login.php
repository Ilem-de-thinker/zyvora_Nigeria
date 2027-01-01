<?php
declare(strict_types=1);

/**
 * Purpose: Initiate Google OAuth 2.0 Authorization Code flow with PKCE at GET /auth/google.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Redirects browser to Google consent screen with state, nonce, and S256 code_challenge.
 * Security notes: Rate-limited by IP; stores state/nonce/verifier in short-lived HttpOnly cookie.
 * Uses: google_oauth_enabled, google_begin_oauth_flow, check_rate_limit, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'google_oauth_start', $ip, 20, 600)) {
        set_flash_message('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
        redirect_to('/login');
    }

    if (!google_oauth_enabled($settings)) {
        set_flash_message('error', 'Google sign-in is not available right now. Please sign in with your email and password.');
        redirect_to('/login');
    }

    $flow = google_begin_oauth_flow($settings);
    redirect_to($flow['url'], 302, true);
};
