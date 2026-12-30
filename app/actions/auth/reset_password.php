<?php
declare(strict_types=1);

/**
 * Purpose: Verify a hashed reset token and update the user's password at POST /reset-password.
 * Inputs: $_POST (token, password, password_confirmation, csrf_token).
 * Outputs: Updates password_hash, marks token used, and redirects to /login.
 * Security notes: CSRF check, rate limit, SHA-256 token lookup, 1-hour expiry enforcement, PASSWORD_DEFAULT hash.
 * Uses: verify_post_csrf, check_rate_limit, validate_input, set_flash_message, redirect_to.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'password_reset_confirm', $ip, 10, 900)) {
        set_flash_message('error', 'Too many reset attempts. Please wait a few minutes and try again.');
        redirect_to('/forgot-password');
    }

    $token = trim((string) ($_POST['token'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    $errors = validate_input(
        ['password' => $password],
        ['password' => ['rule' => v::stringType()->length(8, 255), 'message' => 'Password must be at least 8 characters.']]
    );

    if ($confirm !== '' && $password !== $confirm) {
        $errors['password_confirmation'] = 'Passwords do not match.';
    }

    if ($errors !== []) {
        $_SESSION['form_errors'] = $errors;
        redirect_to('/reset-password?token=' . urlencode($token));
    }

    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token_hash = :hash LIMIT 1'
    );
    $stmt->execute([':hash' => $tokenHash]);
    $row = $stmt->fetch();

    $expired = !is_array($row)
        || $row['used_at'] !== null
        || strtotime((string) $row['expires_at']) < time();

    if ($expired) {
        set_flash_message('error', 'That password reset link is invalid or has expired.');
        redirect_to('/forgot-password');
    }

    $now = gmdate('c');
    $newHash = password_hash($password, PASSWORD_DEFAULT);

    // Update password and consume the reset token atomically so tokens cannot be reused.
    $pdo->beginTransaction();
    try {
        $updateUser = $pdo->prepare(
            'UPDATE users SET password_hash = :hash, updated_at = :updated_at WHERE id = :id'
        );
        $updateUser->execute([
            ':hash' => $newHash,
            ':updated_at' => $now,
            ':id' => (int) $row['user_id'],
        ]);

        $consumeToken = $pdo->prepare('UPDATE password_resets SET used_at = :used_at WHERE id = :id');
        $consumeToken->execute([':used_at' => $now, ':id' => (int) $row['id']]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    set_flash_message('success', 'Your password has been updated. You can sign in now.');
    redirect_to('/login');
};
