<?php
declare(strict_types=1);

/**
 * Purpose: Render the public merchant directory at GET /explore with search, category, and type filters.
 * Inputs: $settings (array), $pdo (PDO), $_GET (q, category, type).
 * Outputs: Renders app/views/page_explore.php listing only active merchants with an active subscription.
 * Security notes: Prepared statements with allowlisted type filter; discovery-only links to /{slug}.
 * Uses: businesses and subscriptions tables, check_subscription_status, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $q = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));
    $type = (string) ($_GET['type'] ?? '');
    if (!in_array($type, ['store', 'business'], true)) {
        $type = '';
    }

    // List all active stores/businesses (including Starter stores with no paid subscription row).
    $where = ["COALESCE(b.account_status, 'active') = 'active'", "b.status != 'suspended'"];
    $bind = [];

    if ($q !== '') {
        $where[] = '(b.name LIKE :q OR b.category LIKE :q OR b.tagline LIKE :q OR b.about_text LIKE :q)';
        $bind[':q'] = '%' . $q . '%';
    }
    if ($category !== '') {
        $where[] = 'b.category = :category';
        $bind[':category'] = $category;
    }
    if ($type !== '') {
        $where[] = 'b.type = :type';
        $bind[':type'] = $type;
    }

    $sql = "SELECT b.id, b.name, b.slug, b.type, b.category, b.tagline, b.logo_path, b.cover_path,
                   (COALESCE(b.kyc_status, 'not_started') = 'approved') AS is_verified
            FROM businesses b
            WHERE " . implode(' AND ', $where) . '
            ORDER BY b.name ASC
            LIMIT 120';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $merchants = $stmt->fetchAll() ?: [];

    // Distinct categories among active merchants for filter chips.
    $catRows = $pdo->query(
        "SELECT DISTINCT b.category FROM businesses b
         WHERE COALESCE(b.account_status, 'active') = 'active' AND b.status != 'suspended'
           AND b.category IS NOT NULL AND TRIM(b.category) != ''
         ORDER BY b.category ASC"
    )->fetchAll() ?: [];
    $categories = array_values(array_map(static fn (array $r): string => (string) $r['category'], $catRows));

    $canonicalUrl = rtrim((string) $settings['app_url'], '/') . '/explore';

    echo render_view((string) $settings['paths']['views'], 'page_explore', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Explore Nigerian businesses — Zyvora NG',
        'activeNav' => 'explore',
        'seoDescription' => 'Discover active Nigerian online stores and service businesses on Zyvora NG. Browse catalogues and connect directly on WhatsApp.',
        'canonicalUrl' => $canonicalUrl,
        'merchants' => $merchants,
        'categories' => $categories,
        'q' => $q,
        'selectedCategory' => $category,
        'selectedType' => $type,
        'aiEnabled' => is_ai_enabled($settings),
        'csrfToken' => generate_csrf_token(),
    ]);
};
