<?php
declare(strict_types=1);

/**
 * Purpose: Receive Paystack webhook events at POST /webhooks/paystack with HMAC SHA512 verification.
 * Inputs: Raw HTTP request body and x-paystack-signature header.
 * Outputs: JSON HTTP response (401 on bad/missing signature, 200 on processed or duplicate event).
 * Security notes: Verifies HMAC SHA512 via hash_equals(); ignores duplicate references; never logs secret key or signature.
 * Uses: activate_subscription, json_response, write_log.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    $signature = trim((string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''));
    $rawBody = (string) file_get_contents('php://input');

    if ($secretKey === '' || $signature === '' || $rawBody === '') {
        write_log((string) $settings['paths']['logs'], 'warning', 'Rejected Paystack webhook: missing secret/signature/body', [
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'has_secret' => $secretKey !== '',
        ]);
        json_response(['ok' => false, 'error' => 'Invalid signature.'], 401);
        return;
    }

$expected = hash_hmac('sha512', $rawBody, $secretKey);
    if (!hash_equals($expected, $signature)) {
        write_log((string) $settings['paths']['logs'], 'warning', 'Rejected Paystack webhook with invalid signature', [
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'content_type' => (string) ($_SERVER['CONTENT_TYPE'] ?? ''),
        ]);
        json_response(['ok' => false, 'error' => 'Invalid signature.'], 401);
        return;
    }

    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        json_response(['ok' => false, 'error' => 'Malformed JSON payload.'], 400);
        return;
    }

    $event = (string) ($payload['event'] ?? '');
    $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

    if ($event === 'charge.success') {
        $reference = trim((string) ($data['reference'] ?? ''));
        $paidKobo = isset($data['amount']) ? (int) $data['amount'] : null;
        $subCode = isset($data['subscription_code']) ? (string) $data['subscription_code'] : null;

        // Route buyer store order payments (mpo_ prefix or matching orders row) through atomic order completion.
        $isOrderRef = str_starts_with($reference, 'mpo_');
        if (!$isOrderRef && $reference !== '') {
            $ordCheck = $pdo->prepare('SELECT 1 FROM orders WHERE paystack_reference = :ref LIMIT 1');
            $ordCheck->execute([':ref' => $reference]);
            $isOrderRef = $ordCheck->fetchColumn() !== false;
        }

        if ($isOrderRef) {
            $result = complete_order_payment($pdo, $settings, $reference, $event, $paidKobo);
            if ($result['duplicate']) {
                write_log((string) $settings['paths']['logs'], 'info', 'Paystack webhook duplicate order (ignored)', ['event' => $event, 'reference' => $reference]);
                json_response(['ok' => true, 'status' => 'duplicate_ignored'], 200);
                return;
            }
            if (!$result['ok']) {
                write_log((string) $settings['paths']['logs'], 'warning', 'Paystack webhook did not complete order', [
                    'event' => $event,
                    'reference' => $reference,
                    'reason' => $result['reason'],
                ]);
                json_response(['ok' => true, 'status' => 'ignored'], 200);
                return;
            }
            write_log((string) $settings['paths']['logs'], 'info', 'Paystack webhook completed order', ['event' => $event, 'reference' => $reference, 'amount_kobo' => $paidKobo]);
            json_response(['ok' => true, 'status' => 'order_paid'], 200);
            return;
        }

        $result = activate_subscription($pdo, $reference, $event, $paidKobo, $subCode);
        if ($result['duplicate']) {
            write_log((string) $settings['paths']['logs'], 'info', 'Paystack webhook duplicate subscription (ignored)', ['event' => $event, 'reference' => $reference]);
            json_response(['ok' => true, 'status' => 'duplicate_ignored'], 200);
            return;
        }
        if (!$result['ok']) {
            write_log((string) $settings['paths']['logs'], 'warning', 'Paystack webhook did not activate subscription', [
                'event' => $event,
                'reference' => $reference,
                'reason' => $result['reason'],
            ]);
            json_response(['ok' => true, 'status' => 'ignored'], 200);
            return;
        }

        write_log((string) $settings['paths']['logs'], 'info', 'Paystack webhook activated subscription', ['event' => $event, 'reference' => $reference, 'amount_kobo' => $paidKobo]);
        json_response(['ok' => true, 'status' => 'activated'], 200);
        return;
    }

    write_log((string) $settings['paths']['logs'], 'info', 'Paystack webhook ignored event', ['event' => $event]);
};
