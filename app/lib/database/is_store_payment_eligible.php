<?php
declare(strict_types=1);

/**
 * Purpose: Provide the store payment eligibility check by delegating strictly to require_payments_allowed().
 * Inputs: $pdo (PDO), $businessId (int).
 * Outputs: Associative array with 'eligible', 'kyc_approved', 'has_subaccount', 'online_enabled',
 *          'admin_disabled', 'is_active', 'sub_accessible', 'kyc_status', 'reason'.
 * Security notes: Always checks live DB state via require_payments_allowed().
 */

/**
 * Check every eligibility rule required before a store may show Pay now or start checkout.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store business ID.
 * @return array{
 *     eligible: bool,
 *     kyc_approved: bool,
 *     kyc_status: string,
 *     has_subaccount: bool,
 *     online_enabled: bool,
 *     admin_disabled: bool,
 *     is_active: bool,
 *     sub_accessible: bool,
 *     reason: string
 * }
 */
function is_store_payment_eligible(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare('SELECT type FROM businesses WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $businessId]);
    $type = (string) ($stmt->fetchColumn() ?: '');

    if ($type !== 'store') {
        return [
            'eligible' => false,
            'kyc_approved' => false,
            'kyc_status' => 'not_started',
            'has_subaccount' => false,
            'online_enabled' => false,
            'admin_disabled' => false,
            'is_active' => false,
            'sub_accessible' => false,
            'reason' => 'Online payments are only available for Store accounts.',
        ];
    }

    $guard = require_payments_allowed($pdo, $businessId, true, true);
    $subStatus = check_subscription_status($pdo, $businessId, 'store');

    return [
        'eligible' => $guard['allowed'] && (bool) $subStatus['is_accessible'],
        'kyc_approved' => $guard['kyc_approved'],
        'kyc_status' => $guard['kyc_status'],
        'has_subaccount' => $guard['has_subaccount'],
        'online_enabled' => $guard['online_enabled'],
        'admin_disabled' => $guard['admin_disabled'],
        'is_active' => $guard['account_active'],
        'sub_accessible' => (bool) $subStatus['is_accessible'],
        'reason' => $guard['reason'],
    ];
}
