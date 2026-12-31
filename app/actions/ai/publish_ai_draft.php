<?php
declare(strict_types=1);

/**
 * Purpose: Publish an approved AI draft into products or services at POST /dashboard/ai/drafts/publish, keeping uploaded images attached.
 * Inputs: $_POST (id, name, description, price_naira, category_name, csrf_token).
 * Outputs: Creates product/service + copies attached image records, marks draft published, redirects to /dashboard/ai/drafts.
 * Security notes: Guarded by require_merchant, CSRF, ownership check (404), plan limit check, prepared statements.
 * Uses: require_merchant, verify_post_csrf, check_plan_limit, parse_naira_to_kobo, make_slug.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $businessId = (int) $business['id'];
    $draftId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT id, item_type, name, description, suggested_price_kobo, category_name, images_json
         FROM ai_drafts WHERE id = :id AND business_id = :bid AND status = 'pending' LIMIT 1"
    );
    $stmt->execute([':id' => $draftId, ':bid' => $businessId]);
    $draft = $stmt->fetch();

    if (!is_array($draft)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Draft not found']);
        return;
    }

    $itemType = (string) $draft['item_type'];
    $resource = $itemType === 'service' ? 'services' : 'products';
    $limit = check_plan_limit($settings, $pdo, $businessId, $resource, 1);
    if (!$limit['ok']) {
        set_flash_message('warning', $limit['message']);
        redirect_to('/dashboard/ai/drafts');
    }

    $name = mb_substr(trim((string) ($_POST['name'] ?? $draft['name'])), 0, 120);
    $description = mb_substr(trim((string) ($_POST['description'] ?? $draft['description'])), 0, 3000);
    $priceKobo = parse_naira_to_kobo((string) ($_POST['price_naira'] ?? ''));
    if ($priceKobo === null || $priceKobo < 0) {
        $priceKobo = (int) $draft['suggested_price_kobo'];
    }
    $categoryName = mb_substr(trim((string) ($_POST['category_name'] ?? $draft['category_name'])), 0, 60);
    if ($name === '') {
        set_flash_message('error', 'Draft name is required.');
        redirect_to('/dashboard/ai/drafts');
    }

    $slug = make_slug($name) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    $now = gmdate('c');
    $imgs = json_decode((string) $draft['images_json'], true);
    $imgs = is_array($imgs) ? array_values($imgs) : [];
    $uploadsRoot = rtrim((string) $settings['paths']['uploads'], '/');

    if ($itemType === 'product') {
        $categoryId = null;
        if ($categoryName !== '') {
            $cStmt = $pdo->prepare('SELECT id FROM categories WHERE business_id = :bid AND LOWER(name) = LOWER(:name) LIMIT 1');
            $cStmt->execute([':bid' => $businessId, ':name' => $categoryName]);
            $foundCat = $cStmt->fetchColumn();
            if ($foundCat !== false) {
                $categoryId = (int) $foundCat;
            } else {
                $pdo->prepare('INSERT INTO categories (business_id, name, slug, sort_order, created_at, updated_at) VALUES (:bid, :name, :slug, 0, :created_at, :updated_at)')
                    ->execute([':bid' => $businessId, ':name' => $categoryName, ':slug' => make_slug($categoryName), ':created_at' => $now, ':updated_at' => $now]);
                $categoryId = (int) $pdo->lastInsertId();
            }
        }

        $pdo->prepare(
            'INSERT INTO products (business_id, category_id, name, slug, description, price_kobo, is_available, is_featured, sort_order, created_at, updated_at)
             VALUES (:bid, :cid, :name, :slug, :desc, :price, 1, 0, 0, :created_at, :updated_at)'
        )->execute([
            ':bid' => $businessId, ':cid' => $categoryId, ':name' => $name,
            ':slug' => $slug, ':desc' => $description, ':price' => $priceKobo, ':created_at' => $now, ':updated_at' => $now,
        ]);
        $productId = (int) $pdo->lastInsertId();

        @mkdir($uploadsRoot . '/products', 0755, true);
        foreach ($imgs as $idx => $rel) {
            $src = $uploadsRoot . '/ai_tmp/' . basename((string) $rel);
            if (!is_file($src)) {
                continue;
            }
            $newFile = bin2hex(random_bytes(10)) . '.' . strtolower(pathinfo($src, PATHINFO_EXTENSION) ?: 'jpg');
            if (@rename($src, $uploadsRoot . '/products/' . $newFile)) {
                $pdo->prepare(
                    'INSERT INTO product_images (product_id, business_id, image_path, sort_order, created_at)
                     VALUES (:pid, :bid, :path, :sort, :now)'
                )->execute([':pid' => $productId, ':bid' => $businessId, ':path' => '/uploads/products/' . $newFile, ':sort' => $idx, ':now' => $now]);
            }
        }
    } else {
        $serviceImgPath = null;
        if (!empty($imgs[0])) {
            $src = $uploadsRoot . '/ai_tmp/' . basename((string) $imgs[0]);
            if (is_file($src)) {
                @mkdir($uploadsRoot . '/services', 0755, true);
                $newFile = bin2hex(random_bytes(10)) . '.' . strtolower(pathinfo($src, PATHINFO_EXTENSION) ?: 'jpg');
                if (@rename($src, $uploadsRoot . '/services/' . $newFile)) {
                    $serviceImgPath = '/uploads/services/' . $newFile;
                }
            }
        }

        $pdo->prepare(
            'INSERT INTO services (business_id, name, slug, description, price_kobo, price_label, image_path, is_featured, is_active, sort_order, created_at, updated_at)
             VALUES (:bid, :name, :slug, :desc, :price, :label, :img, 0, 1, 0, :created_at, :updated_at)'
        )->execute([
            ':bid' => $businessId, ':name' => $name, ':slug' => $slug, ':desc' => $description,
            ':price' => $priceKobo > 0 ? $priceKobo : null,
            ':label' => $priceKobo > 0 ? null : 'Ask for a quote',
            ':img' => $serviceImgPath, ':created_at' => $now, ':updated_at' => $now,
        ]);
    }

    $pdo->prepare("UPDATE ai_drafts SET status = 'published', updated_at = :now WHERE id = :id AND business_id = :bid")
        ->execute([':now' => $now, ':id' => $draftId, ':bid' => $businessId]);

    set_flash_message('success', ucfirst($itemType) . ' published with attached images.');
    redirect_to('/dashboard/ai/drafts');
};
