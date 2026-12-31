<?php
declare(strict_types=1);

/**
 * Purpose: Confirm and insert previously previewed CSV product rows at POST /dashboard/products/import/confirm.
 * Inputs: $_POST['csrf_token'], $_SESSION['csv_import_preview'].
 * Outputs: Creates valid products (and missing categories) inside a SQLite transaction respecting plan limits.
 * Security notes: CSRF check, require_merchant(), business_id ownership check on session payload, prepared statements only.
 * Uses: require_merchant, verify_post_csrf, get_merchant_plan, make_slug.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $businessId = (int) $business['id'];
    $preview = $_SESSION['csv_import_preview'] ?? null;
    unset($_SESSION['csv_import_preview']);

    if (
        !is_array($preview)
        || (int) ($preview['business_id'] ?? 0) !== $businessId
        || (time() - (int) ($preview['created_at'] ?? 0)) > 1800
        || empty($preview['rows'])
    ) {
        set_flash_message('error', 'Import preview expired or empty. Please upload your CSV again.');
        redirect_to('/dashboard/products');
    }

    $plan = get_merchant_plan($settings, $pdo, $businessId);
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE business_id = :bid');
    $countStmt->execute([':bid' => $businessId]);
    $currentCount = (int) $countStmt->fetchColumn();
    $remaining = max(0, (int) $plan['max_items'] - $currentCount);

    if ($remaining <= 0) {
        set_flash_message('error', 'You have reached the product limit for your ' . (string) $plan['name'] . ' plan.');
        redirect_to('/dashboard/products');
    }

    $rows = array_slice((array) $preview['rows'], 0, $remaining);
    $now = gmdate('c');
    $catFind = $pdo->prepare('SELECT id FROM categories WHERE business_id = :bid AND lower(name) = lower(:name) LIMIT 1');
    $catIns = $pdo->prepare('INSERT INTO categories (business_id, name, slug, sort_order, created_at, updated_at) VALUES (:bid, :name, :slug, 0, :created_at, :updated_at)');
    $slugCheck = $pdo->prepare('SELECT COUNT(*) FROM products WHERE business_id = :bid AND slug = :slug');
    $prodIns = $pdo->prepare(
        'INSERT INTO products (business_id, category_id, name, slug, description, price_kobo, compare_at_kobo, is_available, is_featured, variants_text, stock_qty, created_at, updated_at)
         VALUES (:bid, :cid, :name, :slug, :desc, :price, :compare, :avail, :feat, :variants, :stock, :created_at, :updated_at)'
    );

    $imported = 0;
    $pdo->beginTransaction();
    try {
        foreach ($rows as $row) {
            $categoryId = null;
            $catName = trim((string) ($row['category'] ?? ''));
            if ($catName !== '') {
                $catFind->execute([':bid' => $businessId, ':name' => $catName]);
                $cid = $catFind->fetchColumn();
                if ($cid !== false) {
                    $categoryId = (int) $cid;
                } else {
                    $catSlug = make_slug($catName)['slug'] ?: 'category-' . bin2hex(random_bytes(2));
                    $catIns->execute([':bid' => $businessId, ':name' => $catName, ':slug' => $catSlug . '-' . random_int(10, 99), ':created_at' => $now, ':updated_at' => $now]);
                    $categoryId = (int) $pdo->lastInsertId();
                }
            }

            $baseSlug = make_slug(ltrim((string) $row['name'], "'"))['slug'] ?: 'product';
            $slug = $baseSlug;
            $slugCheck->execute([':bid' => $businessId, ':slug' => $slug]);
            if ((int) $slugCheck->fetchColumn() > 0) {
                $slug = $baseSlug . '-' . bin2hex(random_bytes(2));
            }

            $prodIns->execute([
                ':bid' => $businessId,
                ':cid' => $categoryId,
                ':name' => (string) $row['name'],
                ':slug' => $slug,
                ':desc' => (string) ($row['description'] ?? ''),
                ':price' => (int) $row['price_kobo'],
                ':compare' => $row['compare_at_kobo'] !== null ? (int) $row['compare_at_kobo'] : null,
                ':avail' => (int) ($row['is_available'] ?? 1),
                ':feat' => (int) ($row['is_featured'] ?? 0),
                ':variants' => (string) ($row['variants_text'] ?? ''),
                ':stock' => $row['stock_qty'] !== null ? (int) $row['stock_qty'] : null,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            $imported++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash_message('error', 'Could not complete CSV import. Please try again.');
        redirect_to('/dashboard/products');
    }

    $msg = 'Imported ' . $imported . ' product' . ($imported === 1 ? '' : 's') . '.';
    if (count((array) $preview['rows']) > $remaining) {
        $msg .= ' Remaining rows were skipped due to your ' . (string) $plan['name'] . ' plan limit.';
    }
    set_flash_message('success', $msg);
    redirect_to('/dashboard/products');
};
