<?php
declare(strict_types=1);

/**
 * Purpose: Create or update a category with simple numeric ordering at POST /dashboard/categories/save.
 * Inputs: $_POST (id, name, sort_order, csrf_token).
 * Outputs: Inserts or updates category scoped to business_id and redirects to /dashboard/categories.
 * Security notes: CSRF check + ownership check returning HTTP 404 on foreign category ID.
 * Uses: require_merchant, verify_post_csrf, make_slug, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $catId = (int) ($_POST['id'] ?? 0);
    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
    $sortOrder = max(0, min(9999, (int) ($_POST['sort_order'] ?? 0)));

    if (mb_strlen($name) < 2) {
        set_flash_message('error', 'Please enter a category name.');
        redirect_to('/dashboard/categories');
    }

    $now = gmdate('c');
    if ($catId > 0) {
        $own = $pdo->prepare('SELECT id FROM categories WHERE id = :id AND business_id = :bid LIMIT 1');
        $own->execute([':id' => $catId, ':bid' => $businessId]);
        if ($own->fetchColumn() === false) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', [
                'appName' => (string) $settings['app_name'], 'pageTitle' => 'Category not found',
                'errorCode' => '404', 'errorHeading' => 'Category not found',
                'errorMessage' => 'That category could not be found in your account.',
            ]);
            return;
        }
        $pdo->prepare('UPDATE categories SET name = :name, sort_order = :sort, updated_at = :now WHERE id = :id AND business_id = :bid')
            ->execute([':name' => $name, ':sort' => $sortOrder, ':now' => $now, ':id' => $catId, ':bid' => $businessId]);
    } else {
        $baseSlug = make_slug($name) ?: 'category';
        $slug = $baseSlug;
        $chk = $pdo->prepare('SELECT 1 FROM categories WHERE business_id = :bid AND slug = :slug LIMIT 1');
        for ($i = 2; $i <= 50; $i++) {
            $chk->execute([':bid' => $businessId, ':slug' => $slug]);
            if ($chk->fetchColumn() === false) {
                break;
            }
            $slug = $baseSlug . '-' . $i;
        }
        $pdo->prepare(
            'INSERT INTO categories (business_id, name, slug, sort_order, created_at, updated_at)
             VALUES (:bid, :name, :slug, :sort, :created_at, :updated_at)'
        )->execute([':bid' => $businessId, ':name' => $name, ':slug' => $slug, ':sort' => $sortOrder, ':created_at' => $now, ':updated_at' => $now]);
    }

    set_flash_message('success', 'Category saved.');
    redirect_to('/dashboard/categories');
};
