<?php
declare(strict_types=1);

/**
 * Purpose: Check live slug availability for onboarding step 2 at GET /onboarding/check-slug.
 * Inputs: $_GET['slug'].
 * Outputs: JSON {available: bool, slug: string, message: string}.
 * Security notes: Guarded by require_login(); uses prepared statement and reserved slug list.
 * Uses: require_login, make_slug, json_response, reserved_slugs.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    require_login($pdo);

    $rawSlug = trim((string) ($_GET['slug'] ?? ''));
    $reservedSlugs = require (string) $settings['paths']['root'] . '/app/config/reserved_slugs.php';
    $result = make_slug($rawSlug, $reservedSlugs);
    $slug = $result['slug'];

    if ($slug === '' || strlen($slug) < 3) {
        json_response([
            'available' => false,
            'slug' => $slug,
            'message' => 'Use at least 3 letters or numbers.',
        ]);
    }

    if ($result['is_reserved']) {
        json_response([
            'available' => false,
            'slug' => $slug,
            'message' => 'This link name is reserved.',
        ]);
    }

    $stmt = $pdo->prepare('SELECT id FROM businesses WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $taken = $stmt->fetch() !== false;

    json_response([
        'available' => !$taken,
        'slug' => $slug,
        'message' => $taken ? 'Already taken. Try another.' : 'Available!',
    ]);
};
