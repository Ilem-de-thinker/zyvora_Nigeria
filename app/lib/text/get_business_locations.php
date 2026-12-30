<?php
declare(strict_types=1);

/**
 * Purpose: Single-source-of-truth helpers for merchant locations, online-only mode, service areas,
 *          populated trust strip items, and editor-only placeholder prompts.
 * Inputs: $business (array), $sfContent (array), $isPreview (bool).
 * Outputs: Normalized arrays/booleans/strings with zero invented business details.
 * Security notes: Validates map_url to http/https only; escapes all prompt text via escape_html().
 * Uses: businesses table columns (is_online_only, locations_json, address_text, map_url, service_areas_text).
 */

/**
 * Return true when the merchant explicitly marked the business as online-only.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 */
function is_business_online_only(array $business): bool
{
    return (int) ($business['is_online_only'] ?? 0) === 1;
}

/**
 * Return normalized merchant locations, or an empty list when online-only or none entered.
 * Preserves any legacy address_text already entered by a merchant when locations_json is empty.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<int, array{label: string, address: string, hours: string, phone: string, map_url: string}>
 */
function get_business_locations(array $business): array
{
    if (is_business_online_only($business)) {
        return [];
    }

    $raw = trim((string) ($business['locations_json'] ?? ''));
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    $out = [];

    if (is_array($decoded)) {
        foreach (array_slice($decoded, 0, 20) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $address = mb_substr(trim((string) ($row['address'] ?? '')), 0, 260);
            $label = mb_substr(trim((string) ($row['label'] ?? '')), 0, 80);
            $hours = mb_substr(trim((string) ($row['hours'] ?? '')), 0, 120);
            $phone = mb_substr(trim((string) ($row['phone'] ?? '')), 0, 60);
            $mapRaw = trim((string) ($row['map_url'] ?? ''));
            $mapUrl = '';
            if ($mapRaw !== '' && filter_var($mapRaw, FILTER_VALIDATE_URL) !== false) {
                $scheme = strtolower((string) parse_url($mapRaw, PHP_URL_SCHEME));
                if (in_array($scheme, ['http', 'https'], true)) {
                    $mapUrl = mb_substr($mapRaw, 0, 300);
                }
            }
            if ($address === '' && $label === '') {
                continue;
            }
            $out[] = [
                'label' => $label,
                'address' => $address,
                'hours' => $hours,
                'phone' => $phone,
                'map_url' => $mapUrl,
            ];
        }
    }

    if ($out !== []) {
        return $out;
    }

    // Preserve pre-existing single address entered by a merchant before multi-location existed.
    $legacyAddr = trim((string) ($business['address_text'] ?? ''));
    if ($legacyAddr !== '') {
        $legacyMap = '';
        $mapRaw = trim((string) ($business['map_url'] ?? ''));
        if ($mapRaw !== '' && filter_var($mapRaw, FILTER_VALIDATE_URL) !== false) {
            $scheme = strtolower((string) parse_url($mapRaw, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                $legacyMap = mb_substr($mapRaw, 0, 300);
            }
        }
        $out[] = [
            'label' => '',
            'address' => $legacyAddr,
            'hours' => '',
            'phone' => '',
            'map_url' => $legacyMap,
        ];
    }

    return $out;
}

/**
 * Return normalized merchant service areas, or an empty array when online-only or unset.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<int, string>
 */
function get_business_service_areas(array $business): array
{
    if (is_business_online_only($business)) {
        return [];
    }
    $raw = trim((string) ($business['service_areas_text'] ?? ''));
    if ($raw === '') {
        return [];
    }
    $parts = preg_split('/[,;|\r\n]+/', $raw) ?: [];
    $out = [];
    foreach ($parts as $p) {
        $clean = mb_substr(trim((string) $p), 0, 80);
        if ($clean !== '') {
            $out[] = $clean;
        }
    }
    return array_slice($out, 0, 20);
}

/**
 * Return only the trust strip items that have real merchant-supplied content.
 *
 * @param array<string, mixed> $sfContent Normalized array from get_storefront_content().
 * @return array<int, array{title: string, text: string}>
 */
function get_populated_trust_items(array $sfContent): array
{
    $items = [];
    for ($i = 1; $i <= 4; $i++) {
        $title = trim((string) ($sfContent['trust_' . $i . '_title'] ?? ''));
        $text = trim((string) ($sfContent['trust_' . $i . '_text'] ?? ''));
        if ($title !== '' || $text !== '') {
            $items[] = ['title' => $title, 'text' => $text];
        }
    }
    return $items;
}

/**
 * Render an unobtrusive editor-only prompt when a field/section is empty in preview mode.
 * Always returns an empty string on live published storefronts.
 */
function editor_prompt_html(string $message, bool $isPreview): string
{
    if (!$isPreview) {
        return '';
    }
    return '<div class="sf-editor-prompt" data-editor-only="1">' . escape_html($message) . '</div>';
}
