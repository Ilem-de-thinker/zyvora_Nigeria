<?php
declare(strict_types=1);

/**
 * Purpose: Convert arbitrary text into a lowercase URL-safe slug and guard against reserved slugs.
 * Inputs: $text (string), $reservedSlugs (array<int, string>).
 * Outputs: Normalized slug string (empty string if invalid/empty) or checks reserved status.
 * Security notes: Restricts slugs to ASCII lowercase letters, numbers, and single hyphens to prevent path traversal.
 * Uses: app/config/reserved_slugs.php (passed in by callers).
 */

/**
 * Turn a business or item title into a clean URL slug.
 *
 * @param string $text Source title or custom slug input.
 * @param array<int, string> $reservedSlugs Reserved platform slugs merchants cannot claim.
 * @return array{slug: string, is_reserved: bool}
 */
function make_slug(string $text, array $reservedSlugs = []): array
{
    $normalized = strtolower(trim($text));

    // Replace non-alphanumeric runs with a single hyphen and trim edge hyphens.
    $slug = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';
    $slug = trim($slug, '-');

    // Cap length so URLs and index keys remain concise and readable.
    $slug = substr($slug, 0, 80);
    $slug = rtrim($slug, '-');

    $reservedLookup = array_map('strtolower', $reservedSlugs);
    $isReserved = $slug !== '' && in_array($slug, $reservedLookup, true);

    return [
        'slug' => $slug,
        'is_reserved' => $isReserved,
    ];
}
