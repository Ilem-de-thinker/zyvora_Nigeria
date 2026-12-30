<?php
declare(strict_types=1);

/**
 * Purpose: Display the plain-language KYC privacy notice at GET /kyc-privacy.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders marketing/kyc_privacy.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $retStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'kyc_retention_days' LIMIT 1");
    $retStmt->execute();
    $retentionDays = max(7, (int) ($retStmt->fetchColumn() ?: ($settings['kyc']['retention_days'] ?? 90)));

    echo render_view((string) $settings['paths']['views'], 'marketing/kyc_privacy', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'KYC Privacy Notice — ' . (string) $settings['app_name'],
        'retentionDays' => $retentionDays,
        'metaDescription' => 'How we protect, encrypt, retain, and delete your identity verification details.',
    ]);
};
