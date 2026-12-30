<?php
declare(strict_types=1);

/**
 * Purpose: Format an integer kobo amount into a Nigerian Naira display string.
 * Inputs: $kobo (int) integer minor currency unit; $showDecimals (bool) optional '.00' output.
 * Outputs: Formatted currency string such as '₦4,500' or '₦4,500.50'.
 * Security notes: Uses integer math only—no floating-point storage or rounding drift.
 * Uses: None.
 */

/**
 * Convert integer kobo into a human-readable Naira string using integer arithmetic.
 *
 * @param int $kobo Amount stored in integer kobo (100 kobo = 1 Naira).
 * @param bool $showDecimals Always display two decimal places when true.
 * @return string
 */
function format_naira(int $kobo, bool $showDecimals = false): string
{
    $sign = $kobo < 0 ? '-' : '';
    $absolute = abs($kobo);

    // Split into whole Naira and remaining kobo using integer division and modulo.
    $naira = intdiv($absolute, 100);
    $remainder = $absolute % 100;

    $formattedWhole = number_format($naira, 0, '.', ',');

    if ($showDecimals || $remainder > 0) {
        return $sign . '₦' . $formattedWhole . '.' . str_pad((string) $remainder, 2, '0', STR_PAD_LEFT);
    }

    return $sign . '₦' . $formattedWhole;
}
