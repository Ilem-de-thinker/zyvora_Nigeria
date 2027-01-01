<?php
declare(strict_types=1);

/**
 * Purpose: Create or update a Store product and upload up to 6 resized images at POST /dashboard/products/save.
 * Inputs: $_POST (id, name, price_naira, compare_at_naira, description, category_id, variants_text, is_available, is_featured), $_FILES['images'].
 * Outputs: Saves product scoped to business_id, resizes images via GD, redirects to /dashboard/products (or 404 on foreign id).
 * Security notes: CSRF check, strict ownership check returning 404, integer kobo parsing, plan limit enforcement, finfo MIME resize.
 * Uses: require_merchant, verify_post_csrf, check_plan_limit, parse_naira_to_kobo, make_slug, resize_image, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $productId = (int) ($_POST['id'] ?? 0);

    // Ownership check on edits: return HTTP 404 if the product ID does not belong to this merchant.
    if ($productId > 0) {
        $own = $pdo->prepare('SELECT id, slug FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
        $own->execute([':id' => $productId, ':bid' => $businessId]);
        $existing = $own->fetch();
        if (!is_array($existing)) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', [
                'appName' => (string) $settings['app_name'], 'pageTitle' => 'Product not found',
                'errorCode' => '404', 'errorHeading' => 'Product not found',
                'errorMessage' => 'That product could not be found in your store.',
            ]);
            return;
        }
    } else {
        $limit = check_plan_limit($settings, $pdo, $businessId, 'products', 1);
        if (!$limit['ok']) {
            set_flash_message('warning', $limit['message']);
            redirect_to('/dashboard/products');
        }
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $priceKobo = parse_naira_to_kobo((string) ($_POST['price_naira'] ?? ''));
    $compareKobo = parse_naira_to_kobo((string) ($_POST['compare_at_naira'] ?? ''));
    if (mb_strlen($name) < 2 || $priceKobo === null) {
        set_flash_message('error', 'Please enter a product name and a valid price in naira.');
        redirect_to('/dashboard/products');
    }

    $categoryId = (int) ($_POST['category_id'] ?? 0);
    if ($categoryId > 0) {
        $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id AND business_id = :bid LIMIT 1');
        $catCheck->execute([':id' => $categoryId, ':bid' => $businessId]);
        if ($catCheck->fetchColumn() === false) {
            $categoryId = 0;
        }
    }

    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000);
    $variantsText = mb_substr(trim((string) ($_POST['variants_text'] ?? '')), 0, 250);
    $isAvailable = !empty($_POST['is_available']) ? 1 : 0;
    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
    $rawStock = trim((string) ($_POST['stock_qty'] ?? ''));
    $stockQty = ($rawStock !== '' && ctype_digit($rawStock)) ? max(0, min(100000, (int) $rawStock)) : null;
    if ($stockQty === 0) {
        $isAvailable = 0;
    }
    $now = gmdate('c');

    if ($productId > 0) {
        $upd = $pdo->prepare(
            'UPDATE products
             SET category_id = :cat, name = :name, description = :desc, price_kobo = :price,
                 compare_at_kobo = :compare, variants_text = :variants, stock_qty = :stock,
                 is_available = :avail, is_featured = :feat, updated_at = :now
             WHERE id = :id AND business_id = :bid'
        );
        $upd->execute([
            ':cat' => $categoryId > 0 ? $categoryId : null, ':name' => $name, ':desc' => $description,
            ':price' => $priceKobo, ':compare' => $compareKobo, ':variants' => $variantsText !== '' ? $variantsText : null,
            ':stock' => $stockQty, ':avail' => $isAvailable, ':feat' => $isFeatured, ':now' => $now,
            ':id' => $productId, ':bid' => $businessId,
        ]);
    } else {
        $baseSlug = make_slug($name) ?: 'product';
        $slug = $baseSlug;
        $checkSlug = $pdo->prepare('SELECT 1 FROM products WHERE business_id = :bid AND slug = :slug LIMIT 1');
        for ($i = 2; $i <= 50; $i++) {
            $checkSlug->execute([':bid' => $businessId, ':slug' => $slug]);
            if ($checkSlug->fetchColumn() === false) {
                break;
            }
            $slug = $baseSlug . '-' . $i;
        }
        $ins = $pdo->prepare(
            'INSERT INTO products (business_id, category_id, name, slug, description, price_kobo, compare_at_kobo, variants_text, stock_qty, is_available, is_featured, sort_order, created_at, updated_at)
             VALUES (:bid, :cat, :name, :slug, :desc, :price, :compare, :variants, :stock, :avail, :feat, 0, :created_at, :updated_at)'
        );
        $ins->execute([
            ':bid' => $businessId, ':cat' => $categoryId > 0 ? $categoryId : null, ':name' => $name,
            ':slug' => $slug, ':desc' => $description, ':price' => $priceKobo, ':compare' => $compareKobo,
            ':variants' => $variantsText !== '' ? $variantsText : null, ':stock' => $stockQty,
            ':avail' => $isAvailable, ':feat' => $isFeatured, ':created_at' => $now, ':updated_at' => $now,
        ]);
        $productId = (int) $pdo->lastInsertId();

        if ($variantsText !== '') {
            $parsedOpts = array_values(array_unique(array_filter(array_map(
                static fn(string $s): string => mb_substr(trim($s), 0, 80),
                preg_split('/[,\r\n]+/', $variantsText) ?: []
            ), static fn(string $s): bool => $s !== '')));
            if ($parsedOpts !== []) {
                $vIns = $pdo->prepare(
                    'INSERT INTO product_variants (business_id, product_id, name, price_delta_kobo, stock_qty, is_active, sort_order, created_at, updated_at)
                     VALUES (:bid, :pid, :name, 0, :stock, 1, :sort, :created_at, :updated_at)'
                );
                foreach (array_slice($parsedOpts, 0, 20) as $vIdx => $optName) {
                    $vIns->execute([
                        ':bid' => $businessId, ':pid' => $productId, ':name' => $optName,
                        ':stock' => $stockQty, ':sort' => $vIdx + 1, ':created_at' => $now, ':updated_at' => $now,
                    ]);
                }
            }
        }
    }

    // Handle uploaded images strictly up to the plan's max_images limit (6 per product).
    if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
        $targetDir = (string) $settings['paths']['uploads'] . '/products';
        $maxBytes = (int) $settings['uploads']['max_bytes'];
        $allowed = (array) $settings['uploads']['allowed_mimes'];
        $sortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM product_images WHERE product_id = :pid AND business_id = :bid');
        $sortStmt->execute([':pid' => $productId, ':bid' => $businessId]);
        $nextSort = (int) $sortStmt->fetchColumn();
        $imgIns = $pdo->prepare(
            'INSERT INTO product_images (business_id, product_id, image_path, alt_text, sort_order, created_at)
             VALUES (:bid, :pid, :path, :alt, :sort, :now)'
        );
        $skippedForLimit = false;
        foreach ($_FILES['images']['name'] as $idx => $unused) {
            if ((int) ($_FILES['images']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            if (!check_plan_limit($settings, $pdo, $businessId, 'product_images', 1, $productId)['ok']) {
                $skippedForLimit = true;
                break;
            }
            $tmp = (string) ($_FILES['images']['tmp_name'][$idx] ?? '');
            $saved = resize_image($tmp, $targetDir, 1200, $maxBytes, $allowed);
            if ($saved['ok'] && $saved['filename'] !== null) {
                $nextSort++;
                $imgIns->execute([
                    ':bid' => $businessId, ':pid' => $productId, ':path' => '/uploads/products/' . $saved['filename'],
                    ':alt' => $name, ':sort' => $nextSort, ':now' => $now,
                ]);
            } elseif (!empty($saved['error'])) {
                set_flash_message('warning', 'Image upload failed: ' . (string) $saved['error']);
            }
        }
        if ($skippedForLimit) {
            set_flash_message('warning', 'Product saved. Maximum of 6 images per product reached.');
            redirect_to('/dashboard/products');
        }
    }

    set_flash_message('success', 'Product saved.');
    redirect_to('/dashboard/products');
};
