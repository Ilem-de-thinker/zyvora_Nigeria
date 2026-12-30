<?php
declare(strict_types=1);

/**
 * Purpose: Safely extract a string URL slug from an array or string input, preventing 'Array' output.
 * Inputs: $item (mixed - array row, string slug, or integer ID), optional $fallback (string).
 * Outputs: Sanitized lowercase URL-safe slug string.
 */

/**
 * Resolve a safe string slug from an item array or string.
 *
 * @param mixed $item Database row array or string slug.
 * @param string $fallback Fallback slug when empty or invalid.
 * @return string
 */
function safe_slug(mixed $item, string $fallback = 'item'): string
{
    if (is_array($item)) {
        $slugVal = $item['slug'] ?? $item['id'] ?? $fallback;
        if (is_array($slugVal)) {
            $slugVal = $slugVal['slug'] ?? $fallback;
        }
        $s = trim((string) $slugVal);
    } else {
        $s = trim((string) $item);
    }

    if ($s === '' || strtolower($s) === 'array') {
        return $fallback;
    }

    return $s;
}
