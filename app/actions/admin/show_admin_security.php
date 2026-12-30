<?php
declare(strict_types=1);

/**
 * Purpose: Show optional TOTP two-factor authentication setup page for admins at GET /admin/security.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders admin/security.php with current 2FA status and pending setup secret/otpauth URI.
 * Security notes: Guarded by require_admin(); never exposes stored active totp_secret back to the browser.
 * Uses: require_admin, generate_totp_secret, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $stmt = $pdo->prepare('SELECT totp_enabled FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $admin['id']]);
    $enabled = ((int) $stmt->fetchColumn()) === 1;

    $setupSecret = '';
    $otpauthUri = '';
    if (!$enabled) {
        if (empty($_SESSION['admin_2fa_setup_secret'])) {
            $_SESSION['admin_2fa_setup_secret'] = generate_totp_secret();
        }
        $setupSecret = (string) $_SESSION['admin_2fa_setup_secret'];
        $issuer = rawurlencode((string) ($settings['app_name'] ?? 'Zyvora NG'));
        $label = rawurlencode((string) ($settings['app_name'] ?? 'Zyvora NG') . ':' . (string) $admin['email']);
        $otpauthUri = "otpauth://totp/{$label}?secret={$setupSecret}&issuer={$issuer}&digits=6&period=30";
    }

    echo render_view((string) $settings['paths']['views'], 'admin/security', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Admin security (2FA) — Zyvora NG',
        'activeSection' => 'security',
        'admin' => $admin,
        'totpEnabled' => $enabled,
        'setupSecret' => $setupSecret,
        'otpauthUri' => $otpauthUri,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
