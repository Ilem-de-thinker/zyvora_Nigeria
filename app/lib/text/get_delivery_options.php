<?php
declare(strict_types=1);

/**
 * Purpose: Parse merchant delivery options and compute server-authoritative delivery fees in integer kobo.
 * Inputs: $business (array), $method ('pickup'|'delivery'), $area (string).
 * Outputs: Normalized delivery options array and validated fee calculation result.
 * Security notes: Never trusts client-submitted fees; validates area strictly against merchant DB list.
 * Uses: businesses table columns (pickup_enabled, delivery_mode, delivery_flat_fee_kobo, delivery_areas_json).
 */

/**
 * Return normalized delivery configuration for a store.
 *
 * @param array<string, mixed> $business Businesses table row.
 * @return array{pickup_enabled: bool, mode: string, flat_fee_kobo: int, areas: array<int, array{name: string, fee_kobo: int}>}
 */
function get_delivery_options(array $business): array
{
    $mode = (string) ($business['delivery_mode'] ?? 'flat');
    if (!in_array($mode, ['flat', 'area', 'none'], true)) {
        $mode = 'flat';
    }
    $rawAreas = json_decode((string) ($business['delivery_areas_json'] ?? '[]'), true);
    $areas = [];
    if (is_array($rawAreas)) {
        foreach (array_slice($rawAreas, 0, 30) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = mb_substr(trim((string) ($row['name'] ?? '')), 0, 80);
            $fee = max(0, (int) ($row['fee_kobo'] ?? 0));
            if ($name !== '') {
                $areas[] = ['name' => $name, 'fee_kobo' => $fee];
            }
        }
    }

    return [
        'pickup_enabled' => ((int) ($business['pickup_enabled'] ?? 1)) === 1,
        'mode' => $mode,
        'flat_fee_kobo' => max(0, (int) ($business['delivery_flat_fee_kobo'] ?? 0)),
        'areas' => $areas,
    ];
}

/**
 * Compute authoritative delivery fee in integer kobo from merchant DB settings.
 *
 * @param array<string, mixed> $business Businesses row.
 * @param string $method 'pickup' or 'delivery'.
 * @param string $area Selected delivery area name when mode is 'area'.
 * @return array{ok: bool, method: string, area: string, fee_kobo: int, error: string|null}
 */
function calculate_delivery_fee(array $business, string $method, string $area = ''): array
{
    $opts = get_delivery_options($business);
    $safeMethod = strtolower(trim($method));

    if ($safeMethod === 'pickup') {
        if (!$opts['pickup_enabled']) {
            return ['ok' => false, 'method' => 'pickup', 'area' => '', 'fee_kobo' => 0, 'error' => 'Pickup is not available for this store.'];
        }
        return ['ok' => true, 'method' => 'pickup', 'area' => 'Pickup', 'fee_kobo' => 0, 'error' => null];
    }

    if ($opts['mode'] === 'none') {
        return ['ok' => false, 'method' => 'delivery', 'area' => '', 'fee_kobo' => 0, 'error' => 'Delivery is not offered for this store. Please choose pickup.'];
    }

    if ($opts['mode'] === 'area') {
        $needle = strtolower(trim($area));
        foreach ($opts['areas'] as $item) {
            if (strtolower($item['name']) === $needle) {
                return ['ok' => true, 'method' => 'delivery', 'area' => $item['name'], 'fee_kobo' => $item['fee_kobo'], 'error' => null];
            }
        }
        return ['ok' => false, 'method' => 'delivery', 'area' => '', 'fee_kobo' => 0, 'error' => 'Please select a valid delivery area.'];
    }

    return ['ok' => true, 'method' => 'delivery', 'area' => 'Standard delivery', 'fee_kobo' => $opts['flat_fee_kobo'], 'error' => null];
}
