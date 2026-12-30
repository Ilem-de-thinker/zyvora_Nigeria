<?php
declare(strict_types=1);

/**
 * Purpose: Compute WCAG contrast ratios and pick the highest-contrast readable ink colour for any hex background.
 * Inputs: $hexBg (string) hex colour like #1f2933.
 * Outputs: Helper functions returning contrast ratio (float) and safe ink hex ('#141414' or '#ffffff').
 * Security notes: Validates hex strictly before parsing RGB channels to prevent injection.
 * Uses: None.
 */

/**
 * Compute relative luminance of a 6-digit hex colour per WCAG 2.1.
 *
 * @param string $hex Hex colour (#rrggbb).
 * @return float Luminance between 0.0 and 1.0.
 */
function calculate_hex_luminance(string $hex): float
{
    $clean = strtolower(trim($hex));
    if (preg_match('/^#[0-9a-f]{6}$/', $clean) !== 1) {
        return 0.5;
    }

    $channels = [
        hexdec(substr($clean, 1, 2)) / 255,
        hexdec(substr($clean, 3, 2)) / 255,
        hexdec(substr($clean, 5, 2)) / 255,
    ];

    $linear = [];
    foreach ($channels as $c) {
        $linear[] = $c <= 0.03928 ? ($c / 12.92) : (($c + 0.055) / 1.055) ** 2.4;
    }

    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

/**
 * Compute WCAG 2.1 contrast ratio between two hex colours.
 *
 * @param string $hexA First hex colour.
 * @param string $hexB Second hex colour.
 * @return float Contrast ratio between 1.0 and 21.0.
 */
function get_contrast_ratio(string $hexA, string $hexB): float
{
    $l1 = calculate_hex_luminance($hexA);
    $l2 = calculate_hex_luminance($hexB);
    $lighter = max($l1, $l2);
    $darker = min($l1, $l2);

    return ($lighter + 0.05) / ($darker + 0.05);
}

/**
 * Automatically pick '#141414' or '#ffffff' giving the highest readable contrast against $bgHex.
 *
 * @param string $bgHex Background hex colour (#rrggbb).
 * @return string '#141414' or '#ffffff'.
 */
function pick_readable_text_color(string $bgHex): string
{
    $darkInk = '#111111';
    $lightInk = '#ffffff';

    return get_contrast_ratio($bgHex, $darkInk) >= get_contrast_ratio($bgHex, $lightInk)
        ? $darkInk
        : $lightInk;
}

/**
 * Blend a hex colour toward white (positive $amount) or black (negative $amount).
 *
 * @param string $hex Base #rrggbb hex colour.
 * @param float $amount Factor between -1.0 (black) and 1.0 (white).
 * @return string Blended #rrggbb hex colour.
 */
function shift_hex_luminance(string $hex, float $amount): string
{
    $clean = strtolower(trim($hex));
    if (preg_match('/^#[0-9a-f]{6}$/', $clean) !== 1) {
        return $clean;
    }
    $r = hexdec(substr($clean, 1, 2));
    $g = hexdec(substr($clean, 3, 2));
    $b = hexdec(substr($clean, 5, 2));

    if ($amount >= 0) {
        $f = min(1.0, $amount);
        $r = (int) round($r + (255 - $r) * $f);
        $g = (int) round($g + (255 - $g) * $f);
        $b = (int) round($b + (255 - $b) * $f);
    } else {
        $f = min(1.0, abs($amount));
        $r = (int) round($r * (1.0 - $f));
        $g = (int) round($g * (1.0 - $f));
        $b = (int) round($b * (1.0 - $f));
    }

    return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
}

/**
 * Return the exact accent hex if readable on $bgHex for small text, otherwise shift toward
 * white (on dark backgrounds) or black (on light backgrounds) until contrast >= $minRatio.
 * Never alters the button/surface accent token itself.
 */
function ensure_readable_text_accent(string $accentHex, string $bgHex, float $minRatio = 4.5): string
{
    $clean = strtolower(trim($accentHex));
    if (preg_match('/^#[0-9a-f]{6}$/', $clean) !== 1) {
        return calculate_hex_luminance($bgHex) < 0.4 ? '#f4f4f2' : '#141414';
    }
    if (get_contrast_ratio($clean, $bgHex) >= $minRatio) {
        return $clean;
    }
    $bgIsDark = calculate_hex_luminance($bgHex) < 0.4;
    $dir = $bgIsDark ? 1.0 : -1.0;
    for ($step = 1; $step <= 18; $step++) {
        $candidate = shift_hex_luminance($clean, $dir * ($step * 0.055));
        if (get_contrast_ratio($candidate, $bgHex) >= $minRatio) {
            return $candidate;
        }
    }

    return $bgIsDark ? '#f4f4f2' : '#141414';
}
