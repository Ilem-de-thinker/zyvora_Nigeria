<?php
declare(strict_types=1);

/**
 * Purpose: Generate the root XML sitemap at GET /sitemap.xml.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: application/xml sitemap of static pages plus active, live storefront/business home pages.
 * Security notes: Escapes every URL with htmlspecialchars(..., ENT_XML1); only lists active businesses.
 * Uses: businesses table.
 */

return static function (array $settings, PDO $pdo): void {
    $base = rtrim((string) $settings['app_url'], '/');
    $today = gmdate('Y-m-d');

    $static = [
        '/', '/explore', '/pricing', '/about', '/terms', '/privacy', '/help', '/buyer-protection',
    ];

    $businesses = $pdo->query(
        "SELECT slug FROM businesses WHERE status = 'active' ORDER BY slug ASC LIMIT 5000"
    )->fetchAll(PDO::FETCH_COLUMN) ?: [];

    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $emit = static function (string $path) use ($base, $today): void {
        $url = $base . ($path === '/' ? '/' : $path);
        echo ' <url><loc>' . htmlspecialchars($url, ENT_XML1) . '</loc><lastmod>' . $today . "</lastmod></url>\n";
    };
    foreach ($static as $path) {
        $emit($path);
    }
    foreach ($businesses as $slug) {
        $emit('/' . (string) $slug);
    }
    echo '</urlset>' . "\n";
};