<?php
declare(strict_types=1);

/**
 * Purpose: Reorder (up/down) or delete a single product image via JSON POST /dashboard/products/images/reorder.
 * Inputs: $_POST (csrf_token, product_id, image_id, image_action: 'up'|'down'|'delete').
 * Outputs: JSON {ok: true, images: [...]} or HTTP 404 for another merchant's product/image.
 * Security notes: CSRF check + strict business_id ownership check on both product and image.
 * Uses: require_merchant, verify_csrf_token, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Security check failed.'], 403);
    }

    $businessId = (int) $business['id'];
    $productId = (int) ($_POST['product_id'] ?? 0);
    $imageId = (int) ($_POST['image_id'] ?? 0);
    $action = (string) ($_POST['image_action'] ?? '');

    $own = $pdo->prepare('SELECT id, image_path FROM product_images WHERE id = :id AND product_id = :pid AND business_id = :bid LIMIT 1');
    $own->execute([':id' => $imageId, ':pid' => $productId, ':bid' => $businessId]);
    $target = $own->fetch();
    if (!is_array($target)) {
        json_response(['ok' => false, 'error' => 'Image not found.'], 404);
    }

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM product_images WHERE id = :id AND business_id = :bid')->execute([':id' => $imageId, ':bid' => $businessId]);
        $rel = (string) $target['image_path'];
        if (str_starts_with($rel, '/uploads/products/') && is_file((string) $settings['paths']['public'] . $rel)) {
            @unlink((string) $settings['paths']['public'] . $rel);
        }
    } elseif ($action === 'up' || $action === 'down') {
        $allStmt = $pdo->prepare('SELECT id FROM product_images WHERE product_id = :pid AND business_id = :bid ORDER BY sort_order ASC, id ASC');
        $allStmt->execute([':pid' => $productId, ':bid' => $businessId]);
        $ids = array_map('intval', $allStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $pos = array_search($imageId, $ids, true);
        if ($pos !== false) {
            $swap = $action === 'up' ? $pos - 1 : $pos + 1;
            if ($swap >= 0 && $swap < count($ids)) {
                [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
                $upd = $pdo->prepare('UPDATE product_images SET sort_order = :sort WHERE id = :id AND business_id = :bid');
                foreach ($ids as $order => $idVal) {
                    $upd->execute([':sort' => $order + 1, ':id' => $idVal, ':bid' => $businessId]);
                }
            }
        }
    }

    $fresh = $pdo->prepare('SELECT id, image_path, sort_order FROM product_images WHERE product_id = :pid AND business_id = :bid ORDER BY sort_order ASC, id ASC');
    $fresh->execute([':pid' => $productId, ':bid' => $businessId]);
    json_response(['ok' => true, 'images' => $fresh->fetchAll() ?: []]);
};
