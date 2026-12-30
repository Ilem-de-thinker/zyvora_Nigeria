<?php
declare(strict_types=1);

/**
 * Purpose: Convert a user-entered naira price string to integer kobo without floating-point rounding bugs.
 * Inputs: $raw (string) e.g. "15000", "15,000.50", "₦1250".
 * Outputs: Non-negative integer kobo, or null when empty or invalid.
 * Security notes: Strict regex validation rejects negative values, letters, and excessive decimals.
 * Uses: None.
 */

/**
 * Parse a naira decimal string into exact integer kobo using string arithmetic only.
 *
 * @param string $raw Raw input string from a price field.
 * @return int|null Non-negative integer kobo, or null if empty/invalid.
 */
function parse_naira_to_kobo(string $raw): ?int
{
    $clean = trim(str_replace(['₦', ',', ' ', 'NGN'], '', $raw));
    if ($clean === '') {
        return null;
    }

    if (preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', $clean, $matches) !== 1) {
        return null;
    }

    $naira = (int) $matches[1];
    $koboPart = isset($matches[2]) ? str_pad($matches[2], 2, '0', STR_PAD_RIGHT) : '00';

    return ($naira * 100) + (int) $koboPart;
}
