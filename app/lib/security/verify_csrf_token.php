<?php
declare(strict_types=1);

/**
 * Purpose: Verify a submitted CSRF token against the token stored in the active session.
 * Inputs: $token (string|null) token sent in POST form data or request header.
 * Outputs: True when valid, false otherwise.
 * Security notes: Uses hash_equals() for constant-time comparison to resist timing attacks.
 * Uses: Active PHP session.
 */

/**
 * Perform constant-time verification of a CSRF token.
 *
 * @param string|null $token Submitted token value.
 * @return bool
 */
function verify_csrf_token(?string $token): bool
{
    // Reject immediately if session or submitted token is missing or non-string.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? null;
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}
