<?php
declare(strict_types=1);

/**
 * Purpose: Update central platform checkout fee settings at POST /admin/fees/save.
 * Inputs: $_POST (fee_percent, flat_naira, csrf_token).
 * Outputs: Stores platform_fee_bps (integer basis points) and platform_fee_flat_kobo (integer kobo) in platform_settings.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); clamps bounds (0%–50%, flat >= 0).
 * Uses: require_admin, verify_post_csrf, parse_naira_to_kobo, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $rawPercent = trim((string) ($_POST['fee_percent'] ?? ''));
    if ($rawPercent === '' || !is_numeric($rawPercent)) {
        set_flash_message('error', 'Enter a valid platform fee percentage (0 to 50).');
        redirect_to('/admin/fees');
    }

    $percentVal = (float) $rawPercent;
    if ($percentVal < 0 || $percentVal > 50) {
        set_flash_message('error', 'Platform fee percentage must be between 0% and 50%.');
        redirect_to('/admin/fees');
    }
    $feeBps = (int) round($percentVal * 100);

    $rawFlat = trim((string) ($_POST['flat_naira'] ?? '0'));
    $flatKobo = $rawFlat === '' ? 0 : parse_naira_to_kobo($rawFlat);
    if ($flatKobo === null || $flatKobo < 0 || $flatKobo > 10000000) {
        set_flash_message('error', 'Enter a valid flat fee in naira (0 or higher).');
        redirect_to('/admin/fees');
    }

    $now = gmdate('c');
    $upsert = $pdo->prepare(
        db_upsert_sql(
            $pdo,
            'platform_settings',
            ['setting_key', 'setting_value', 'updated_by', 'updated_at'],
            [':key', ':val', ':by', ':now'],
            ['setting_key'],
            ['setting_value', 'updated_by', 'updated_at']
        )
    );
    $upsert->execute([':key' => 'platform_fee_bps', ':val' => (string) $feeBps, ':by' => (int) $admin['id'], ':now' => $now]);
    $upsert->execute([':key' => 'platform_fee_flat_kobo', ':val' => (string) $flatKobo, ':by' => (int) $admin['id'], ':now' => $now]);

    write_audit_log($pdo, 'platform_fee.updated', (int) $admin['id'], null, 'platform_settings', null, [
        'fee_bps' => $feeBps,
        'flat_kobo' => $flatKobo,
    ]);

    set_flash_message('success', 'Platform fee updated to ' . number_format($feeBps / 100, 2) . '% + ' . format_naira($flatKobo) . '.');
    redirect_to('/admin/fees');
};
