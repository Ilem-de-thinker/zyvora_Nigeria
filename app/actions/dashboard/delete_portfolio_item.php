<?php
declare(strict_types=1);

/**
 * Purpose: Delete a portfolio item at POST /dashboard/portfolio/delete.
 * Inputs: $_POST['id'], $_POST['csrf_token'].
 * Outputs: Deletes owned record (404 on foreign id) and removes uploaded image file.
 * Security notes: CSRF check + strict business_id ownership check returning HTTP 404.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $itemId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT image_path FROM portfolio_items WHERE id = :id AND business_id = :bid LIMIT 1');
    $stmt->execute([':id' => $itemId, ':bid' => $businessId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'], 'pageTitle' => 'Item not found',
            'errorCode' => '404', 'errorHeading' => 'Portfolio item not found',
            'errorMessage' => 'That portfolio item could not be found in your account.',
        ]);
        return;
    }

    $pdo->prepare('DELETE FROM portfolio_items WHERE id = :id AND business_id = :bid')->execute([':id' => $itemId, ':bid' => $businessId]);
    $rel = (string) ($row['image_path'] ?? '');
    if (str_starts_with($rel, '/uploads/portfolio/') && is_file((string) $settings['paths']['public'] . $rel)) {
        @unlink((string) $settings['paths']['public'] . $rel);
    }

    set_flash_message('success', 'Portfolio item deleted.');
    redirect_to('/dashboard/portfolio');
};
