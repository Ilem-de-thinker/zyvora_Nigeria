<?php
declare(strict_types=1);

/**
 * Purpose: Ensure the first admin account exists based on ADMIN_EMAIL on initial run.
 * Inputs: $pdo (PDO), $settings (array).
 * Outputs: None; promotes matching email user to admin or inserts an admin placeholder account if none exists.
 * Security notes: Never logs or stores plaintext passwords; newly created accounts must use password reset to set a password.
 * Uses: users table, write_audit_log.
 */

/**
 * Create or promote the first platform admin account when ADMIN_EMAIL is configured and no admin exists.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param array<string, mixed> $settings Application settings array.
 * @return void
 */
function ensure_first_admin(PDO $pdo, array $settings): void
{
    $adminEmail = strtolower(trim((string) ($settings['admin_email'] ?? '')));
    if ($adminEmail === '' || filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        return;
    }

    $existingAdmin = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($existingAdmin > 0) {
        return;
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $adminEmail]);
    $userId = $stmt->fetchColumn();
    $now = gmdate('c');

    if ($userId !== false) {
        $pdo->prepare("UPDATE users SET role = 'admin', status = 'active', updated_at = :now WHERE id = :id")
            ->execute([':now' => $now, ':id' => (int) $userId]);
        write_audit_log($pdo, 'admin.bootstrapped', (int) $userId, null, 'user', (int) $userId, ['source' => 'ADMIN_EMAIL_promote']);
        return;
    }

    // Generate an unguessable password hash so the admin claims access via /forgot-password.
    $randomHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role, status, created_at, updated_at)
         VALUES (:name, :email, :hash, 'admin', 'active', :created_at, :updated_at)"
    );
    $insert->execute([
        ':name' => 'Admin',
        ':email' => $adminEmail,
        ':hash' => $randomHash,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $newId = (int) $pdo->lastInsertId();
    write_audit_log($pdo, 'admin.bootstrapped', $newId, null, 'user', $newId, ['source' => 'ADMIN_EMAIL_create']);
}
