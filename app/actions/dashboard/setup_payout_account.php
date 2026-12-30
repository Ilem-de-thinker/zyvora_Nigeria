<?php
declare(strict_types=1);

/**
 * Purpose: Verify a Nigerian bank account with Paystack and create a settlement subaccount at POST /dashboard/payouts/account.
 * Inputs: $_POST (bank_code, account_number, csrf_token).
 * Outputs: Stores Paystack subaccount code, bank code/name, account name, and last 4 digits only; redirects to /dashboard/payouts.
 * Security notes: CSRF + require_merchant('store') + approved KYC gate; never logs or persists full account number or secret keys.
 * Uses: require_merchant, verify_post_csrf, is_store_payment_eligible, get_platform_fee_config, get_nigerian_banks, call_api, write_audit_log.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];

    $guard = require_payments_allowed($pdo, $businessId, false, false);
    if (!$guard['allowed']) {
        set_flash_message('error', $guard['reason']);
        redirect_to($guard['kyc_approved'] ? '/dashboard/payouts' : '/dashboard/verification');
    }

    $bankCode = trim((string) ($_POST['bank_code'] ?? ''));
    $accountNumber = preg_replace('/\D+/', '', (string) ($_POST['account_number'] ?? '')) ?? '';

    if (!preg_match('/^[0-9]{3,10}$/', $bankCode) || !preg_match('/^[0-9]{10}$/', $accountNumber)) {
        set_flash_message('error', 'Choose a valid Nigerian bank and enter a 10-digit NUBAN account number.');
        redirect_to('/dashboard/payouts');
    }

    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    if ($secretKey === '') {
        set_flash_message('warning', 'Paystack payouts are not configured yet. Ask the platform admin to set PAYSTACK_SECRET_KEY.');
        redirect_to('/dashboard/payouts');
    }

    // Step 1: Verify account holder name through Paystack bank resolution API.
    $resolveUrl = 'https://api.paystack.co/bank/resolve?account_number=' . rawurlencode($accountNumber)
        . '&bank_code=' . rawurlencode($bankCode);
    $resolve = call_api('GET', $resolveUrl, null, ['Authorization' => 'Bearer ' . $secretKey], 15.0);

    $resolvedData = $resolve['json']['data'] ?? null;
    $accountName = is_array($resolvedData) ? trim((string) ($resolvedData['account_name'] ?? '')) : '';
    if (!$resolve['ok'] || empty($resolve['json']['status']) || $accountName === '') {
        set_flash_message('error', 'We could not verify that bank account. Please double-check the bank and 10-digit account number.');
        redirect_to('/dashboard/payouts');
    }

    // Step 2: Create a Paystack subaccount carrying the platform percentage charge.
    $feeConfig = get_platform_fee_config($pdo);
    $percentageCharge = round($feeConfig['fee_bps'] / 100, 2);

    $subRes = call_api(
        'POST',
        'https://api.paystack.co/subaccount',
        [
            'business_name' => (string) $business['name'],
            'settlement_bank' => $bankCode,
            'account_number' => $accountNumber,
            'percentage_charge' => $percentageCharge,
            'primary_contact_email' => (string) ($business['contact_email'] ?: $user['email']),
            'primary_contact_name' => (string) $user['name'],
            'description' => 'Zyvora NG store payout account for ' . (string) $business['slug'],
        ],
        ['Authorization' => 'Bearer ' . $secretKey],
        15.0
    );

    $subCode = is_array($subRes['json']['data'] ?? null)
        ? trim((string) ($subRes['json']['data']['subaccount_code'] ?? ''))
        : '';

    if (!$subRes['ok'] || empty($subRes['json']['status']) || $subCode === '') {
        write_log((string) $settings['paths']['logs'], 'error', 'Paystack subaccount creation failed', [
            'business_id' => $businessId,
            'bank_code' => $bankCode,
            'status' => $subRes['status'],
        ]);
        set_flash_message('error', 'Could not create your payout subaccount right now. Please try again shortly.');
        redirect_to('/dashboard/payouts');
    }

    $bankName = $bankCode;
    foreach (get_nigerian_banks($secretKey) as $bank) {
        if ($bank['code'] === $bankCode) {
            $bankName = $bank['name'];
            break;
        }
    }

    $last4 = substr($accountNumber, -4);
    $now = gmdate('c');

    // Persist only the subaccount code and masked non-sensitive display details.
    $pdo->prepare(
        'UPDATE businesses
         SET paystack_subaccount_code = :code,
             payout_bank_code = :bcode,
             payout_bank_name = :bname,
             payout_account_last4 = :last4,
             payout_account_name = :aname,
             updated_at = :now
         WHERE id = :id'
    )->execute([
        ':code' => $subCode,
        ':bcode' => $bankCode,
        ':bname' => $bankName,
        ':last4' => $last4,
        ':aname' => mb_substr($accountName, 0, 120),
        ':now' => $now,
        ':id' => $businessId,
    ]);

    write_audit_log($pdo, 'payout.subaccount_saved', (int) $user['id'], $businessId, 'business', $businessId, [
        'bank_code' => $bankCode,
        'bank_name' => $bankName,
        'account_last4' => $last4,
        'subaccount_code' => $subCode,
    ]);

    set_flash_message('success', 'Payout account verified and saved (' . $accountName . ' · ••••' . $last4 . ').');
    redirect_to('/dashboard/payouts');
};
