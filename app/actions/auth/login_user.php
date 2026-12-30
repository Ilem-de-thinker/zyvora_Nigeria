<?php
declare(strict_types=1);

/**
 * Purpose: Authenticate an existing user at POST /login and start a renewed session.
 * Inputs: $_POST (email, password, csrf_token).
 * Outputs: Redirects to /dashboard (or /onboarding/step-1 if no business yet) or back to /login with generic error.
 * Security notes: CSRF check, IP+email rate limits, password_verify(), generic error text, session_regenerate_id(true).
 * Uses: verify_post_csrf, check_rate_limit, validate_input, get_user_business, redirect_to, set_flash_message.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!check_rate_limit($pdo, 'login_ip', $ip, 15, 900) || ($email !== '' && !check_rate_limit($pdo, 'login_email', $email, 8, 900))) {
        set_flash_message('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
        redirect_to('/login');
    }

    $errors = validate_input(
        ['email' => $email, 'password' => $password],
        [
            'email' => ['rule' => v::email(), 'message' => 'Please enter a valid email address.'],
            'password' => ['rule' => v::stringType()->notEmpty(), 'message' => 'Please enter your password.'],
        ]
    );

    if ($errors !== []) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['email' => $email];
        redirect_to('/login');
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, role, status, totp_enabled FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Always return the same generic error whether email is missing, suspended, or password is wrong.
    if (
        !is_array($user)
        || ($user['status'] ?? '') !== 'active'
        || !password_verify($password, (string) $user['password_hash'])
    ) {
        set_flash_message('error', 'Invalid email or password.');
        $_SESSION['form_old'] = ['email' => $email];
        redirect_to('/login');
    }

    // Require second factor before creating a full session for 2FA-enabled admin accounts.
    if ((string) $user['role'] === 'admin' && (int) ($user['totp_enabled'] ?? 0) === 1) {
        session_regenerate_id(true);
        $_SESSION['pending_2fa_user_id'] = (int) $user['id'];
        $_SESSION['pending_2fa_at'] = time();
        redirect_to('/login/2fa');
    }

    // Regenerate session ID on login to prevent session fixation.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['name'];

    if ((string) $user['role'] === 'admin') {
        redirect_to('/admin');
    }

    $business = get_user_business($pdo, (int) $user['id']);
    if ($business === null && (string) $user['role'] === 'merchant') {
        redirect_to('/onboarding/step-1');
    }

    redirect_to('/dashboard');
};
