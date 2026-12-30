<?php
declare(strict_types=1);

/**
 * Purpose: Single central payment guard enforcing approved KYC, active account, payout setup,
 *          and admin kill-switch before ANY online payment action proceeds.
 * Inputs: $pdo (PDO), $businessId (int), $requireOnlineToggle (bool), $requireSubaccount (bool).
 * Outputs: Structured array ['allowed' => bool, 'reason' => string, 'kyc_status' => string, ...].
 * Security notes: Always queries live SQLite state; never trusts client flags or cached session values.
 */

/**
 * Check whether a business is allowed to perform a payment-related operation.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Target business ID.
 * @param bool $requireSubaccount Require a connected Paystack subaccount (true for checkout, false for payout setup).
 * @param bool $requireOnlineToggle Require online_payments_enabled=1 (true for checkout, false for toggle/setup).
 * @return array{
 *     allowed: bool,
 *     reason: string,
 *     kyc_status: string,
 *     kyc_approved: bool,
 *     account_active: bool,
 *     admin_disabled: bool,
 *     has_subaccount: bool,
 *     online_enabled: bool
 * }
 */
function require_payments_allowed(
    PDO $pdo,
    int $businessId,
    bool $requireSubaccount = true,
    bool $requireOnlineToggle = true
): array {
    $stmt = $pdo->prepare(
        'SELECT id, status, account_status, kyc_status, online_payments_enabled, admin_payments_disabled, paystack_subaccount_code
         FROM businesses
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $businessId]);
    $biz = $stmt->fetch();

    if (!is_array($biz)) {
        return [
            'allowed' => false,
            'reason' => 'Business account not found.',
            'kyc_status' => 'not_started',
            'kyc_approved' => false,
            'account_active' => false,
            'admin_disabled' => false,
            'has_subaccount' => false,
            'online_enabled' => false,
        ];
    }

    $accountStatus = (string) ($biz['account_status'] ?? 'active');
    $legacyStatus = (string) ($biz['status'] ?? 'active');
    $accountActive = $accountStatus === 'active' && $legacyStatus !== 'suspended';
    $adminDisabled = (int) ($biz['admin_payments_disabled'] ?? 0) === 1;
    $onlineEnabled = (int) ($biz['online_payments_enabled'] ?? 0) === 1;
    $hasSubaccount = trim((string) ($biz['paystack_subaccount_code'] ?? '')) !== '';

    // Check both businesses.kyc_status and latest kyc_submissions row (strict: both must be approved).
    $bizKyc = strtolower(trim((string) ($biz['kyc_status'] ?? 'not_started')));
    $kycStmt = $pdo->prepare('SELECT status FROM kyc_submissions WHERE business_id = :bid ORDER BY id DESC LIMIT 1');
    $kycStmt->execute([':bid' => $businessId]);
    $latestSubStatus = strtolower(trim((string) ($kycStmt->fetchColumn() ?: '')));
    $effectiveKyc = $latestSubStatus !== '' ? $latestSubStatus : $bizKyc;
    $kycApproved = ($bizKyc === 'approved' && $latestSubStatus === 'approved');

    $reason = '';
    $allowed = true;

    if (!$accountActive) {
        $allowed = false;
        $reason = 'This account is currently suspended by platform administration.';
    } elseif ($adminDisabled) {
        $allowed = false;
        $reason = 'Online payments have been disabled for this account by platform administration.';
    } elseif (!$kycApproved) {
        $allowed = false;
        $reason = 'Complete and get approved for identity verification (KYC) to accept online payments.';
    } elseif ($requireSubaccount && !$hasSubaccount) {
        $allowed = false;
        $reason = 'Connect and verify your payout bank account to accept online payments.';
    } elseif ($requireOnlineToggle && !$onlineEnabled) {
        $allowed = false;
        $reason = 'Online payments are currently turned off. WhatsApp ordering remains available.';
    }

    return [
        'allowed' => $allowed,
        'reason' => $reason,
        'kyc_status' => $effectiveKyc !== '' ? $effectiveKyc : 'not_started',
        'kyc_approved' => $kycApproved,
        'account_active' => $accountActive,
        'admin_disabled' => $adminDisabled,
        'has_subaccount' => $hasSubaccount,
        'online_enabled' => $onlineEnabled,
    ];
}
