<?php
declare(strict_types=1);

/**
 * Purpose: Toggle online Paystack checkout on or off for a verified Store at POST /dashboard/payouts/toggle.
 * Inputs: $_POST (enabled, csrf_token).
 * Outputs: Updates businesses.online_payments_enabled after enforcing KYC/admin/subaccount gates.
 * Security notes: CSRF + require_merchant('store'); rejects enabling if KYC unapproved, suspended, admin-disabled, or missing subaccount.
 * Uses: require_merchant, verify_post_csrf, is_store_payment_eligible, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];

    $enable = ((string) ($_POST['enabled'] ?? '0')) === '1';

    if ($enable) {
        $guard = require_payments_allowed($pdo, $businessId, true, false);
        if (!$guard['allowed']) {
            set_flash_message('error', $guard['reason']);
            redirect_to($guard['kyc_approved'] ? '/dashboard/payouts' : '/dashboard/verification');
        }
    }

    $pdo->prepare('UPDATE businesses SET online_payments_enabled = :en, updated_at = :now WHERE id = :id')
        ->execute([':en' => $enable ? 1 : 0, ':now' => gmdate('c'), ':id' => $businessId]);

    write_audit_log($pdo, $enable ? 'store_payments.enabled' : 'store_payments.disabled', (int) $user['id'], $businessId, 'business', $businessId, []);

    set_flash_message('success', $enable ? 'Online payments are now enabled on your store.' : 'Online payments turned off. WhatsApp ordering remains active.');
    redirect_to('/dashboard/payouts');
};
