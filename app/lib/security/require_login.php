<?php
declare(strict_types=1);

/**
 * Purpose: Guard protected routes by verifying an active authenticated user in the session.
 * Inputs: $pdo (PDO) active database connection.
 * Outputs: Authenticated user array [id, name, email, role, status] or redirects to /login.
 * Security notes: Re-queries users table so suspended or deleted accounts lose access immediately.
 * Uses: app/lib/http/redirect_to.php, app/lib/http/set_flash_message.php, users table.
 */

/**
 * Require a valid, active logged-in user and return their minimal account record.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @return array{id: int, name: string, email: string, role: string, status: string}
 */
function require_login(PDO $pdo): array
{
    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) || $userId <= 0) {
        set_flash_message('info', 'Please sign in to continue.');
        redirect_to('/login');
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, role, status, email_verified_at FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    // Clear stale session state if the account no longer exists or is suspended.
    if (!is_array($user) || ($user['status'] ?? '') !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        set_flash_message('error', 'Please sign in to continue.');
        redirect_to('/login');
    }

    return [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
        'status' => (string) $user['status'],
        'email_verified_at' => $user['email_verified_at'] !== null ? (string) $user['email_verified_at'] : null,
    ];
}
