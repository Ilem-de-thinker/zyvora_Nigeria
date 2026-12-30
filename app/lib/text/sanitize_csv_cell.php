<?php
declare(strict_types=1);

/**
 * Purpose: Neutralize spreadsheet formula injection when exporting CSV cells.
 * Inputs: $value (scalar|null) raw cell value.
 * Outputs: Safe string with leading single quote added when trimmed or raw value begins with =, +, -, @, tab, or CR.
 * Security notes: Prevents Excel/Google Sheets CSV formula injection (DDE / HYPERLINK / CMD payloads).
 * Uses: None.
 */

/**
 * Escape a CSV cell against spreadsheet formula injection.
 *
 * @param string|int|float|bool|null $value Raw cell value.
 * @return string Safe CSV cell text.
 */
function sanitize_csv_cell(string|int|float|bool|null $value): string
{
    if ($value === null) {
        return '';
    }
    if (is_bool($value)) {
        return $value ? '1' : '0';
    }
    $text = (string) $value;
    if ($text === '') {
        return '';
    }

    // Prefix values starting with formula triggers (including after leading whitespace) with a single quote.
    $first = $text[0];
    $trimmedFirst = ltrim($text, " \t\r\n")[0] ?? '';
    if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true) || in_array($trimmedFirst, ['=', '+', '-', '@'], true)) {
        return "'" . $text;
    }

    return $text;
}

/**
 * Strip any leading formula-neutralizing quote or dangerous formula prefix during CSV import review.
 *
 * @param string $value Raw imported cell string.
 * @return string Cleaned plain text safe for storage and later re-export.
 */
function clean_csv_import_text(string $value): string
{
    $text = trim($value);
    if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
        return "'" . $text;
    }
    return $text;
}
