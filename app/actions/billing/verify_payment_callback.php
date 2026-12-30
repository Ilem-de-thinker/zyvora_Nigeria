<?php
declare(strict_types=1);

/**
 * Purpose: Handle Paystack redirect callback at GET /billing/callback and verify payment before activating.
 * Inputs: $_GET['reference'] or $_GET['trxref'].
 * Outputs: Verifies transaction against Paystack API, activates subscription idempotently, redirects to /dashboard/billing.
 * Security notes: Never trusts redirect query parameters; verifies ownership, amount_kobo, and Paystack status server-side.
 * Uses: require_merchant, call_api, activate_subscription, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);

    $reference = trim((string) ($_GET['reference'] ?? $_GET['trxref'] ?? ''));
    if ($reference === '' || !preg_match('/^[a-zA-Z0-9_-]{6,80}$/', $reference)) {
        set_flash_message('error', 'Invalid payment reference.');
        redirect_to('/dashboard/billing');
    }

    // Ensure the reference belongs to this merchant before calling Paystack.
    $ownStmt = $pdo->prepare(
        'SELECT id, amount_kobo FROM subscriptions WHERE paystack_reference = :ref AND business_id = :bid LIMIT 1'
    );
    $ownStmt->execute([':ref' => $reference, ':bid' => (int) $business['id']]);
    $subRow = $ownStmt->fetch();
    if (!is_array($subRow)) {
        set_flash_message('error', 'We could not match that payment reference to your account.');
        redirect_to('/dashboard/billing');
    }

    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    if ($secretKey === '') {
        set_flash_message('warning', 'Paystack verification key is not configured.');
        redirect_to('/dashboard/billing');
    }

    $verify = call_api(
        'GET',
        'https://api.paystack.co/transaction/verify/' . rawurlencode($reference),
        null,
        ['Authorization' => 'Bearer ' . $secretKey],
        15.0
    );

    $data = $verify['json']['data'] ?? null;
    if (!$verify['ok'] || empty($verify['json']['status']) || !is_array($data) || (string) ($data['status'] ?? '') !== 'success') {
        set_flash_message('error', 'Payment could not be confirmed. If you were debited, it will update automatically shortly.');
        redirect_to('/dashboard/billing');
    }

    $paidKobo = (int) ($data['amount'] ?? 0);
    $result = activate_subscription($pdo, $reference, 'callback.verify', $paidKobo, null);
    if ($result['ok']) {
        set_flash_message('success', 'Subscription confirmed! Thank you for upgrading.');
    } else {
        set_flash_message('error', 'Payment verification did not match your plan amount. Please contact support.');
    }

    redirect_to('/dashboard/billing');
};
