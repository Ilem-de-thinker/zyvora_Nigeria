<?php
declare(strict_types=1);

/**
 * Purpose: Render searchable public Help Centre at GET /help.
 * Inputs: $_GET (q, category, article).
 * Outputs: Renders support/help_centre.php with published articles, categories, and support working hours.
 * Security notes: Parameterized LIKE search; escapes all rendered output; hides unpublished drafts.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $q = trim((string) ($_GET['q'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));
    $slug = trim((string) ($_GET['article'] ?? ''));

    $sql = 'SELECT * FROM help_articles WHERE is_published = 1';
    $bind = [];
    if ($category !== '') {
        $sql .= ' AND category = :cat';
        $bind[':cat'] = $category;
    }
    if ($q !== '') {
        $sql .= ' AND (LOWER(title) LIKE :q OR LOWER(summary) LIKE :q OR LOWER(body) LIKE :q)';
        $bind[':q'] = '%' . mb_strtolower($q) . '%';
    }
    $sql .= ' ORDER BY category ASC, title ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $articles = $stmt->fetchAll();

    $selectedArticle = null;
    if ($slug !== '') {
        $aStmt = $pdo->prepare('SELECT * FROM help_articles WHERE slug = :slug AND is_published = 1 LIMIT 1');
        $aStmt->execute([':slug' => $slug]);
        $selectedArticle = $aStmt->fetch() ?: null;
    }

    $cats = ['store_setup' => 'Store setup', 'payments' => 'Payments & orders', 'kyc' => 'Verification (KYC)', 'billing' => 'Billing & plans', 'technical' => 'Account & technical', 'report_abuse' => 'Safety & abuse', 'other' => 'General'];

    echo render_view((string) $settings['paths']['views'], 'support/help_centre', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => ($selectedArticle ? $selectedArticle['title'] . ' — ' : '') . 'Help Centre — ' . (string) $settings['app_name'],
        'baseDomain' => (string) $settings['base_domain'],
        'brand' => $settings['brand'],
        'articles' => $articles,
        'selectedArticle' => is_array($selectedArticle) ? $selectedArticle : null,
        'categories' => $cats,
        'activeCategory' => $category,
        'searchQuery' => $q,
        'supportCfg' => support_get_settings($pdo, $settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
