<?php
declare(strict_types=1);

/**
 * Purpose: Delete a Store product and its image files at POST /dashboard/products/delete.
 * Inputs: $_POST['id'], $_POST['csrf_token'].
 * Outputs: Deletes owned product (404 if foreign or missing) and redirects to /dashboard/products.
 * Security notes: CSRF check + strict business_id ownership check returning HTTP 404 for another merchant's product.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $productId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
    $stmt->execute([':id' => $productId, ':bid' => $businessId]);
    if ($stmt->fetchColumn() === false) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'], 'pageTitle' => 'Product not found',
            'errorCode' => '404', 'errorHeading' => 'Product not found',
            'errorMessage' => 'That product could not be found in your store.',
        ]);
        return;
    }

    $imgStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = :pid AND business_id = :bid');
    $imgStmt->execute([':pid' => $productId, ':bid' => $businessId]);
    $paths = $imgStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $del = $pdo->prepare('DELETE FROM products WHERE id = :id AND business_id = :bid');
    $del->execute([':id' => $productId, ':bid' => $businessId]);

    $publicDir = (string) $settings['paths']['public'];
    foreach ($paths as $rel) {
        if (is_string($rel) && str_starts_with($rel, '/uploads/products/')) {
            $full = $publicDir . $rel;
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    set_flash_message('success', 'Product deleted.');
    redirect_to('/dashboard/products');
};
