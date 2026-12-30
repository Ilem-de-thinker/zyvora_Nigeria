<?php
declare(strict_types=1);

/**
 * Purpose: Unlink Google sign-in from the merchant's account at POST /dashboard/settings/google/unlink.
 * Inputs: CSRF token via POST.
 * Outputs: Deletes Google identity row only when the account already has a password set.
 * Security notes: CSRF check, strict user_id scoping, refuses to lock out Google-only accounts.
 * Uses: require_merchant, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user] = require_merchant($pdo);
    verify_post_csrf($settings);

    $stmt = $pdo->prepare('SELECT has_password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $user['id']]);
    $hasPassword = (int) $stmt->fetchColumn() === 1;

    if (!$hasPassword) {
        set_flash_message('error', 'Please set a password before unlinking Google so you can always sign in.');
        redirect_to('/dashboard/settings');
    }

    $pdo->prepare("DELETE FROM user_identities WHERE user_id = :uid AND provider = 'google'")
        ->execute([':uid' => (int) $user['id']]);
    write_audit_log($pdo, 'google_identity_unlinked', (int) $user['id'], null, 'user', (int) $user['id'], []);

    set_flash_message('success', 'Google sign-in has been unlinked from your account.');
    redirect_to('/dashboard/settings');
};
