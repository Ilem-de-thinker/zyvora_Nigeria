<?php
declare(strict_types=1);

/**
 * Purpose: Create or update one structured service variant/tier at POST /dashboard/services/variants/save.
 * Inputs: POST (csrf_token, service_id, id optional, name, price_delta_naira, duration_label).
 * Outputs: JSON {ok, variant} or 404 when service belongs to another merchant.
 * Security notes: Guarded by require_merchant('business'), CSRF verified, business_id scoped (404 on foreign service).
 * Uses: require_merchant, verify_csrf_token, parse_naira_to_kobo, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    $businessId = (int) $business['id'];

    $csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Session expired. Refresh and try again.'], 403);
        return;
    }

    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $sCheck = $pdo->prepare('SELECT id FROM services WHERE id = :sid AND business_id = :bid LIMIT 1');
    $sCheck->execute([':sid' => $serviceId, ':bid' => $businessId]);
    if ($sCheck->fetchColumn() === false) {
        json_response(['ok' => false, 'error' => 'Service not found.'], 404);
        return;
    }

    $variantId = (int) ($_POST['id'] ?? 0);
    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Enter a tier or option name (e.g. Full Apartment).'], 422);
        return;
    }

    $rawDelta = trim((string) ($_POST['price_delta_naira'] ?? '0'));
    $isNegative = str_starts_with($rawDelta, '-');
    $absKobo = (int) (parse_naira_to_kobo(ltrim($rawDelta, '+-')) ?? 0);
    $deltaKobo = $isNegative ? -$absKobo : $absKobo;

    $durationLabel = mb_substr(trim((string) ($_POST['duration_label'] ?? '')), 0, 80);
    $now = gmdate('c');

    if ($variantId > 0) {
        $upd = $pdo->prepare(
            'UPDATE service_variants
             SET name = :name, price_delta_kobo = :delta, duration_label = :dur, updated_at = :now
             WHERE id = :id AND service_id = :sid AND business_id = :bid'
        );
        $upd->execute([
            ':name' => $name,
            ':delta' => $deltaKobo,
            ':dur' => $durationLabel !== '' ? $durationLabel : null,
            ':now' => $now,
            ':id' => $variantId,
            ':sid' => $serviceId,
            ':bid' => $businessId,
        ]);
        if ($upd->rowCount() === 0) {
            json_response(['ok' => false, 'error' => 'Option not found.'], 404);
            return;
        }
    } else {
        $pdo->prepare(
            'INSERT INTO service_variants (business_id, service_id, name, price_delta_kobo, duration_label, is_active, sort_order, created_at, updated_at)
             VALUES (:bid, :sid, :name, :delta, :dur, 1, 0, :created_at, :updated_at)'
        )->execute([
            ':bid' => $businessId,
            ':sid' => $serviceId,
            ':name' => $name,
            ':delta' => $deltaKobo,
            ':dur' => $durationLabel !== '' ? $durationLabel : null,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        $variantId = (int) $pdo->lastInsertId();
    }

    json_response([
        'ok' => true,
        'variant' => [
            'id' => $variantId,
            'service_id' => $serviceId,
            'name' => $name,
            'price_delta_kobo' => $deltaKobo,
            'duration_label' => $durationLabel,
        ],
    ]);
};
