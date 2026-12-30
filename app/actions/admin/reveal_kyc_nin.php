<?php
declare(strict_types=1);

/**
 * Purpose: Decrypt and reveal a merchant's full 11-digit NIN to an authenticated admin ONLY after password re-entry.
 * Inputs: $_POST (id, admin_password, csrf_token).
 * Outputs: JSON {ok, nin} with Cache-Control: no-store.
 * Security notes: CSRF + require_admin() + rate limit (10/15m) + password_verify() + mandatory audit_log entry.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (!check_rate_limit($pdo, 'kyc_reveal_nin', 'admin:' . (int) $admin['id'], 10, 900)) {
        json_response(['ok' => false, 'error' => 'Too many reveal requests. Please wait 15 minutes.'], 429);
    }

    $password = (string) ($_POST['admin_password'] ?? '');
    $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $pwStmt->execute([':id' => (int) $admin['id']]);
    $hash = (string) ($pwStmt->fetchColumn() ?: '');

    if ($password === '' || $hash === '' || !password_verify($password, $hash)) {
        write_audit_log($pdo, 'kyc.nin_reveal_denied', (int) $admin['id'], null, 'kyc_submission', (int) ($_POST['id'] ?? 0), []);
        json_response(['ok' => false, 'error' => 'Incorrect admin password.'], 403);
    }

    $kycId = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, business_id, nin_ciphertext, nin_iv, nin_tag, nin_last3 FROM kyc_submissions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $kycId]);
    $row = $stmt->fetch();

    if (!is_array($row) || empty($row['nin_ciphertext'])) {
        json_response(['ok' => false, 'error' => 'Encrypted NIN record not found.'], 404);
    }

    try {
        $plainNin = kyc_decrypt_nin(
            $settings,
            (string) $row['nin_ciphertext'],
            (string) $row['nin_iv'],
            (string) $row['nin_tag']
        );
    } catch (Throwable) {
        json_response(['ok' => false, 'error' => 'Unable to decrypt NIN. Check KYC_ENCRYPTION_KEY configuration.'], 500);
    }

    // Record reveal in audit log (NEVER log the decrypted NIN itself!).
    write_audit_log($pdo, 'kyc.nin_revealed', (int) $admin['id'], (int) $row['business_id'], 'kyc_submission', $kycId, [
        'nin_last3' => (string) ($row['nin_last3'] ?? ''),
    ]);

    json_response(['ok' => true, 'nin' => $plainNin]);
};
