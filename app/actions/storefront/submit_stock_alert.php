<?php
declare(strict_types=1);

/**
 * Purpose: Record a back-in-stock notification request for a sold-out product/variant at POST /{slug}/stock-alert.
 * Inputs: $_POST (csrf_token, product_id, variant_id, contact_value).
 * Outputs: JSON {ok, message}.
 * Security notes: CSRF checked, rate limited, scoped by business_id.
 * Uses: get_storefront_business, verify_csrf_token, check_rate_limit, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    if ($found === null) {
        json_response(['ok' => false, 'error' => 'Store not found.'], 404);
        return;
    }
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Session expired.'], 403);
        return;
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'stock_alert', $slug . ':' . $ip, 8, 600)) {
        json_response(['ok' => false, 'error' => 'Too many requests.'], 429);
        return;
    }

    $bid = (int) $found['business']['id'];
    $pid = (int) ($_POST['product_id'] ?? 0);
    $vid = (int) ($_POST['variant_id'] ?? 0);
    $contact = mb_substr(trim((string) ($_POST['contact_value'] ?? '')), 0, 120);
    if ($pid <= 0 || mb_strlen($contact) < 5) {
        json_response(['ok' => false, 'error' => 'Enter a valid email or WhatsApp number.'], 422);
        return;
    }
    $chk = $pdo->prepare('SELECT id FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
    $chk->execute([':id' => $pid, ':bid' => $bid]);
    if ($chk->fetchColumn() === false) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        return;
    }

    $pdo->prepare('INSERT INTO stock_alerts (business_id, product_id, variant_id, contact_value, created_at) VALUES (:bid, :pid, :vid, :c, :now)')
        ->execute([':bid' => $bid, ':pid' => $pid, ':vid' => $vid > 0 ? $vid : null, ':c' => $contact, ':now' => gmdate('c')]);

    json_response(['ok' => true, 'message' => 'We will notify you when this item is back in stock.']);
};
