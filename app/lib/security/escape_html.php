<?php
declare(strict_types=1);

/**
 * Purpose: Escape untrusted text before outputting inside HTML templates or attributes.
 * Inputs: $value (string|null) raw text value.
 * Outputs: HTML-safe UTF-8 string.
 * Security notes: Always use this single helper for output escaping to prevent XSS attacks.
 * Uses: None.
 */

/**
 * Convert special HTML characters to entities using UTF-8 and ENT_QUOTES.
 *
 * @param string|null $value Raw text to escape.
 * @return string
 */
function escape_html(?string $value): string
{
    // ENT_SUBSTITUTE prevents invalid byte sequences from returning an empty string.
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
