<?php
declare(strict_types=1);

/**
 * Purpose: Render merchant Settings screen at GET /dashboard/settings.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/settings.php (profile, WhatsApp, socials, password, KYC status, delete account).
 * Security notes: Guarded by require_merchant(); never exposes password hashes or private KYC file paths to HTML.
 * Uses: require_merchant, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $kycStmt = $pdo->prepare(
        'SELECT document_type, id_number, status, reviewer_note, created_at
         FROM kyc_submissions
         WHERE business_id = :bid
         ORDER BY id DESC
         LIMIT 1'
    );
    $kycStmt->execute([':bid' => (int) $business['id']]);
    $kyc = $kycStmt->fetch() ?: null;

    $delStmt = $pdo->prepare('SELECT has_password, deletion_requested_at, deletion_scheduled_at FROM users WHERE id = :id LIMIT 1');
    $delStmt->execute([':id' => (int) $user['id']]);
    $delRow = $delStmt->fetch() ?: [];

    $gStmt = $pdo->prepare("SELECT email, created_at FROM user_identities WHERE user_id = :uid AND provider = 'google' LIMIT 1");
    $gStmt->execute([':uid' => (int) $user['id']]);
    $googleIdentity = $gStmt->fetch() ?: null;

    echo render_view((string) $settings['paths']['views'], 'dashboard/settings', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Settings — ' . (string) $business['name'],
        'activeSection' => 'settings',
        'user' => $user,
        'business' => $business,
        'kyc' => is_array($kyc) ? $kyc : null,
        'hasPassword' => (int) ($delRow['has_password'] ?? 1) === 1,
        'googleIdentity' => is_array($googleIdentity) ? $googleIdentity : null,
        'googleEnabled' => google_oauth_enabled($settings),
        'deletionRequestedAt' => !empty($delRow['deletion_requested_at']) ? (string) $delRow['deletion_requested_at'] : null,
        'deletionScheduledAt' => !empty($delRow['deletion_scheduled_at']) ? (string) $delRow['deletion_scheduled_at'] : null,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
