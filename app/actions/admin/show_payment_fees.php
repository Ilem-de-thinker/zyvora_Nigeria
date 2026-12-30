<?php
declare(strict_types=1);

/**
 * Purpose: Show the central platform checkout fee configuration page at GET /admin/fees.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders admin/fees.php with current integer basis points and flat kobo fee.
 * Security notes: Guarded by require_admin().
 * Uses: require_admin, get_platform_fee_config, calculate_platform_fee, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    $feeConfig = get_platform_fee_config($pdo);
    $sampleTotalKobo = 1000000; // ₦10,000 example
    $sampleSplit = calculate_platform_fee($sampleTotalKobo, $feeConfig['fee_bps'], $feeConfig['flat_kobo']);

    echo render_view((string) $settings['paths']['views'], 'admin/fees', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Payment fees — Admin — Zyvora NG',
        'activeSection' => 'fees',
        'admin' => $admin,
        'feeConfig' => $feeConfig,
        'sampleTotalKobo' => $sampleTotalKobo,
        'sampleSplit' => $sampleSplit,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
