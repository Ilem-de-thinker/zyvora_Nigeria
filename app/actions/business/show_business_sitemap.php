<?php
declare(strict_types=1);

/**
 * Purpose: Generate an XML sitemap scoped to one Business-type page at GET /{slug}/sitemap.xml.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Sends valid application/xml sitemap containing business pages and active services.
 * Security notes: Escapes URLs with htmlspecialchars(..., ENT_XML1); hides suspended/lapsed pages.
 * Uses: get_public_business, services table.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $found = get_public_business($pdo, (string) ($params['slug'] ?? ''));
    if ($found === null || $found['unavailable'] || (string) $found['business']['type'] !== 'business') {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Sitemap unavailable.';
        return;
    }

    $business = $found['business'];
    $base = rtrim((string) $settings['app_url'], '/') . '/' . (string) $business['slug'];

    $urls = [
        ['loc' => $base, 'priority' => '1.0'],
        ['loc' => $base . '/services', 'priority' => '0.9'],
        ['loc' => $base . '/portfolio', 'priority' => '0.8'],
        ['loc' => $base . '/about', 'priority' => '0.6'],
        ['loc' => $base . '/contact', 'priority' => '0.6'],
    ];

    $stmt = $pdo->prepare('SELECT slug, updated_at FROM services WHERE business_id = :business_id AND is_active = 1 ORDER BY id DESC');
    $stmt->execute([':business_id' => (int) $business['id']]);
    foreach (($stmt->fetchAll() ?: []) as $row) {
        $urls[] = [
            'loc' => $base . '/service/' . (string) $row['slug'],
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
