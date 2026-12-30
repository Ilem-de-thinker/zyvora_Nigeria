<?php
declare(strict_types=1);

/**
 * Purpose: Verify Paystack redirect callback for a store order at GET /{slug}/checkout/callback.
 * Inputs: $params['slug'], $_GET['reference'] or $_GET['trxref'].
 * Outputs: Verifies with Paystack API, calls complete_order_payment() idempotently, redirects to tokenized status page.
 * Security notes: Never trusts redirect query parameters; checks business_id ownership, Paystack API status, and integer kobo amount.
 * Uses: get_storefront_business, call_api, complete_order_payment, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));
    $found = get_storefront_business($pdo, $slug);

    if ($found === null) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Store not found']);
        return;
    }

    $businessId = (int) $found['business']['id'];
    $reference = trim((string) ($_GET['reference'] ?? $_GET['trxref'] ?? ''));

    if ($reference === '' || !preg_match('/^[a-zA-Z0-9_-]{6,80}$/', $reference)) {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Invalid payment reference.'));
    }

    $ownStmt = $pdo->prepare(
        'SELECT id, status_token, status FROM orders WHERE paystack_reference = :ref AND business_id = :bid LIMIT 1'
    );
    $ownStmt->execute([':ref' => $reference, ':bid' => $businessId]);
    $order = $ownStmt->fetch();

    if (!is_array($order)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Order not found',
        ]);
        return;
    }

    $statusToken = (string) $order['status_token'];
    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    if ($secretKey === '') {
        redirect_to('/' . rawurlencode($slug) . '/order/' . $statusToken . '?payment=pending');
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
        redirect_to('/' . rawurlencode($slug) . '/order/' . $statusToken . '?payment=failed');
    }

    $paidKobo = (int) ($data['amount'] ?? 0);
    $result = complete_order_payment($pdo, $settings, $reference, 'callback.verify', $paidKobo);

    if ($result['ok']) {
        redirect_to('/' . rawurlencode($slug) . '/order/' . $statusToken . '?payment=success');
    }

    redirect_to('/' . rawurlencode($slug) . '/order/' . $statusToken . '?payment=failed');
};
