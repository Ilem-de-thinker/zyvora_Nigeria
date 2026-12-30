<?php
declare(strict_types=1);

/**
 * Purpose: Read, write, and clear per-business compiled theme CSS files inside storage/cache/.
 * Inputs: $basePath (string), $businessId (int), $css (string).
 * Outputs: Cached CSS string or boolean success.
 * Security notes: Uses integer-only business IDs to build filenames; never accepts user-supplied paths.
 * Uses: storage/cache/ directory.
 */

/**
 * Return absolute cache file path for one business theme CSS file.
 *
 * @param string $basePath Project root path.
 * @param int $businessId Owning business ID.
 * @return string
 */
function get_page_css_cache_path(string $basePath, int $businessId): string
{
    $safeId = max(0, $businessId);
    return rtrim($basePath, '/') . '/storage/cache/page_' . $safeId . '.css';
}

/**
 * Read cached theme CSS for a business or build and persist it if missing.
 *
 * @param string $basePath Project root path.
 * @param int $businessId Owning business ID.
 * @param array<string, mixed> $pageSettings Validated published page settings.
 * @return string Safe CSS declarations.
 */
function cache_page_css(string $basePath, int $businessId, array $pageSettings): string
{
    $path = get_page_css_cache_path($basePath, $businessId);
    if (is_file($path) && is_readable($path)) {
        $cached = file_get_contents($path);
        if (is_string($cached) && str_contains($cached, '--sf-accent:') && str_contains($cached, '--sf-accent-text:')) {
            return $cached;
        }
    }

    $css = build_theme_css($pageSettings);
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents($path, $css, LOCK_EX);
    return $css;
}

/**
 * Remove the cached theme CSS file for a business so the next request rebuilds it.
 *
 * @param string $basePath Project root path.
 * @param int $businessId Owning business ID.
 * @return void
 */
function clear_page_css_cache(string $basePath, int $businessId): void
{
    $path = get_page_css_cache_path($basePath, $businessId);
    if (is_file($path)) {
        @unlink($path);
    }
}
