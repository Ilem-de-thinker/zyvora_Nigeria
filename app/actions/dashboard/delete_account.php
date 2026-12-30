<?php
declare(strict_types=1);

/**
 * Purpose: Schedule account deletion with a 7-day cooldown (or finalize if cooldown expired) at POST /dashboard/settings/delete-account.
 * Inputs: $_POST (confirm_password, confirm_phrase, csrf_token).
 * Outputs: Verifies password and confirmation phrase, sets deletion_scheduled_at (+7 days), logs audit entry, or deletes after cooldown.
 * Security notes: CSRF check, password_verify confirmation, explicit "DELETE" confirmation phrase, audit trail.
 * Uses: require_merchant, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $userId = (int) $user['id'];
    $password = (string) ($_POST['confirm_password'] ?? '');
    $phrase = strtoupper(trim((string) ($_POST['confirm_phrase'] ?? '')));

    $stmt = $pdo->prepare('SELECT password_hash, deletion_scheduled_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    $hash = is_array($row) ? (string) ($row['password_hash'] ?? '') : '';

    if ($hash === '' || !password_verify($password, $hash)) {
        set_flash_message('error', 'Incorrect password. Account deletion was not started.');
        redirect_to('/dashboard/settings');
    }

    if ($phrase !== 'DELETE') {
        set_flash_message('error', 'Please type DELETE to confirm account deletion.');
        redirect_to('/dashboard/settings');
    }

    $existingScheduled = is_array($row) ? (string) ($row['deletion_scheduled_at'] ?? '') : '';

    // Allow immediate final deletion only after the 7-day cooldown has elapsed.
    if ($existingScheduled !== '' && strtotime($existingScheduled) <= time()) {
        $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $userId]);
        $_SESSION = [];
        session_regenerate_id(true);
        set_flash_message('info', 'Your account and business page have been permanently deleted.');
        redirect_to('/');
    }

    $now = gmdate('c');
    $scheduledAt = gmdate('c', time() + 7 * 86400);
    $pdo->prepare('UPDATE users SET deletion_requested_at = :now, deletion_scheduled_at = :sched WHERE id = :id')
        ->execute([':now' => $now, ':sched' => $scheduledAt, ':id' => $userId]);

    write_audit_log($pdo, 'account.deletion_requested', $userId, (int) $business['id'], 'user', $userId, [
        'scheduled_at' => $scheduledAt,
    ]);

    set_flash_message('warning', 'Account deletion scheduled for ' . substr($scheduledAt, 0, 10) . ' (7-day cooldown). You can cancel anytime from Settings before then.');
    redirect_to('/dashboard/settings');
};
