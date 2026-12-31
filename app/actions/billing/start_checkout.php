<?php
declare(strict_types=1);

/**
 * Purpose: Create a Paystack checkout transaction at POST /billing/checkout and redirect to Paystack.
 * Inputs: $_POST (plan_code, billing_cycle, csrf_token).
 * Outputs: Inserts pending subscription row with DB-derived amount_kobo and redirects to Paystack authorization_url.
 * Security notes: CSRF check; amount_kobo comes strictly from plans SQLite table (never from browser); secret key never logged.
 * Uses: require_merchant, verify_post_csrf, call_api, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $planCode = strtolower(trim((string) ($_POST['plan_code'] ?? '')));
    $cycle = (string) ($_POST['billing_cycle'] ?? 'monthly');
    if (!in_array($cycle, ['monthly', 'yearly'], true)) {
        $cycle = 'monthly';
    }

    $stmt = $pdo->prepare(
        'SELECT id, code, name, monthly_kobo, yearly_kobo, is_active
         FROM plans WHERE code = :code AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([':code' => $planCode]);
    $plan = $stmt->fetch();

    if (!is_array($plan)) {
        set_flash_message('error', 'Selected plan is not available.');
        redirect_to('/dashboard/billing');
    }

    // Amount is strictly taken from the plans table in integer kobo, never from request input.
    $amountKobo = $cycle === 'yearly' ? (int) $plan['yearly_kobo'] : (int) $plan['monthly_kobo'];
    if ($amountKobo <= 0) {
        set_flash_message('error', 'This plan does not require checkout.');
        redirect_to('/dashboard/billing');
    }

    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    if ($secretKey === '') {
        set_flash_message('warning', 'Paystack checkout is not configured yet. Add PAYSTACK_SECRET_KEY in your environment.');
        redirect_to('/dashboard/billing');
    }

    $reference = 'mp_' . bin2hex(random_bytes(10));
    $now = gmdate('c');
    $insert = $pdo->prepare(
        "INSERT INTO subscriptions (business_id, plan_id, billing_cycle, amount_kobo, status, paystack_reference, created_at, updated_at)
         VALUES (:bid, :pid, :cycle, :amount, 'pending', :ref, :created_at, :updated_at)"
    );
    $insert->execute([
        ':bid' => (int) $business['id'],
        ':pid' => (int) $plan['id'],
        ':cycle' => $cycle,
        ':amount' => $amountKobo,
        ':ref' => $reference,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $subId = (int) $pdo->lastInsertId();

    $callbackUrl = rtrim((string) $settings['app_url'], '/') . '/billing/callback';
    $response = call_api(
        'POST',
        'https://api.paystack.co/transaction/initialize',
        [
            'email' => (string) $user['email'],
            'amount' => $amountKobo,
            'currency' => 'NGN',
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => [
                'business_id' => (int) $business['id'],
                'plan_code' => (string) $plan['code'],
                'billing_cycle' => $cycle,
            ],
        ],
        ['Authorization' => 'Bearer ' . $secretKey],
        15.0
    );

    $authUrl = (string) ($response['json']['data']['authorization_url'] ?? '');
    if (!$response['ok'] || !empty($response['error']) || empty($response['json']['status']) || !str_starts_with($authUrl, 'https://')) {
        $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', updated_at = :now WHERE id = :id")
            ->execute([':now' => gmdate('c'), ':id' => $subId]);
        write_log((string) $settings['paths']['logs'], 'error', 'Paystack initialize failed', ['reference' => $reference, 'status' => $response['status']]);
        set_flash_message('error', 'Could not start Paystack checkout. Please try again in a moment.');
        redirect_to('/dashboard/billing');
    }

    write_audit_log($pdo, 'subscription.checkout_started', (int) $user['id'], (int) $business['id'], 'subscription', $subId, [
        'reference' => $reference,
        'plan_code' => (string) $plan['code'],
        'billing_cycle' => $cycle,
        'amount_kobo' => $amountKobo,
    ]);

    header('Location: ' . $authUrl, true, 302);
    exit;
};
