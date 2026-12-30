<?php
declare(strict_types=1);

/**
 * Purpose: Guard admin-only routes by verifying the logged-in user has the admin role.
 * Inputs: $pdo (PDO) active database connection; $settings (array) for rendering friendly 403 view.
 * Outputs: Authenticated admin user array or renders HTTP 403 and exits.
 * Security notes: Always checks the live role from SQLite via require_login(), never trusting client cookies alone.
 * Uses: app/lib/security/require_login.php, app/lib/http/render_view.php.
 */

/**
 * Require an authenticated active user with role === 'admin'.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param array<string, mixed> $settings Application settings array.
 * @return array{id: int, name: string, email: string, role: string, status: string}
 */
function require_admin(PDO $pdo, array $settings): array
{
    $user = require_login($pdo);

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Access denied',
            'errorCode' => '403',
            'errorHeading' => 'Access denied',
            'errorMessage' => 'You do not have permission to view this page.',
        ]);
        exit;
    }

    return $user;
}
