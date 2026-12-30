<?php
declare(strict_types=1);

/**
 * Purpose: Validate a store discount code server-side for basket/checkout preview at POST /{slug}/discount/check.
 * Inputs: $_POST/JSON (csrf_token, code, subtotal_kobo).
 * Outputs: JSON {ok, code, discount_kobo, discount_text, label} or error.
 * Security notes: Checkout still recalculates discount strictly from SQLite; never trusts browser discount amounts.
 * Uses: get_storefront_business, verify_csrf_token, check_rate_limit, format_naira, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    if ($found === null) {
        json_response(['ok' => false, 'error' => 'Store not found.'], 404);
        return;
    }
    $raw = file_get_contents('php://input');
    $input = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: $_POST) : $_POST;
    if (!verify_csrf_token((string) ($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Session expired.'], 403);
        return;
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'discount_check', $slug . ':' . $ip, 20, 600)) {
        json_response(['ok' => false, 'error' => 'Too many code attempts.'], 429);
        return;
    }

    $bid = (int) $found['business']['id'];
    $code = strtoupper(trim((string) ($input['code'] ?? '')));
    $subtotal = max(0, (int) ($input['subtotal_kobo'] ?? 0));
    if ($code === '') {
        json_response(['ok' => false, 'error' => 'Enter a discount code.'], 422);
        return;
    }

    $stmt = $pdo->prepare('SELECT * FROM discount_codes WHERE business_id = :bid AND UPPER(code) = :c AND is_active = 1 LIMIT 1');
    $stmt->execute([':bid' => $bid, ':c' => $code]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        json_response(['ok' => false, 'error' => 'Code not found or inactive.'], 404);
        return;
    }
    if (!empty($row['ends_at']) && strtotime((string) $row['ends_at']) < time()) {
        json_response(['ok' => false, 'error' => 'This code has expired.'], 422);
        return;
    }
    if ($row['max_uses'] !== null && (int) $row['uses_count'] >= (int) $row['max_uses']) {
        json_response(['ok' => false, 'error' => 'This code has reached its usage limit.'], 422);
        return;
    }
    if ($subtotal < (int) $row['min_order_kobo']) {
        json_response(['ok' => false, 'error' => 'Minimum order of ' . format_naira((int) $row['min_order_kobo']) . ' required.'], 422);
        return;
    }

    $discountKobo = $row['discount_type'] === 'fixed'
        ? min($subtotal, (int) $row['discount_value'])
        : (int) round($subtotal * (min(80, max(1, (int) $row['discount_value'])) / 100));

    json_response([
        'ok' => true,
        'code' => (string) $row['code'],
        'discount_kobo' => $discountKobo,
        'discount_text' => '-' . format_naira($discountKobo),
        'label' => $row['discount_type'] === 'fixed'
            ? format_naira((int) $row['discount_value']) . ' off'
            : ((int) $row['discount_value']) . '% off',
    ]);
};
