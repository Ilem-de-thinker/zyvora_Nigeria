<?php
declare(strict_types=1);

/**
 * Purpose: Validate and normalize Nigerian WhatsApp phone numbers into 234XXXXXXXXXX format.
 * Inputs: $phone (string) raw phone number submitted by the merchant.
 * Outputs: Normalized 13-digit string starting with '234', or null if invalid.
 * Security notes: Strips all non-digit characters and enforces Nigerian mobile prefixes (70, 80, 81, 90, 91).
 * Uses: None.
 */

/**
 * Convert local (080...), +234, or 234 Nigerian mobile numbers into strict 234XXXXXXXXXX format.
 *
 * @param string $phone Raw user-supplied phone number.
 * @return string|null Normalized 13-digit number, or null when invalid.
 */
function normalize_ng_phone(string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

    if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = '234' . substr($digits, 1);
    } elseif (strlen($digits) === 10 && !str_starts_with($digits, '234')) {
        $digits = '234' . $digits;
    }

    // Match standard Nigerian mobile prefixes: 234 followed by 70/80/81/90/91 and 8 digits.
    if (preg_match('/^234(?:70|80|81|90|91)\d{8}$/', $digits) !== 1) {
        return null;
    }

    return $digits;
}
