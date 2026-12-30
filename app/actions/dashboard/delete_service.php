<?php
declare(strict_types=1);

/**
 * Purpose: Delete a Business service at POST /dashboard/services/delete.
 * Inputs: $_POST['id'], $_POST['csrf_token'].
 * Outputs: Deletes owned service (404 on foreign id) and redirects to /dashboard/services.
 * Security notes: CSRF check + strict business_id scoping returning HTTP 404 for another merchant's record.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $serviceId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT image_path FROM services WHERE id = :id AND business_id = :bid LIMIT 1');
    $stmt->execute([':id' => $serviceId, ':bid' => $businessId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'], 'pageTitle' => 'Service not found',
            'errorCode' => '404', 'errorHeading' => 'Service not found',
            'errorMessage' => 'That service could not be found in your account.',
        ]);
        return;
    }

    $pdo->prepare('DELETE FROM services WHERE id = :id AND business_id = :bid')->execute([':id' => $serviceId, ':bid' => $businessId]);
    $rel = (string) ($row['image_path'] ?? '');
    if (str_starts_with($rel, '/uploads/services/') && is_file((string) $settings['paths']['public'] . $rel)) {
        @unlink((string) $settings['paths']['public'] . $rel);
    }

    set_flash_message('success', 'Service deleted.');
    redirect_to('/dashboard/services');
};
