<?php
declare(strict_types=1);

/**
 * Purpose: Delete a category at POST /dashboard/categories/delete.
 * Inputs: $_POST['id'], $_POST['csrf_token'].
 * Outputs: Deletes owned category (404 on foreign id) and redirects to /dashboard/categories.
 * Security notes: CSRF check + strict business_id scoping returning HTTP 404 for another merchant's record.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $catId = (int) ($_POST['id'] ?? 0);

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

    $pdo->prepare('DELETE FROM categories WHERE id = :id AND business_id = :bid')->execute([':id' => $catId, ':bid' => $businessId]);
    set_flash_message('success', 'Category deleted.');
    redirect_to('/dashboard/categories');
};
