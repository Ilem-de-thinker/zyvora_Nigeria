<?php
declare(strict_types=1);

/**
 * Purpose: Cancel a pending scheduled account deletion during the 7-day cooldown at POST /dashboard/settings/cancel-deletion.
 * Inputs: $_POST['csrf_token'].
 * Outputs: Clears users.deletion_requested_at and deletion_scheduled_at and redirects back to /dashboard/settings.
 * Security notes: Guarded by require_merchant() + CSRF check; scoped strictly to authenticated user ID.
 * Uses: require_merchant, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $userId = (int) $user['id'];
    $pdo->prepare('UPDATE users SET deletion_requested_at = NULL, deletion_scheduled_at = NULL WHERE id = :id')
        ->execute([':id' => $userId]);

    write_audit_log($pdo, 'account.deletion_cancelled', $userId, (int) $business['id'], 'user', $userId, []);

    set_flash_message('success', 'Your scheduled account deletion has been cancelled.');
    redirect_to('/dashboard/settings');
};
