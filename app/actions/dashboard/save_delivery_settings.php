<?php
declare(strict_types=1);

/**
 * Purpose: Save merchant delivery fees (pickup, flat fee, or fee per area) and store policies at POST /dashboard/delivery.
 * Inputs: $_POST (csrf_token, pickup_enabled, delivery_mode, flat_fee_naira, areas_text, delivery_note, refund_note, contact_email).
 * Outputs: Updates businesses row scoped to authenticated owner and redirects to /dashboard/delivery.
 * Security notes: CSRF + require_merchant('store'); converts Naira to integer kobo; validates mode enum & email.
 * Uses: require_merchant, verify_post_csrf, parse_naira_to_kobo, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);

    $pickup = !empty($_POST['pickup_enabled']) ? 1 : 0;
    $mode = (string) ($_POST['delivery_mode'] ?? 'flat');
    if (!in_array($mode, ['flat', 'area', 'none'], true)) {
        $mode = 'flat';
    }
    $flatKobo = max(0, (int) (parse_naira_to_kobo((string) ($_POST['flat_fee_naira'] ?? '0')) ?? 0));

    // Parse simple lines formatted as "Area Name: 2500".
    $areas = [];
    $lines = preg_split('/\r?\n/', (string) ($_POST['areas_text'] ?? '')) ?: [];
    foreach (array_slice($lines, 0, 30) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || !str_contains($trimmed, ':')) {
            continue;
        }
        [$nameRaw, $feeRaw] = array_pad(explode(':', $trimmed, 2), 2, '0');
        $areaName = mb_substr(trim($nameRaw), 0, 80);
        $areaFee = max(0, (int) (parse_naira_to_kobo(trim($feeRaw)) ?? 0));
        if ($areaName !== '') {
            $areas[] = ['name' => $areaName, 'fee_kobo' => $areaFee];
        }
    }

    $deliveryNote = mb_substr(trim((string) ($_POST['delivery_note'] ?? '')), 0, 400);
    $refundNote = mb_substr(trim((string) ($_POST['refund_note'] ?? '')), 0, 400);
    $contactEmail = trim((string) ($_POST['contact_email'] ?? ''));
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Please enter a valid contact email address.');
        redirect_to('/dashboard/delivery');
    }

    $pdo->prepare(
        'UPDATE businesses
         SET pickup_enabled = :pickup, delivery_mode = :mode, delivery_flat_fee_kobo = :flat,
             delivery_areas_json = :areas, delivery_note = :dnote, refund_note = :rnote,
             contact_email = :cemail, updated_at = :now
         WHERE id = :id'
    )->execute([
        ':pickup' => $pickup,
        ':mode' => $mode,
        ':flat' => $flatKobo,
        ':areas' => json_encode($areas, JSON_UNESCAPED_UNICODE),
        ':dnote' => $deliveryNote,
        ':rnote' => $refundNote,
        ':cemail' => $contactEmail,
        ':now' => gmdate('c'),
        ':id' => (int) $business['id'],
    ]);

    set_flash_message('success', 'Delivery options and store policies saved.');
    redirect_to('/dashboard/delivery');
};
