<?php
declare(strict_types=1);

/**
 * Purpose: Notify a Store merchant by email when a buyer completes a verified Paystack order.
 * Inputs: $settings (array), $order (array), $business (array), $ownerEmail (string), $ownerName (string).
 * Outputs: Array ['sent' => bool, 'error' => string|null].
 * Security notes: Escapes all HTML values with escape_html(); never exposes secrets or subaccount credentials.
 * Uses: send_mail, escape_html, format_naira.
 */

/**
 * Send a new paid-order notification email to the merchant.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param array<string, mixed> $order Paid order row from orders table.
 * @param array<string, mixed> $business Merchant business row (name, contact_email).
 * @param string $ownerEmail Merchant account email fallback.
 * @param string $ownerName Merchant display name.
 * @return array{sent: bool, error: string|null}
 */
function send_merchant_order_email(
    array $settings,
    array $order,
    array $business,
    string $ownerEmail,
    string $ownerName = 'Merchant'
): array {
    $toEmail = trim((string) ($business['contact_email'] ?: $ownerEmail));
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'error' => 'Merchant email unavailable.'];
    }

    $orderNumber = (string) ($order['order_number'] ?? '');
    $storeName = (string) ($business['name'] ?? 'Store');
    $totalText = format_naira((int) ($order['total_kobo'] ?? 0));
    $feeText = format_naira((int) ($order['platform_fee_kobo'] ?? 0));
    $netText = format_naira((int) ($order['merchant_share_kobo'] ?? 0));
    $dashboardUrl = rtrim((string) ($settings['app_url'] ?? ''), '/') . '/dashboard/orders';

    $lines = [
        "Hello {$ownerName},",
        "You received a verified Paystack order on {$storeName}.",
        'Buyer: ' . (string) ($order['buyer_name'] ?? '') . ' (' . (string) ($order['buyer_phone'] ?? '') . ')',
        "Order total: {$totalText}",
        "Platform fee: {$feeText}",
        "Your net share: {$netText}",
    ];

    $res = send_email(
        $settings,
        $toEmail,
        $ownerName,
        'New paid order ' . $orderNumber . ' — ' . $storeName,
        $lines,
        'View order in dashboard',
        $dashboardUrl
    );
    return ['sent' => !empty($res['sent']) || !empty($res['logged']), 'error' => $res['error'] ?? null];
}
