<?php
declare(strict_types=1);

/**
 * Purpose: Idempotently finalize a store order after verified Paystack payment (atomic stock decrement + receipt email).
 * Inputs: $pdo (PDO), $settings (array), $reference (string), $eventType (string), $paidAmountKobo (int|null).
 * Outputs: Array ['ok' => bool, 'duplicate' => bool, 'order_id' => int|null, 'status_token' => string|null, 'reason' => string].
 * Security notes: Transaction-safe paystack_events replay guard; checks integer kobo amount mismatch; reduces stock strictly once after payment.
 * Uses: paystack_events, orders, order_items, products, businesses tables, write_audit_log, send_order_receipt_email.
 */

/**
 * Mark an order paid strictly once per Paystack reference and decrement tracked product stock.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param array<string, mixed> $settings Application settings array.
 * @param string $reference Unique Paystack transaction reference.
 * @param string $eventType Source label ('charge.success' or 'callback.verify').
 * @param int|null $paidAmountKobo Verified integer kobo amount from Paystack.
 * @return array{ok: bool, duplicate: bool, order_id: int|null, status_token: string|null, reason: string}
 */
function complete_order_payment(
    PDO $pdo,
    array $settings,
    string $reference,
    string $eventType,
    ?int $paidAmountKobo = null
): array {
    $ref = trim($reference);
    if ($ref === '') {
        return ['ok' => false, 'duplicate' => false, 'order_id' => null, 'status_token' => null, 'reason' => 'Missing reference.'];
    }

    $receiptPayload = null;
    $pdo->beginTransaction();

    try {
        $dupStmt = $pdo->prepare('SELECT reference FROM paystack_events WHERE reference = :ref LIMIT 1');
        $dupStmt->execute([':ref' => $ref]);
        if ($dupStmt->fetchColumn() !== false) {
            $tokStmt = $pdo->prepare('SELECT id, status_token FROM orders WHERE paystack_reference = :ref LIMIT 1');
            $tokStmt->execute([':ref' => $ref]);
            $existing = $tokStmt->fetch();
            $pdo->rollBack();
            return [
                'ok' => true,
                'duplicate' => true,
                'order_id' => is_array($existing) ? (int) $existing['id'] : null,
                'status_token' => is_array($existing) ? (string) $existing['status_token'] : null,
                'reason' => 'Already processed.',
            ];
        }

        $ordStmt = $pdo->prepare('SELECT * FROM orders WHERE paystack_reference = :ref LIMIT 1');
        $ordStmt->execute([':ref' => $ref]);
        $order = $ordStmt->fetch();
        $now = gmdate('c');

        if (!is_array($order)) {
            $pdo->prepare(
                'INSERT INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'unknown_order_reference', ':now' => $now]);
            $pdo->commit();
            return ['ok' => false, 'duplicate' => false, 'order_id' => null, 'status_token' => null, 'reason' => 'Order not found.'];
        }

        $orderId = (int) $order['id'];
        $businessId = (int) $order['business_id'];
        $expectedKobo = (int) $order['total_kobo'];
        $statusToken = (string) $order['status_token'];

        if ($paidAmountKobo !== null && $paidAmountKobo !== $expectedKobo) {
            $pdo->prepare(
                'INSERT INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'order_amount_mismatch', ':now' => $now]);
            write_audit_log($pdo, 'order.amount_mismatch', null, $businessId, 'order', $orderId, [
                'reference' => $ref,
                'expected_kobo' => $expectedKobo,
                'paid_kobo' => $paidAmountKobo,
            ]);
            $pdo->commit();
            return ['ok' => false, 'duplicate' => false, 'order_id' => $orderId, 'status_token' => $statusToken, 'reason' => 'Amount mismatch.'];
        }

        if (in_array((string) $order['status'], ['paid', 'shipped', 'delivered', 'refunded'], true)) {
            $pdo->prepare(
                db_insert_ignore_keyword($pdo) . ' INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'order_already_paid', ':now' => $now]);
            $pdo->commit();
            return ['ok' => true, 'duplicate' => true, 'order_id' => $orderId, 'status_token' => $statusToken, 'reason' => 'Already paid.'];
        }

        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid AND business_id = :bid');
        $itemsStmt->execute([':oid' => $orderId, ':bid' => $businessId]);
        $items = $itemsStmt->fetchAll() ?: [];

        // Reduce tracked variant or product stock strictly once after verified payment.
        if ((int) ($order['stock_reduced'] ?? 0) === 0) {
            $maxFn = db_is_mysql($pdo) ? 'GREATEST' : 'MAX';
            $decProdStmt = $pdo->prepare(
                "UPDATE products
                 SET stock_qty = CASE WHEN stock_qty IS NOT NULL THEN {$maxFn}(0, stock_qty - :qty) ELSE NULL END,
                     is_available = CASE WHEN stock_qty IS NOT NULL AND (stock_qty - :qty2) <= 0 THEN 0 ELSE is_available END,
                     updated_at = :now
                 WHERE id = :pid AND business_id = :bid"
            );
            $decVarStmt = $pdo->prepare(
                "UPDATE product_variants
                 SET stock_qty = CASE WHEN stock_qty IS NOT NULL THEN {$maxFn}(0, stock_qty - :qty) ELSE NULL END,
                     updated_at = :now
                 WHERE id = :vid AND business_id = :bid"
            );
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                if (!empty($item['variant_id'])) {
                    $decVarStmt->execute([
                        ':qty' => $qty,
                        ':now' => $now,
                        ':vid' => (int) $item['variant_id'],
                        ':bid' => $businessId,
                    ]);
                } elseif (!empty($item['product_id'])) {
                    $decProdStmt->execute([
                        ':qty' => $qty,
                        ':qty2' => $qty,
                        ':now' => $now,
                        ':pid' => (int) $item['product_id'],
                        ':bid' => $businessId,
                    ]);
                }
            }
        }

        $pdo->prepare(
            "UPDATE orders
             SET status = 'paid', paid_at = :paid_at, stock_reduced = 1, updated_at = :updated_at
             WHERE id = :id AND business_id = :bid"
        )->execute([':paid_at' => $now, ':updated_at' => $now, ':id' => $orderId, ':bid' => $businessId]);

        $pdo->prepare(
            'INSERT INTO paystack_events (reference, event_type, status, processed_at)
             VALUES (:ref, :event, :status, :now)'
        )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'order_processed', ':now' => $now]);

        track_daily_stat($pdo, $businessId, 'paid_orders');

        write_audit_log($pdo, 'order.paid', null, $businessId, 'order', $orderId, [
            'order_number' => (string) $order['order_number'],
            'reference' => $ref,
            'event' => $eventType,
            'total_kobo' => $expectedKobo,
            'platform_fee_kobo' => (int) $order['platform_fee_kobo'],
            'merchant_share_kobo' => (int) $order['merchant_share_kobo'],
        ]);

        $bizStmt = $pdo->prepare(
            'SELECT b.name, b.slug, b.contact_email, u.email AS owner_email, u.name AS owner_name
             FROM businesses b
             INNER JOIN users u ON u.id = b.user_id
             WHERE b.id = :bid LIMIT 1'
        );
        $bizStmt->execute([':bid' => $businessId]);
        $biz = $bizStmt->fetch();
        $receiptPayload = ['order' => $order, 'items' => $items, 'business' => is_array($biz) ? $biz : []];

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'duplicate' => false, 'order_id' => null, 'status_token' => null, 'reason' => 'Processing failed.'];
    }

    // Send buyer receipt and merchant notification emails outside transaction so SMTP never rolls back payment.
    if ($receiptPayload !== null && !empty($receiptPayload['business'])) {
        $bizRow = $receiptPayload['business'];
        send_order_receipt_email($settings, $receiptPayload['order'], $receiptPayload['items'], $bizRow);
        send_merchant_order_email(
            $settings,
            $receiptPayload['order'],
            $bizRow,
            (string) ($bizRow['owner_email'] ?? ''),
            (string) ($bizRow['owner_name'] ?? 'Merchant')
        );
    }

    return [
        'ok' => true,
        'duplicate' => false,
        'order_id' => (int) $receiptPayload['order']['id'],
        'status_token' => (string) $receiptPayload['order']['status_token'],
        'reason' => 'Order paid.',
    ];
}
