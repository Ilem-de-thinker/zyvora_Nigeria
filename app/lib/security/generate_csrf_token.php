<?php
declare(strict_types=1);

/**
 * Purpose: Return the current session CSRF token, generating a cryptographically random one if missing.
 * Inputs: Active PHP session ($_SESSION).
 * Outputs: 64-character lowercase hexadecimal CSRF token string.
 * Security notes: Uses random_bytes(32); requires start_secure_session() to have been called first.
 * Uses: Active PHP session.
 */

/**
 * Retrieve or create the CSRF token stored in the current user session.
 *
 * @return string
 */
function generate_csrf_token(): string
{
    // Ensure a session is active before reading or writing $_SESSION.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Cannot generate CSRF token without an active session.');
    }

    // Reuse the existing token per session so multiple open tabs stay valid.
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}
