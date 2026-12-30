<?php
declare(strict_types=1);

/**
 * Purpose: Validate and register a new merchant account at POST /register.
 * Inputs: $_POST (name, email, password, password_confirmation, csrf_token).
 * Outputs: Creates user, renews session, and redirects to /onboarding/step-1 (or back on error).
 * Security notes: CSRF check, rate limit, Respect\Validation, lowercase unique email, generic duplicate error, PASSWORD_DEFAULT hash.
 * Uses: verify_post_csrf, check_rate_limit, validate_input, redirect_to, set_flash_message.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'register', $ip, 10, 900)) {
        set_flash_message('error', 'Too many registration attempts. Please try again in a few minutes.');
        redirect_to('/register');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    $errors = validate_input(
        ['name' => $name, 'email' => $email, 'password' => $password],
        [
            'name' => ['rule' => v::stringType()->length(2, 100), 'message' => 'Please enter your name (2–100 characters).'],
            'email' => ['rule' => v::email()->length(5, 160), 'message' => 'Please enter a valid email address.'],
            'password' => ['rule' => v::stringType()->length(8, 255), 'message' => 'Password must be at least 8 characters.'],
        ]
    );

    $termsAccepted = ((string) ($_POST['terms_accepted'] ?? '')) === '1';
    if ($confirm !== '' && $password !== $confirm) {
        $errors['password_confirmation'] = 'Passwords do not match.';
    }
    if (!$termsAccepted) {
        $errors['terms_accepted'] = 'Please accept the Terms of Service and Privacy Policy to continue.';
    }

    if ($errors !== []) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['name' => $name, 'email' => $email, 'terms_accepted' => $termsAccepted ? '1' : ''];
        redirect_to('/register');
    }

    // Use a generic message if email already exists so callers cannot enumerate accounts.
    $existing = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $existing->execute([':email' => $email]);
    if ($existing->fetch() !== false) {
        set_flash_message('error', 'We could not create an account with those details. Try signing in or resetting your password.');
        $_SESSION['form_old'] = ['name' => $name, 'email' => $email];
        redirect_to('/register');
    }

    $now = gmdate('c');
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, status, terms_accepted_at, created_at, updated_at)
         VALUES (:name, :email, :password_hash, :role, :status, :terms_accepted_at, :created_at, :updated_at)'
    );
    $insert->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':role' => 'merchant',
        ':status' => 'active',
        ':terms_accepted_at' => $now,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $userId = (int) $pdo->lastInsertId();

    // Generate single-use email verification token (store only SHA-256 hash).
    $rawToken = bin2hex(random_bytes(24));
    $expiresAt = gmdate('c', time() + 86400);
    $pdo->prepare(
        'INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at)
         VALUES (:uid, :hash, :exp, :now)'
    )->execute([
        ':uid' => $userId,
        ':hash' => hash('sha256', $rawToken),
        ':exp' => $expiresAt,
        ':now' => $now,
    ]);

    $verifyUrl = rtrim((string) ($settings['app_url'] ?? ''), '/') . '/verify-email?token=' . rawurlencode($rawToken);
    send_email(
        $settings,
        $email,
        $name,
        'Verify your Zyvora email address',
        [
            "Hi {$name},",
            'Please verify your email address before your Zyvora storefront goes live.',
            'This link expires in 24 hours.',
        ],
        'Verify email',
        $verifyUrl
    );

    // Renew session ID immediately upon authentication to prevent session fixation.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'merchant';
    $_SESSION['user_name'] = $name;

    set_flash_message('success', 'Welcome to Zyvora! Please check your email to verify your address before going live.');
    redirect_to('/onboarding/step-1');
};
