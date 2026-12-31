<?php
declare(strict_types=1);

/**
 * Purpose: Handle Google OAuth 2.0 callback at GET /auth/google/callback.
 * Inputs: $_GET (code, state, error), HttpOnly zyvora_google_oauth cookie.
 * Outputs: Links/creates verified user in user_identities, respects admin 2FA, signs user in.
 * Security notes: Rate-limited, checks state in constant time, verifies RS256 ID token locally (iss, aud, exp, nonce, email_verified),
 *                 never leaks token internals, prevents duplicate/replayed code reuse via cookie clearing + single-use nonce.
 * Uses: google_consume_oauth_cookie, google_exchange_code, google_fetch_jwks, google_verify_id_token, get_user_business, write_audit_log.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'google_oauth_cb', $ip, 25, 600)) {
        set_flash_message('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
        redirect_to('/login');
    }

    $cookieData = google_consume_oauth_cookie($settings);

    if (!empty($_GET['error'])) {
        set_flash_message('info', 'Google sign-in was cancelled.');
        redirect_to('/login');
    }

    if (!google_oauth_enabled($settings)) {
        set_flash_message('error', 'Google sign-in is not available right now.');
        redirect_to('/login');
    }

    $code = trim((string) ($_GET['code'] ?? ''));
    $state = trim((string) ($_GET['state'] ?? ''));
    if ($cookieData === null || $code === '' || $state === '' || !hash_equals($cookieData['state'], $state)) {
        set_flash_message('error', 'We could not verify your Google sign-in session. Please try again.');
        redirect_to('/login');
    }

    // Prevent code replay inside the same window.
    $codeHash = hash('sha256', $code);
    if (!check_rate_limit($pdo, 'google_code_replay', $codeHash, 1, 600)) {
        set_flash_message('error', 'That Google sign-in link has already been used. Please try again.');
        redirect_to('/login');
    }

    $exchange = google_exchange_code($settings, $code, $cookieData['verifier']);
    if (!$exchange['ok'] || $exchange['id_token'] === null) {
        set_flash_message('error', 'Could not complete Google sign-in. Please try again.');
        redirect_to('/login');
    }

    $jwks = google_fetch_jwks($settings, false);
    $verified = google_verify_id_token(
        $exchange['id_token'],
        (string) ($settings['google']['client_id'] ?? ''),
        $cookieData['nonce'],
        $jwks
    );

    if (!$verified['ok'] && str_contains((string) $verified['error'], 'Signing key')) {
        $jwks = google_fetch_jwks($settings, true);
        $verified = google_verify_id_token(
            $exchange['id_token'],
            (string) ($settings['google']['client_id'] ?? ''),
            $cookieData['nonce'],
            $jwks
        );
    }

    if (!$verified['ok'] || $verified['claims'] === null) {
        set_flash_message('error', 'We could not verify your Google account. Please sign in with email or try again.');
        redirect_to('/login');
    }

    $claims = $verified['claims'];
    $sub = trim((string) $claims['sub']);
    $email = strtolower(trim((string) $claims['email']));
    $displayName = trim((string) ($claims['name'] ?? explode('@', $email)[0]));
    if ($displayName === '') {
        $displayName = 'Zyvora Member';
    }
    $now = gmdate('c');

    // 1. Check if this Google sub is already linked.
    $idStmt = $pdo->prepare(
        "SELECT u.id, u.name, u.email, u.role, u.status, u.totp_enabled
         FROM user_identities ui
         JOIN users u ON u.id = ui.user_id
         WHERE ui.provider = 'google' AND ui.provider_sub = :sub
         LIMIT 1"
    );
    $idStmt->execute([':sub' => $sub]);
    $user = $idStmt->fetch();

    if (!is_array($user)) {
        // 2. Check if an account with the verified email already exists.
        $uStmt = $pdo->prepare('SELECT id, name, email, role, status, totp_enabled FROM users WHERE LOWER(email) = :email LIMIT 1');
        $uStmt->execute([':email' => $email]);
        $user = $uStmt->fetch();

        if (is_array($user)) {
            if (($user['status'] ?? '') !== 'active') {
                set_flash_message('error', 'This account is currently unavailable. Please contact support.');
                redirect_to('/login');
            }
            $pdo->prepare(
                db_insert_ignore_keyword($pdo) . " INTO user_identities (user_id, provider, provider_sub, email, created_at)
                 VALUES (:uid, 'google', :sub, :email, :now)"
            )->execute([':uid' => (int) $user['id'], ':sub' => $sub, ':email' => $email, ':now' => $now]);
            $pdo->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, :email_verified_at), updated_at = :updated_at WHERE id = :id')
                ->execute([':email_verified_at' => $now, ':updated_at' => $now, ':id' => (int) $user['id']]);
            write_audit_log($pdo, 'google_identity_linked', (int) $user['id'], null, 'user', (int) $user['id'], ['email' => $email]);
        } else {
            // 3. Create new verified merchant account and send to onboarding.
            $randomPass = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, has_password, role, status, email_verified_at, created_at, updated_at)
                 VALUES (:name, :email, :hash, 0, 'merchant', 'active', :email_verified_at, :created_at, :updated_at)"
            )->execute([
                ':name' => mb_substr($displayName, 0, 120),
                ':email' => $email,
                ':hash' => $randomPass,
                ':email_verified_at' => $now,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            $newId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                "INSERT INTO user_identities (user_id, provider, provider_sub, email, created_at)
                 VALUES (:uid, 'google', :sub, :email, :now)"
            )->execute([':uid' => $newId, ':sub' => $sub, ':email' => $email, ':now' => $now]);
            $user = ['id' => $newId, 'name' => $displayName, 'email' => $email, 'role' => 'merchant', 'status' => 'active', 'totp_enabled' => 0];
            write_audit_log($pdo, 'google_account_created', $newId, null, 'user', $newId, ['email' => $email]);
        }
    }

    if (($user['status'] ?? '') !== 'active') {
        set_flash_message('error', 'This account is currently unavailable. Please contact support.');
        redirect_to('/login');
    }

    // Preserve admin 2FA requirement even when signing in via Google.
    if ((string) $user['role'] === 'admin' && (int) ($user['totp_enabled'] ?? 0) === 1) {
        session_regenerate_id(true);
        $_SESSION['pending_2fa_user_id'] = (int) $user['id'];
        $_SESSION['pending_2fa_at'] = time();
        redirect_to('/login/2fa');
    }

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
