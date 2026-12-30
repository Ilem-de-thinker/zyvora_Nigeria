<?php
declare(strict_types=1);

/**
 * Purpose: Show the Store merchant payout setup, online payments toggle, and earnings summary at GET /dashboard/payouts.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders dashboard/payouts.php with masked payout info, eligibility state, fee rate, and earnings.
 * Security notes: Guarded by require_merchant('store'); never exposes secret keys or full account numbers.
 * Uses: require_merchant, is_store_payment_eligible, get_platform_fee_config, get_nigerian_banks, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];

    $eligibility = is_store_payment_eligible($pdo, $businessId);
    $feeConfig = get_platform_fee_config($pdo);
    $paystackKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    $banks = get_nigerian_banks($paystackKey);

    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS paid_count,
            COALESCE(SUM(total_kobo), 0) AS gross_kobo,
            COALESCE(SUM(platform_fee_kobo), 0) AS fee_kobo,
            COALESCE(SUM(merchant_share_kobo), 0) AS net_kobo
         FROM orders
         WHERE business_id = :bid AND status IN ('paid', 'shipped', 'delivered')"
    );
    $sumStmt->execute([':bid' => $businessId]);
    $earnings = $sumStmt->fetch() ?: [
        'paid_count' => 0,
        'gross_kobo' => 0,
        'fee_kobo' => 0,
        'net_kobo' => 0,
    ];

    echo render_view((string) $settings['paths']['views'], 'dashboard/payouts', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Payouts — ' . (string) $business['name'] . ' — Zyvora NG',
        'activeSection' => 'payouts',
        'user' => $user,
        'business' => $business,
        'eligibility' => $eligibility,
        'feeConfig' => $feeConfig,
        'banks' => $banks,
        'earnings' => $earnings,
        'paystackConfigured' => $paystackKey !== '',
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
