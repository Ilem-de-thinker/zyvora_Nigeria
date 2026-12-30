<?php
declare(strict_types=1);

/**
 * Purpose: Verify the CSRF token on incoming POST requests and halt with 403 if invalid.
 * Inputs: $settings (array) for rendering the friendly error page.
 * Outputs: Returns true on valid token; sends 403 error view and exits otherwise.
 * Security notes: Checks POST field csrf_token or X-CSRF-Token header using constant-time verify_csrf_token().
 * Uses: app/lib/security/verify_csrf_token.php, app/lib/http/render_view.php.
 */

/**
 * Validate CSRF token for the current POST request or terminate with HTTP 403.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @return void
 */
function verify_post_csrf(array $settings): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

    if (verify_csrf_token(is_string($token) ? $token : null)) {
        return;
    }

    http_response_code(403);
    echo render_view((string) $settings['paths']['views'], 'error_404', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Invalid security token',
        'errorCode' => '403',
        'errorHeading' => 'Session check failed',
        'errorMessage' => 'Your form expired or could not be verified. Please go back, refresh, and try again.',
    ]);
    exit;
}
