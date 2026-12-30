<?php
declare(strict_types=1);

/**
 * Purpose: Generate an XML sitemap scoped to one storefront at GET /{slug}/sitemap.xml.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Sends valid application/xml sitemap containing store pages and products.
 * Security notes: Escapes every URL with htmlspecialchars(..., ENT_XML1); hides suspended/lapsed stores.
 * Uses: get_storefront_business, products table.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $public = get_public_business($pdo, $slug);
    if ($public !== null && (string) $public['business']['type'] === 'business') {
        $handler = require (string) $settings['paths']['root'] . '/app/actions/business/show_business_sitemap.php';
        $handler($settings, $pdo, $params);
        return;
    }

    $found = get_storefront_business($pdo, $slug);
    if ($found === null || $found['unavailable']) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Sitemap unavailable.';
        return;
    }

    $business = $found['business'];
    $slug = (string) $business['slug'];
    $base = rtrim((string) $settings['app_url'], '/') . '/' . $slug;

    $urls = [
        ['loc' => $base, 'priority' => '1.0'],
        ['loc' => $base . '/products', 'priority' => '0.9'],
        ['loc' => $base . '/about', 'priority' => '0.6'],
        ['loc' => $base . '/contact', 'priority' => '0.6'],
    ];

    $stmt = $pdo->prepare('SELECT slug, updated_at FROM products WHERE business_id = :business_id ORDER BY id DESC');
    $stmt->execute([':business_id' => (int) $business['id']]);
    foreach (($stmt->fetchAll() ?: []) as $row) {
        $urls[] = [
            'loc' => $base . '/product/' . (string) $row['slug'],
            'lastmod' => substr((string) $row['updated_at'], 0, 10),
            'priority' => '0.8',
        ];
    }

    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $entry) {
        echo '  <url><loc>' . htmlspecialchars($entry['loc'], ENT_XML1, 'UTF-8') . '</loc>';
        if (!empty($entry['lastmod'])) {
            echo '<lastmod>' . htmlspecialchars($entry['lastmod'], ENT_XML1, 'UTF-8') . '</lastmod>';
        }
        echo '<priority>' . $entry['priority'] . '</priority></url>' . "\n";
    }
    echo '</urlset>';
};
