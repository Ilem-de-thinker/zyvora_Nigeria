<?php
declare(strict_types=1);

/**
 * Purpose: Sign the current user out safely at POST /logout.
 * Inputs: $_POST (csrf_token).
 * Outputs: Clears session data, regenerates session ID, and redirects to /login.
 * Security notes: POST-only with CSRF verification and session_regenerate_id(true).
 * Uses: verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    // Clear all session values and rotate the session identifier before setting the logout notice.
    $_SESSION = [];
    session_regenerate_id(true);

    set_flash_message('info', 'You have been signed out.');
    redirect_to('/login');
};
