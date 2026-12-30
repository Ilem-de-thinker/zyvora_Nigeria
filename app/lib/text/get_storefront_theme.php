<?php
declare(strict_types=1);

/**
 * Purpose: Convert merchant storefront settings into safe CSS variable values for the isolated layout.
 * Inputs: $business (array) containing brand_color, font_choice, and bg_tone.
 * Outputs: Associative array of validated CSS custom properties.
 * Security notes: Strictly validates hex colour, font allowlist (4 fonts), and tone allowlist to prevent CSS injection.
 * Uses: app/views/storefront/layout.php.
 */

/**
 * Compute validated CSS variable values from merchant settings.
 *
 * @param array<string, mixed> $business Business row from SQLite.
 * @return array<string, string>
 */
function get_storefront_theme(array $business): array
{
    $rawColor = strtolower(trim((string) ($business['brand_color'] ?? '#1f2933')));
    $brandColor = preg_match('/^#[0-9a-f]{6}$/', $rawColor) === 1 ? $rawColor : '#1f2933';

    // Choose white or dark ink on top of the merchant's accent colour for readable contrast.
    $r = hexdec(substr($brandColor, 1, 2));
    $g = hexdec(substr($brandColor, 3, 2));
    $b = hexdec(substr($brandColor, 5, 2));
    $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    $brandInk = $luminance > 0.62 ? '#141414' : '#ffffff';

    // Map merchant font_choice strictly to the 4 curated self-hosted fonts.
    [$displayFont, $bodyFont] = match ((string) ($business['font_choice'] ?? 'editorial')) {
        'classic' => ['"Lora", Georgia, serif', '"Plus Jakarta Sans", sans-serif'],
        'modern' => ['"Plus Jakarta Sans", sans-serif', '"Plus Jakarta Sans", sans-serif'],
        'minimal' => ['"Manrope", sans-serif', '"Manrope", sans-serif'],
        default => ['"Newsreader", Georgia, serif', '"Plus Jakarta Sans", sans-serif'],
    };

    $tone = (string) ($business['bg_tone'] ?? 'warm');
    $isWarm = $tone !== 'light';

    return [
        'brand' => $brandColor,
        'brand_ink' => $brandInk,
        'bg' => $isWarm ? '#f7f5f0' : '#ffffff',
        'surface' => $isWarm ? '#ffffff' : '#f7f7f7',
        'bg_alt' => $isWarm ? '#efece5' : '#f1f1f1',
        'ink' => '#171614',
        'muted' => '#5b5852',
        'border' => $isWarm ? '#e2ddd3' : '#e5e5e5',
        'font_display' => $displayFont,
        'font_body' => $bodyFont,
    ];
}
