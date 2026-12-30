<?php
declare(strict_types=1);

/**
 * Purpose: Display the upgraded Admin KYC review queue at GET /admin/kyc (oldest-first).
 * Inputs: $settings (array), $pdo (PDO), $_GET['status'].
 * Outputs: Renders admin/kyc.php with duplicate NIN HMAC counts, name similarity hints, and policy settings.
 * Security notes: Guarded by require_admin(); NEVER selects or passes decrypted NIN to the view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $allowedStatuses = ['submitted', 'in_review', 'needs_more_info', 'approved', 'rejected', 'revoked', 'all'];
    $status = (string) ($_GET['status'] ?? 'submitted');
    if ($status === 'pending') {
        $status = 'submitted';
    }
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'submitted';
    }

    $sql = 'SELECT k.id, k.business_id, k.document_type, k.nin_last3, k.nin_hmac,
                   k.full_name, k.dob, k.phone, k.business_type, k.business_name AS kyc_business_name,
                   k.cac_number, k.nin_doc_path, k.selfie_doc_path, k.cac_doc_path,
                   k.payout_bank_name, k.payout_account_last4, k.payout_account_name,
                   k.admin_checklist_json, k.status, k.reviewer_note, k.created_at, k.submitted_at, k.reviewed_at,
                   b.name AS business_name, b.slug AS business_slug, u.email AS owner_email
            FROM kyc_submissions k
            INNER JOIN businesses b ON b.id = k.business_id
            INNER JOIN users u ON u.id = b.user_id';
    $bind = [];
    if ($status !== 'all') {
        $sql .= ' WHERE k.status = :status';
        $bind[':status'] = $status;
    }
    // Oldest-first for fair manual review queue handling.
    $sql .= ' ORDER BY COALESCE(k.submitted_at, k.created_at) ASC, k.id ASC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $rows = $stmt->fetchAll() ?: [];

    // Precompute duplicate NIN HMAC flags (count distinct businesses sharing the same HMAC).
    $dupCounts = [];
    $dupRows = $pdo->query("SELECT nin_hmac, COUNT(DISTINCT business_id) AS c FROM kyc_submissions WHERE nin_hmac IS NOT NULL AND nin_hmac != '' GROUP BY nin_hmac")?->fetchAll() ?: [];
    foreach ($dupRows as $dr) {
        $dupCounts[(string) $dr['nin_hmac']] = (int) $dr['c'];
    }

    $submissions = [];
    foreach ($rows as $r) {
        $hmac = (string) ($r['nin_hmac'] ?? '');
        $r['duplicate_nin'] = $hmac !== '' && (($dupCounts[$hmac] ?? 0) > 1);
        $r['duplicate_count'] = $hmac !== '' ? ($dupCounts[$hmac] ?? 0) : 0;
        $r['name_match_payout'] = kyc_name_similarity((string) ($r['full_name'] ?? ''), (string) ($r['payout_account_name'] ?? ''));
        $r['name_match_biz'] = kyc_name_similarity((string) ($r['full_name'] ?? ''), (string) ($r['kyc_business_name'] ?? $r['business_name'] ?? ''));
        unset($r['nin_hmac']); // Never pass raw HMAC to HTML template.
        $submissions[] = $r;
    }

    $reqCacStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'require_cac_for_payments' LIMIT 1");
    $reqCacStmt->execute();
    $requireCac = ((string) ($reqCacStmt->fetchColumn() ?? '1')) === '1';

    $retStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'kyc_retention_days' LIMIT 1");
    $retStmt->execute();
    $retentionDays = max(7, (int) ($retStmt->fetchColumn() ?: ($settings['kyc']['retention_days'] ?? 90)));

    echo render_view((string) $settings['paths']['views'], 'admin/kyc', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'KYC review — Admin — Zyvora NG',
        'activeSection' => 'kyc',
        'admin' => $admin,
        'submissions' => $submissions,
        'statusFilter' => $status,
        'requireCac' => $requireCac,
        'retentionDays' => $retentionDays,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
