<?php
declare(strict_types=1);

/**
 * Purpose: Disable or re-enable online payments for one specific store at POST /admin/merchants/{id}/payments.
 * Inputs: $params['id'] (business ID), $_POST (disable, reason, csrf_token).
 * Outputs: Updates businesses.admin_payments_disabled (and turns off online_payments_enabled when disabling), logs audit.
 * Security notes: Guarded by require_admin() and verify_post_csrf().
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $businessId = (int) ($params['id'] ?? 0);
    $disable = ((string) ($_POST['disable'] ?? '1')) === '1';
    $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 240);

    $stmt = $pdo->prepare('SELECT id, name FROM businesses WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $businessId]);
    $biz = $stmt->fetch();

    if (!is_array($biz)) {
        set_flash_message('error', 'Merchant not found.');
        redirect_to('/admin/merchants');
    }

    if ($disable) {
        $pdo->prepare(
            'UPDATE businesses SET admin_payments_disabled = 1, online_payments_enabled = 0, updated_at = :now WHERE id = :id'
        )->execute([':now' => gmdate('c'), ':id' => $businessId]);
    } else {
        $pdo->prepare(
            'UPDATE businesses SET admin_payments_disabled = 0, updated_at = :now WHERE id = :id'
        )->execute([':now' => gmdate('c'), ':id' => $businessId]);
    }

    write_audit_log(
        $pdo,
        $disable ? 'store_payments.admin_disabled' : 'store_payments.admin_enabled',
        (int) $admin['id'],
        $businessId,
        'business',
        $businessId,
        ['reason' => $reason]
    );

    set_flash_message(
        'success',
        $disable
            ? 'Online payments disabled for ' . (string) $biz['name'] . '.'
            : 'Online payments re-allowed for ' . (string) $biz['name'] . '.'
    );
    redirect_to('/admin/merchants/' . $businessId);
};
