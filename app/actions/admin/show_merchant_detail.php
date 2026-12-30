<?php
declare(strict_types=1);

/**
 * Purpose: Show one merchant's detail view at GET /admin/merchants/{id} with suspend/reactivate controls.
 * Inputs: $settings (array), $pdo (PDO), $params['id'].
 * Outputs: Renders admin/merchant_detail.php or 404.
 * Security notes: Guarded by require_admin(); prepared statements only; never exposes password hashes.
 * Uses: require_admin, check_subscription_status, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    $businessId = (int) ($params['id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT b.id, b.user_id, b.name, b.slug, b.type, b.category, b.whatsapp_number,
                b.contact_email, b.status, b.whatsapp_clicks, b.online_payments_enabled,
                b.admin_payments_disabled, b.payout_bank_name, b.payout_account_last4,
                b.payout_account_name, b.paystack_subaccount_code,
                b.created_at, b.updated_at,
                u.name AS owner_name, u.email AS owner_email, u.status AS owner_status
         FROM businesses b
         INNER JOIN users u ON u.id = b.user_id
         WHERE b.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $businessId]);
    $merchant = $stmt->fetch();

    if (!is_array($merchant)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Merchant not found',
        ]);
        return;
    }

    $pStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE business_id = :id');
    $pStmt->execute([':id' => $businessId]);
    $productCount = (int) $pStmt->fetchColumn();

    $sStmt = $pdo->prepare('SELECT COUNT(*) FROM services WHERE business_id = :id');
    $sStmt->execute([':id' => $businessId]);
    $serviceCount = (int) $sStmt->fetchColumn();

    $eStmt = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE business_id = :id');
    $eStmt->execute([':id' => $businessId]);
    $enquiryCount = (int) $eStmt->fetchColumn();

    $subStmt = $pdo->prepare(
        'SELECT s.id, s.billing_cycle, s.amount_kobo, s.status, s.paystack_reference, s.starts_at, s.ends_at, s.created_at, p.name AS plan_name
         FROM subscriptions s
         INNER JOIN plans p ON p.id = s.plan_id
         WHERE s.business_id = :id
         ORDER BY s.id DESC
         LIMIT 20'
    );
    $subStmt->execute([':id' => $businessId]);
    $subscriptions = $subStmt->fetchAll() ?: [];

    $kycStmt = $pdo->prepare(
        'SELECT id, document_type, id_number, status, reviewer_note, created_at, reviewed_at
         FROM kyc_submissions
         WHERE business_id = :id
         ORDER BY id DESC
         LIMIT 10'
    );
    $kycStmt->execute([':id' => $businessId]);
    $kycRows = $kycStmt->fetchAll() ?: [];

    $noun = (string) $merchant['type'] === 'business' ? 'page' : 'store';
    $subHealth = check_subscription_status($pdo, $businessId, $noun);

    echo render_view((string) $settings['paths']['views'], 'admin/merchant_detail', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => (string) $merchant['name'] . ' — Admin — Zyvora NG',
        'activeSection' => 'merchants',
        'admin' => $admin,
        'merchant' => $merchant,
        'productCount' => $productCount,
        'serviceCount' => $serviceCount,
        'enquiryCount' => $enquiryCount,
        'subscriptions' => $subscriptions,
        'kycRows' => $kycRows,
        'subHealth' => $subHealth,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
