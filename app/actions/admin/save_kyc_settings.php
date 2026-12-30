<?php
declare(strict_types=1);

/**
 * Purpose: Save platform-wide KYC policy settings (require_cac_for_payments, kyc_retention_days) at POST /admin/kyc/settings.
 * Inputs: $_POST (require_cac_for_payments, kyc_retention_days, csrf_token).
 * Outputs: Updates platform_settings rows and logs audit entry.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $reqCac = !empty($_POST['require_cac_for_payments']) ? '1' : '0';
    $retDays = max(7, min(365, (int) ($_POST['kyc_retention_days'] ?? 90)));
    $now = gmdate('c');

    $upsert = $pdo->prepare(
        db_upsert_sql(
            $pdo,
            'platform_settings',
            ['setting_key', 'setting_value', 'updated_by', 'updated_at'],
            [':k', ':v', ':by', ':now'],
            ['setting_key'],
            ['setting_value', 'updated_by', 'updated_at']
        )
    );
    $upsert->execute([':k' => 'require_cac_for_payments', ':v' => $reqCac, ':by' => (int) $admin['id'], ':now' => $now]);
    $upsert->execute([':k' => 'kyc_retention_days', ':v' => (string) $retDays, ':by' => (int) $admin['id'], ':now' => $now]);

    write_audit_log($pdo, 'kyc.settings_updated', (int) $admin['id'], null, 'platform_settings', null, [
        'require_cac_for_payments' => $reqCac === '1',
        'kyc_retention_days' => $retDays,
    ]);

    set_flash_message('success', 'KYC policy settings updated.');
    redirect_to('/admin/kyc');
};
