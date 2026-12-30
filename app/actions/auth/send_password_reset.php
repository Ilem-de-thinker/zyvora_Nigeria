<?php
declare(strict_types=1);

/**
 * Purpose: Create a hashed 1-hour password reset token and attempt to email it at POST /forgot-password.
 * Inputs: $_POST (email, csrf_token).
 * Outputs: Always redirects with the same generic confirmation message.
 * Security notes: CSRF check, rate limit, SHA-256 token hashing, 1-hour expiry, never reveals whether email exists.
 * Uses: verify_post_csrf, check_rate_limit, validate_input, send_mail, write_log, set_flash_message, redirect_to.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!check_rate_limit($pdo, 'password_reset_request', $ip, 6, 900)) {
        set_flash_message('error', 'Too many reset requests. Please wait a few minutes and try again.');
        redirect_to('/forgot-password');
    }

    $genericMessage = 'If an account matches that email, we have sent a password reset link.';
    $errors = validate_input(
        ['email' => $email],
        ['email' => ['rule' => v::email(), 'message' => 'Please enter a valid email address.']]
    );

    if ($errors !== []) {
        set_flash_message('info', $genericMessage);
        redirect_to('/forgot-password');
    }

    $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = :email AND status = :status LIMIT 1');
    $stmt->execute([':email' => $email, ':status' => 'active']);
    $user = $stmt->fetch();

    if (is_array($user)) {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $now = gmdate('c');
        $expiresAt = gmdate('c', time() + 3600);

        $insert = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, :expires_at, :created_at)'
        );
        $insert->execute([
            ':user_id' => (int) $user['id'],
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
            ':created_at' => $now,
        ]);

        $resetUrl = rtrim((string) $settings['app_url'], '/') . '/reset-password?token=' . urlencode($rawToken);
        $mailResult = send_mail(
            (array) $settings['mail'],
            (string) $user['email'],
            (string) $user['name'],
            'Reset your Zyvora password',
            '<p>Use the link below to reset your password. It expires in 1 hour.</p>'
            . '<p><a href="' . escape_html($resetUrl) . '">Reset password</a></p>',
            "Use this link within 1 hour to reset your password:\n" . $resetUrl
        );

        // Log only delivery failure without recording the raw token or credentials.
        if (!$mailResult['sent']) {
            write_log((string) $settings['paths']['logs'], 'WARNING', 'Password reset email failed to send', [
                'user_id' => (int) $user['id'],
                'error' => $mailResult['error'],
            ]);
        }
    }

    set_flash_message('info', $genericMessage);
    redirect_to('/forgot-password');
};
