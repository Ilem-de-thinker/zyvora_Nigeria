<?php
declare(strict_types=1);

/**
 * Purpose: Send a plain readable email to a buyer when their order status changes.
 * Inputs: $settings (array), $order (array), $business (array), $newStatus (string).
 * Outputs: Delivery/log result array from send_email().
 * Security notes: Uses tokenized status link instead of guessable order ID; escapes content via send_email().
 * Uses: send_email, format_naira.
 */

/**
 * Notify a buyer about an order fulfillment status update.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param array<string, mixed> $order Orders row.
 * @param array<string, mixed> $business Businesses row.
 * @param string $newStatus Updated order status.
 * @return array{sent: bool, logged: bool, error: string|null}
 */
function send_order_status_email(array $settings, array $order, array $business, string $newStatus): array
{
    $buyerEmail = trim((string) ($order['buyer_email'] ?? ''));
    $buyerName = trim((string) ($order['buyer_name'] ?? 'Customer'));
    $storeName = trim((string) ($business['name'] ?? 'Store'));
    $slug = trim((string) ($business['slug'] ?? ''));
    $orderNum = trim((string) ($order['order_number'] ?? ''));
    $statusToken = trim((string) ($order['status_token'] ?? ''));
    $appUrl = rtrim((string) ($settings['app_url'] ?? ''), '/');
    $statusUrl = $appUrl . '/' . rawurlencode($slug) . '/order/' . rawurlencode($statusToken);

    $sfContent = get_storefront_content($business);
    $intro = trim((string) ($sfContent['email_status_intro'] ?? ''));
    $label = ucfirst(strtolower($newStatus));
    $lines = [
        "Hello {$buyerName},",
        $intro !== '' ? $intro : "Your order {$orderNum} from {$storeName} has been updated to: {$label}.",
        "Order {$orderNum} status: {$label}",
        'Order total: ' . format_naira((int) ($order['total_kobo'] ?? 0)),
    ];

    if ($newStatus === 'shipped') {
        $lines[] = 'Your order is on the way. You can check updates anytime using the link below.';
    } elseif ($newStatus === 'delivered') {
        $lines[] = 'Thank you for shopping with ' . $storeName . '.';
    } elseif ($newStatus === 'refunded') {
        $lines[] = 'A refund note has been recorded on your order. Reply to the store on WhatsApp if you have any questions.';
    }

    return send_email(
        $settings,
        $buyerEmail,
        $buyerName,
        "Order {$orderNum} is now {$label} — {$storeName}",
        $lines,
        'View order status',
        $statusUrl
    );
}
