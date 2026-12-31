<?php
declare(strict_types=1);

/**
 * Purpose: Apply merchant-approved AI category regrouping at POST /dashboard/ai/categories/apply.
 * Inputs: $_POST (job_id, csrf_token).
 * Outputs: Creates/reuses categories and updates product.category_id strictly within business_id.
 * Security notes: Guarded by require_merchant('store'), CSRF, ownership checks on job and every product ID.
 * Uses: require_merchant, verify_post_csrf, make_slug, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);

    $businessId = (int) $business['id'];
    $jobId = (int) ($_POST['job_id'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT id, result_text FROM ai_jobs
         WHERE id = :id AND business_id = :bid AND job_type = 'auto_categories' AND status = 'completed' LIMIT 1"
    );
    $stmt->execute([':id' => $jobId, ':bid' => $businessId]);
    $job = $stmt->fetch();
    if (!is_array($job)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Suggestion not found']);
        return;
    }

    $decoded = json_decode((string) ($job['result_text'] ?? '{}'), true);
    $groups = is_array($decoded['categories'] ?? null) ? $decoded['categories'] : [];
    $now = gmdate('c');
    $updatedProducts = 0;

    $findCat = $pdo->prepare('SELECT id FROM categories WHERE business_id = :bid AND LOWER(name) = LOWER(:name) LIMIT 1');
    $insCat = $pdo->prepare('INSERT INTO categories (business_id, name, slug, sort_order, created_at, updated_at) VALUES (:bid, :name, :slug, :sort, :created_at, :updated_at)');
    $updProd = $pdo->prepare('UPDATE products SET category_id = :cid, updated_at = :now WHERE id = :pid AND business_id = :bid');

    foreach ($groups as $idx => $group) {
        $name = mb_substr(trim((string) ($group['name'] ?? '')), 0, 60);
        if ($name === '') {
            continue;
        }
        $findCat->execute([':bid' => $businessId, ':name' => $name]);
        $catId = $findCat->fetchColumn();
        if ($catId === false) {
            $insCat->execute([':bid' => $businessId, ':name' => $name, ':slug' => make_slug($name), ':sort' => $idx, ':created_at' => $now, ':updated_at' => $now]);
            $catId = (int) $pdo->lastInsertId();
        } else {
            $catId = (int) $catId;
        }

        foreach ($group['product_ids'] ?? [] as $pid) {
            $updProd->execute([':cid' => $catId, ':now' => $now, ':pid' => (int) $pid, ':bid' => $businessId]);
            $updatedProducts += $updProd->rowCount();
        }
    }

    set_flash_message('success', 'Applied suggested categories to ' . $updatedProducts . ' product(s).');
    redirect_to('/dashboard/categories');
};
