<?php
declare(strict_types=1);

/**
 * Purpose: Send an itemized buyer order receipt email with the private tokenized order status link.
 * Inputs: $settings (array), $order (array), $items (array), $business (array).
 * Outputs: Array ['sent' => bool, 'error' => string|null].
 * Security notes: Escapes all HTML values with escape_html(); uses random status_token URL (never guessable integer ID).
 * Uses: send_mail, escape_html, format_naira.
 */

/**
 * Send a receipt email to the buyer after verified Paystack payment.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param array<string, mixed> $order Paid order row from orders table.
 * @param array<int, array<string, mixed>> $items Line items from order_items table.
 * @param array<string, mixed> $business Merchant business row (name, slug).
 * @return array{sent: bool, error: string|null}
 */
function send_order_receipt_email(array $settings, array $order, array $items, array $business): array
{
    $buyerEmail = trim((string) ($order['buyer_email'] ?? ''));
    $buyerName = trim((string) ($order['buyer_name'] ?? 'Customer'));
    $storeName = (string) ($business['name'] ?? 'Store');
    $slug = (string) ($business['slug'] ?? '');
    $orderNumber = (string) ($order['order_number'] ?? '');
    $token = (string) ($order['status_token'] ?? '');
    $totalText = format_naira((int) ($order['total_kobo'] ?? 0));
    $statusUrl = rtrim((string) ($settings['app_url'] ?? ''), '/') . '/' . rawurlencode($slug) . '/order/' . rawurlencode($token);

    $rowsHtml = '';
    $rowsText = '';
    foreach ($items as $item) {
        $name = (string) ($item['product_name'] ?? 'Item');
        $variant = trim((string) ($item['variant_text'] ?? ''));
        $label = $variant !== '' ? $name . ' (' . $variant . ')' : $name;
        $qty = (int) ($item['quantity'] ?? 1);
        $line = format_naira((int) ($item['line_total_kobo'] ?? 0));
        $rowsHtml .= '<tr><td style="padding:6px 0;border-bottom:1px solid #eee;">'
            . escape_html($qty . ' x ' . $label)
            . '</td><td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right;">'
            . escape_html($line) . '</td></tr>';
        $rowsText .= "- {$qty} x {$label}: {$line}\n";
    }

    $method = (string) ($order['delivery_method'] ?? 'delivery');
    $feeKobo = (int) ($order['delivery_fee_kobo'] ?? 0);
    $area = trim((string) ($order['delivery_area'] ?? ''));
    $fulfilLabel = $method === 'pickup'
        ? 'Pickup (Free)'
        : ('Delivery' . ($area !== '' ? ' — ' . $area : '') . ' (' . format_naira($feeKobo) . ')');

    $sfContent = get_storefront_content($business);
    $intro = trim((string) ($sfContent['email_receipt_intro'] ?? "Payment confirmed for your order from {$storeName}."));
    $lines = [
        "Hello {$buyerName},",
        $intro !== '' ? $intro : "Payment confirmed for your order from {$storeName}.",
        "Order number: {$orderNumber}",
        "Fulfilment: {$fulfilLabel}",
        trim($rowsText),
        "Total paid: {$totalText}",
        $method === 'pickup'
            ? 'We will contact you once your order is ready for pickup.'
            : 'Delivery to: ' . trim((string) ($order['delivery_address'] ?? '') . ', ' . (string) ($order['delivery_city'] ?? '') . ', ' . (string) ($order['delivery_state'] ?? ''), ', '),
        'Keep this private link to check your order status anytime.',
    ];

    $res = send_email(
        $settings,
        $buyerEmail,
        $buyerName,
        'Order receipt ' . $orderNumber . ' — ' . $storeName,
        $lines,
        'Track your order',
        $statusUrl
    );
    return ['sent' => !empty($res['sent']) || !empty($res['logged']), 'error' => $res['error'] ?? null];
}
