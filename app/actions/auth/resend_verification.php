<?php
declare(strict_types=1);

/**
 * Purpose: Resend a fresh email verification link to the signed-in merchant at POST /dashboard/verify-email/resend.
 * Inputs: $settings (array), $pdo (PDO), $_POST['csrf_token'].
 * Outputs: Inserts new SHA-256 token in email_verifications, calls send_email(), redirects to /dashboard.
 * Security notes: Guarded by require_login() + CSRF + rate limit (3/hour per user).
 * Uses: require_login, verify_post_csrf, check_rate_limit, send_email, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    verify_post_csrf($settings);

    if (!empty($user['email_verified_at'])) {
        set_flash_message('info', 'Your email address is already verified.');
        redirect_to('/dashboard');
    }

    if (!check_rate_limit($pdo, 'verify_resend', 'u:' . (int) $user['id'], 3, 3600)) {
        set_flash_message('error', 'Please wait a little while before requesting another verification email.');
        redirect_to('/dashboard');
    }

    $rawToken = bin2hex(random_bytes(24));
    $now = gmdate('c');
    $expiresAt = gmdate('c', time() + 86400);

    $pdo->prepare(
        'INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at)
         VALUES (:uid, :hash, :exp, :now)'
    )->execute([
        ':uid' => (int) $user['id'],
        ':hash' => hash('sha256', $rawToken),
        ':exp' => $expiresAt,
        ':now' => $now,
    ]);

    $verifyUrl = rtrim((string) ($settings['app_url'] ?? ''), '/') . '/verify-email?token=' . rawurlencode($rawToken);
    send_email(
        $settings,
        (string) $user['email'],
        (string) $user['name'],
        'Verify your Zyvora NG email address',
        [
            'Hi ' . (string) $user['name'] . ',',
            'Click below to verify your email address and take your page live.',
            'This link expires in 24 hours.',
        ],
        'Verify email',
        $verifyUrl
    );

    set_flash_message('success', 'A fresh verification link has been sent to your email.');
    redirect_to('/dashboard');
};
