<?php
declare(strict_types=1);

/**
 * Purpose: Create a server-priced order with variant deltas, stock checks, delivery fees, discount codes, and gift options.
 * Inputs: $_POST (csrf_token, items_json, delivery_*, buyer_*, discount_code, is_gift, gift_note, gift_recipient_*).
 * Outputs: Redirects to Paystack authorization_url or returns error redirect.
 * Security notes: Strictly recalculates prices, variant deltas, stock, gift wrap fee, discount codes, and delivery fees from SQLite.
 * Uses: get_storefront_business, is_store_payment_eligible, calculate_delivery_fee, get_platform_fee_config, calculate_platform_fee, call_api.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $slug = strtolower(trim((string) ($params['slug'] ?? '')));
    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];

    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Store not found']);
        return;
    }

    $business = $found['business'];
    $businessId = (int) $business['id'];
    $guard = require_payments_allowed($pdo, $businessId, true, true);

    if ($found['unavailable'] || !$guard['allowed']) {
        http_response_code(403);
        echo render_view($viewsDir, 'storefront/unavailable', [
            'storeName' => (string) $business['name'],
            'reason' => $guard['reason'] !== '' ? $guard['reason'] : 'Online checkout is not available for this store. Please order via WhatsApp.',
            'whatsappNumber' => (string) ($business['whatsapp_number'] ?? ''),
        ]);
        return;
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'store_checkout', $slug . ':' . $ip, 15, 600)) {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Too many checkout attempts. Please wait a few minutes and try again.'));
    }

    $buyerName = mb_substr(trim((string) ($_POST['buyer_name'] ?? '')), 0, 120);
    $buyerPhone = normalize_ng_phone((string) ($_POST['buyer_phone'] ?? '')) ?? '';
    $buyerEmail = strtolower(trim((string) ($_POST['buyer_email'] ?? '')));
    $deliveryMethod = strtolower(trim((string) ($_POST['delivery_method'] ?? 'delivery')));
    $deliveryArea = trim((string) ($_POST['delivery_area'] ?? ''));
    $address = mb_substr(trim((string) ($_POST['delivery_address'] ?? '')), 0, 260);
    $city = mb_substr(trim((string) ($_POST['delivery_city'] ?? '')), 0, 80);
    $state = mb_substr(trim((string) ($_POST['delivery_state'] ?? '')), 0, 80);
    $note = mb_substr(trim((string) ($_POST['delivery_note'] ?? '')), 0, 400);

    // Gift options (fee always read from merchant DB row, never client input).
    $isGift = !empty($_POST['is_gift']) ? 1 : 0;
    $giftNote = $isGift ? mb_substr(trim((string) ($_POST['gift_note'] ?? '')), 0, 300) : '';
    $giftRecipientName = $isGift ? mb_substr(trim((string) ($_POST['gift_recipient_name'] ?? '')), 0, 120) : '';
    $giftRecipientPhone = $isGift ? (normalize_ng_phone((string) ($_POST['gift_recipient_phone'] ?? '')) ?? '') : '';
    $giftRecipientAddress = $isGift ? mb_substr(trim((string) ($_POST['gift_recipient_address'] ?? '')), 0, 260) : '';
    $giftWrapFeeKobo = $isGift ? max(0, (int) ($business['gift_wrap_fee_kobo'] ?? 0)) : 0;

    $deliveryCalc = calculate_delivery_fee($business, $deliveryMethod, $deliveryArea);
    if (!$deliveryCalc['ok']) {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode((string) $deliveryCalc['error']));
    }
    $isPickup = $deliveryCalc['method'] === 'pickup';
    if ($isPickup && $address === '') {
        $address = 'In-store pickup';
        $city = $city !== '' ? $city : 'Pickup';
        $state = $state !== '' ? $state : 'Pickup';
    }

    if (mb_strlen($buyerName) < 2 || $buyerPhone === '' || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL) || $address === '' || $city === '' || $state === '') {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Please complete your name, valid Nigerian phone, email, and delivery details.'));
    }

    $rawItems = json_decode((string) ($_POST['items_json'] ?? '[]'), true);
    if (!is_array($rawItems) || $rawItems === [] || count($rawItems) > 50) {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Your basket is empty or invalid.'));
    }

    $prodStmt = $pdo->prepare('SELECT id, name, price_kobo, is_available, stock_qty FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
    $varStmt = $pdo->prepare('SELECT id, name, price_delta_kobo, stock_qty, is_active FROM product_variants WHERE id = :vid AND product_id = :pid AND business_id = :bid LIMIT 1');

    $verifiedItems = [];
    $subtotalKobo = 0;

    foreach ($rawItems as $entry) {
        if (!is_array($entry)) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Invalid basket item.'));
        }
        $productId = (int) ($entry['id'] ?? 0);
        $variantId = (int) ($entry['variant_id'] ?? 0);
        $qty = (int) ($entry['qty'] ?? 0);
        $variantLabel = mb_substr(trim((string) ($entry['variant'] ?? '')), 0, 80);

        if ($productId <= 0 || $qty < 1 || $qty > 99) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Invalid product or quantity in your basket.'));
        }

        $prodStmt->execute([':id' => $productId, ':bid' => $businessId]);
        $product = $prodStmt->fetch();
        if (!is_array($product)) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('One of the items in your basket is not available in this store.'));
        }
        if ((int) $product['is_available'] !== 1) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode((string) $product['name'] . ' is currently sold out.'));
        }

        $unitKobo = (int) $product['price_kobo'];
        $resolvedVariantId = null;

        if ($variantId > 0) {
            $varStmt->execute([':vid' => $variantId, ':pid' => $productId, ':bid' => $businessId]);
            $variant = $varStmt->fetch();
            if (!is_array($variant) || (int) $variant['is_active'] !== 1) {
                redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Selected option is no longer available for ' . (string) $product['name'] . '.'));
            }
            if ($variant['stock_qty'] !== null && $qty > (int) $variant['stock_qty']) {
                redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode((string) $variant['name'] . ' is out of stock (only ' . (int) $variant['stock_qty'] . ' left).'));
            }
            $unitKobo = max(0, $unitKobo + (int) $variant['price_delta_kobo']);
            $variantLabel = (string) $variant['name'];
            $resolvedVariantId = (int) $variant['id'];
        } elseif ($product['stock_qty'] !== null && $qty > (int) $product['stock_qty']) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Only ' . (int) $product['stock_qty'] . ' left of ' . (string) $product['name'] . '.'));
        }

        $lineKobo = $unitKobo * $qty;
        $subtotalKobo += $lineKobo;

        $verifiedItems[] = [
            'product_id' => (int) $product['id'],
            'variant_id' => $resolvedVariantId,
            'product_name' => (string) $product['name'],
            'variant_text' => $variantLabel !== '' ? $variantLabel : null,
            'unit_price_kobo' => $unitKobo,
            'quantity' => $qty,
            'line_total_kobo' => $lineKobo,
        ];
    }

    // Server-side discount code verification (never trust client discount amount).
    $rawDiscountCode = strtoupper(trim((string) ($_POST['discount_code'] ?? '')));
    $appliedDiscountCode = null;
    $discountKobo = 0;
    $discountRowId = null;
    if ($rawDiscountCode !== '') {
        $dStmt = $pdo->prepare('SELECT * FROM discount_codes WHERE business_id = :bid AND UPPER(code) = :code AND is_active = 1 LIMIT 1');
        $dStmt->execute([':bid' => $businessId, ':code' => $rawDiscountCode]);
        $dRow = $dStmt->fetch();
        if (!is_array($dRow)) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Discount code is not valid for this store.'));
        }
        $nowIso = gmdate('c');
        if (!empty($dRow['ends_at']) && (string) $dRow['ends_at'] < $nowIso) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('That discount code has expired.'));
        }
        if ($dRow['max_uses'] !== null && (int) $dRow['uses_count'] >= (int) $dRow['max_uses']) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('That discount code has reached its usage limit.'));
        }
        if ($subtotalKobo < (int) ($dRow['min_order_kobo'] ?? 0)) {
            redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Order does not meet the minimum amount for that discount code.'));
        }
        $discountKobo = (string) $dRow['discount_type'] === 'fixed'
            ? min($subtotalKobo, max(0, (int) $dRow['discount_value']))
            : min($subtotalKobo, (int) round($subtotalKobo * (max(0, min(90, (int) $dRow['discount_value'])) / 100)));
        $appliedDiscountCode = (string) $dRow['code'];
        $discountRowId = (int) $dRow['id'];
    }

    // Free delivery threshold check (server-side).
    $deliveryFeeKobo = (int) $deliveryCalc['fee_kobo'];
    $freeThresh = (int) ($business['free_delivery_threshold_kobo'] ?? 0);
    if (!$isPickup && $freeThresh > 0 && $subtotalKobo >= $freeThresh) {
        $deliveryFeeKobo = 0;
    }

    $totalKobo = max(0, ($subtotalKobo - $discountKobo) + $deliveryFeeKobo + $giftWrapFeeKobo);
    if ($totalKobo <= 0) {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Order total must be greater than zero.'));
    }

    $secretKey = trim((string) ($settings['paystack']['secret_key'] ?? ''));
    if ($secretKey === '') {
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Online payment is temporarily unavailable. Please order on WhatsApp.'));
    }

    $subStmt = $pdo->prepare('SELECT paystack_subaccount_code FROM businesses WHERE id = :bid LIMIT 1');
    $subStmt->execute([':bid' => $businessId]);
    $subaccountCode = trim((string) ($subStmt->fetchColumn() ?: ''));

    $feeConfig = get_platform_fee_config($pdo);
    $split = calculate_platform_fee($totalKobo, $feeConfig['fee_bps'], $feeConfig['flat_kobo']);

    $orderNumber = 'MP-' . strtoupper(bin2hex(random_bytes(4)));
    $statusToken = bin2hex(random_bytes(24));
    $reference = 'mpo_' . bin2hex(random_bytes(10));
    $now = gmdate('c');

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO orders (
                business_id, order_number, status_token, paystack_reference,
                buyer_name, buyer_phone, buyer_email,
                delivery_method, delivery_area, delivery_fee_kobo,
                delivery_address, delivery_city, delivery_state, delivery_note,
                discount_code, discount_kobo,
                is_gift, gift_wrap_fee_kobo, gift_note, gift_recipient_name, gift_recipient_phone, gift_recipient_address,
                subtotal_kobo, platform_fee_kobo, merchant_share_kobo, total_kobo,
                fee_bps_applied, subaccount_code, status, created_at, updated_at
            ) VALUES (
                :bid, :ord, :tok, :ref,
                :bname, :bphone, :bemail,
                :dmethod, :darea, :dfee,
                :addr, :city, :state, :note,
                :dcode, :dkobo,
                :isgift, :gwfee, :gnote, :grname, :grphone, :graddr,
                :sub, :fee, :share, :total,
                 :bps, :subacc, 'pending', :created_at, :updated_at"
        )->execute([
            ':bid' => $businessId, ':ord' => $orderNumber, ':tok' => $statusToken, ':ref' => $reference,
            ':bname' => $buyerName, ':bphone' => $buyerPhone, ':bemail' => $buyerEmail,
            ':dmethod' => $deliveryCalc['method'], ':darea' => $deliveryCalc['area'], ':dfee' => $deliveryFeeKobo,
            ':addr' => $address, ':city' => $city, ':state' => $state, ':note' => $note !== '' ? $note : null,
            ':dcode' => $appliedDiscountCode, ':dkobo' => $discountKobo,
            ':isgift' => $isGift, ':gwfee' => $giftWrapFeeKobo, ':gnote' => $giftNote !== '' ? $giftNote : null,
            ':grname' => $giftRecipientName !== '' ? $giftRecipientName : null,
            ':grphone' => $giftRecipientPhone !== '' ? $giftRecipientPhone : null,
            ':graddr' => $giftRecipientAddress !== '' ? $giftRecipientAddress : null,
            ':sub' => $subtotalKobo, ':fee' => $split['platform_fee_kobo'], ':share' => $split['merchant_share_kobo'],
            ':total' => $totalKobo, ':bps' => $split['fee_bps'], ':subacc' => $subaccountCode, ':created_at' => $now, ':updated_at' => $now,
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $itemIns = $pdo->prepare(
            'INSERT INTO order_items (order_id, business_id, product_id, variant_id, product_name, variant_text, unit_price_kobo, quantity, line_total_kobo)
             VALUES (:oid, :bid, :pid, :vid, :pname, :variant, :unit, :qty, :line)'
        );
        foreach ($verifiedItems as $vi) {
            $itemIns->execute([
                ':oid' => $orderId, ':bid' => $businessId, ':pid' => $vi['product_id'], ':vid' => $vi['variant_id'],
                ':pname' => $vi['product_name'], ':variant' => $vi['variant_text'], ':unit' => $vi['unit_price_kobo'],
                ':qty' => $vi['quantity'], ':line' => $vi['line_total_kobo'],
            ]);
        }
        if ($discountRowId !== null) {
            $pdo->prepare('UPDATE discount_codes SET uses_count = uses_count + 1 WHERE id = :id AND business_id = :bid')
                ->execute([':id' => $discountRowId, ':bid' => $businessId]);
        }
        $pdo->commit();
        track_daily_stat($pdo, $businessId, 'checkout_starts');
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        redirect_to('/' . rawurlencode($slug) . '/checkout?error=' . rawurlencode('Could not create your order. Please try again.'));
    }

    $callbackUrl = rtrim((string) $settings['app_url'], '/') . '/' . rawurlencode($slug) . '/checkout/callback';
    $payload = [
        'email' => $buyerEmail,
        'amount' => $totalKobo,
        'currency' => 'NGN',
        'reference' => $reference,
        'callback_url' => $callbackUrl,
        'subaccount' => $subaccountCode,
        'transaction_charge' => $split['platform_fee_kobo'],
        'bearer' => 'subaccount',
        'metadata' => ['kind' => 'store_order', 'order_id' => $orderId, 'order_number' => $orderNumber, 'business_id' => $businessId],
    ];

    $res = call_api('POST', 'https://api.paystack.co/transaction/initialize', $payload, ['Authorization' => 'Bearer ' . $secretKey], 15.0);
    $authUrl = (string) ($res['json']['data']['authorization_url'] ?? '');
    if (!$res['ok'] || empty($res['json']['status']) || !str_starts_with($authUrl, 'https://')) {
        $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = :now WHERE id = :id")->execute([':now' => gmdate('c'), ':id' => $orderId]);
        redirect_to('/' . rawurlencode($slug) . '/order/' . $statusToken . '?payment=failed');
    }

    header('Location: ' . $authUrl, true, 302);
    exit;
};
