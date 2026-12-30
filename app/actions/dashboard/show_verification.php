<?php
declare(strict_types=1);

/**
 * Purpose: Display the 4-step merchant KYC verification flow & status page at GET /dashboard/verification.
 * Inputs: $settings (array), $pdo (PDO), optional $_GET['step'].
 * Outputs: Renders dashboard/verification.php with current draft/submission data (NIN strictly masked).
 * Security notes: Scoped to authenticated merchant's business_id; NEVER sends plaintext NIN to view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];

    $stmt = $pdo->prepare('SELECT * FROM kyc_submissions WHERE business_id = :bid ORDER BY id DESC LIMIT 1');
    $stmt->execute([':bid' => $businessId]);
    $submission = $stmt->fetch() ?: null;

    $reqCacStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'require_cac_for_payments' LIMIT 1");
    $reqCacStmt->execute();
    $requireCac = ((string) ($reqCacStmt->fetchColumn() ?? '1')) === '1';

    $retentionStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'kyc_retention_days' LIMIT 1");
    $retentionStmt->execute();
    $retentionDays = max(7, (int) ($retentionStmt->fetchColumn() ?: ($settings['kyc']['retention_days'] ?? 90)));

    $activeStep = (int) ($_GET['step'] ?? ($submission['current_step'] ?? 1));
    if ($activeStep < 1 || $activeStep > 4) {
        $activeStep = 1;
    }

    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    $banks = $secretKey !== '' ? get_nigerian_banks($secretKey) : [];

    $kycStatus = (string) ($submission['status'] ?? $business['kyc_status'] ?? 'not_started');
    $isLocked = in_array($kycStatus, ['submitted', 'pending', 'in_review', 'approved'], true);

    echo render_view((string) $settings['paths']['views'], 'dashboard/verification', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Verification (KYC) — Zyvora NG',
        'activeSection' => 'verification',
        'user' => $user,
        'business' => $business,
        'submission' => $submission,
        'kycStatus' => $kycStatus,
        'isLocked' => $isLocked,
        'activeStep' => $activeStep,
        'requireCac' => $requireCac,
        'retentionDays' => $retentionDays,
        'banks' => $banks,
        'hasEncKey' => trim((string) ($settings['kyc']['encryption_key'] ?? '')) !== '',
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
