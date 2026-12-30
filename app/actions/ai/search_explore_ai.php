<?php
declare(strict_types=1);

/**
 * Purpose: Directory AI search / 'Help me find' handler at POST /explore/ai-search.
 * Inputs: $_POST (ai_query, csrf_token).
 * Outputs: Renders page_explore.php with AI-derived filters, summary, and ranked active subscribed merchants.
 * Security notes: CSRF check, rate-limited per IP, hides gracefully if GROQ_API_KEY missing; sends no private PII.
 * Uses: verify_post_csrf, check_rate_limit, is_ai_enabled, check_subscription_status, parse_explore_query_ai, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    if (!is_ai_enabled($settings)) {
        redirect_to('/explore');
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'explore_ai:' . $ip, 10, 600)) {
        set_flash_message('warning', 'Too many search requests. Please try again in a few minutes.');
        redirect_to('/explore');
    }

    $query = mb_substr(trim((string) ($_POST['ai_query'] ?? '')), 0, 240);
    if ($query === '') {
        redirect_to('/explore');
    }

    $allRows = $pdo->query(
        "SELECT b.id, b.name, b.slug, b.type, b.category, b.tagline, b.logo_path, b.cover_path
         FROM businesses b
         WHERE b.status = 'active'
           AND EXISTS (SELECT 1 FROM subscriptions s WHERE s.business_id = b.id AND s.status IN ('active', 'past_due'))
         ORDER BY b.name ASC LIMIT 120"
    )->fetchAll() ?: [];

    $activeRows = [];
    $byId = [];
    $candidates = [];
    $categories = [];
    foreach ($allRows as $row) {
        $check = check_subscription_status($pdo, (int) $row['id']);
        if (!$check['is_accessible'] || !in_array($check['status'], ['active', 'grace'], true)) {
            continue;
        }
        $activeRows[] = $row;
        $byId[(int) $row['id']] = $row;
        $cat = trim((string) ($row['category'] ?? ''));
        if ($cat !== '' && !in_array($cat, $categories, true)) {
            $categories[] = $cat;
        }
        $candidates[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'type' => (string) $row['type'],
            'category' => $cat,
            'tagline' => (string) ($row['tagline'] ?? ''),
        ];
    }
    sort($categories);

    $parsed = parse_explore_query_ai($settings, $query, $categories, $candidates);
    $merchants = [];
    $aiSummary = '';
    $q = $query;
    $selectedCategory = '';
    $selectedType = '';

    if ($parsed['ok']) {
        $q = $parsed['q'];
        $selectedCategory = $parsed['category'];
        $selectedType = $parsed['type'];
        $aiSummary = $parsed['summary'];
        foreach ($parsed['ranked_ids'] as $id) {
            if (isset($byId[$id])) {
                $merchants[] = $byId[$id];
            }
        }
    } else {
        set_flash_message('warning', (string) ($parsed['error'] ?? 'Could not run AI search. Showing normal filters.'));
        redirect_to('/explore?q=' . rawurlencode($query));
    }

    echo render_view((string) $settings['paths']['views'], 'page_explore', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Explore Nigerian businesses — Zyvora NG',
        'activeNav' => 'explore',
        'seoDescription' => 'Discover active Nigerian online stores and service businesses on Zyvora.',
        'canonicalUrl' => rtrim((string) $settings['app_url'], '/') . '/explore',
        'merchants' => $merchants,
        'categories' => $categories,
        'q' => $q,
        'selectedCategory' => $selectedCategory,
        'selectedType' => $selectedType,
        'aiEnabled' => true,
        'aiSummary' => $aiSummary,
        'aiQuery' => $query,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
