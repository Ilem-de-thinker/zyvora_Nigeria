<?php
declare(strict_types=1);

/**
 * Purpose: Update an enquiry's status (new, contacted, closed) at POST /dashboard/enquiries/status.
 * Inputs: $_POST (id, status, csrf_token).
 * Outputs: Updates owned enquiry (404 on foreign id) and redirects to /dashboard/enquiries.
 * Security notes: CSRF check, strict status allowlist, business_id ownership check returning HTTP 404.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $id = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');

    if (!in_array($status, ['new', 'contacted', 'closed'], true)) {
        set_flash_message('error', 'Invalid status selected.');
        redirect_to('/dashboard/enquiries');
    }

    $own = $pdo->prepare('SELECT id FROM enquiries WHERE id = :id AND business_id = :bid LIMIT 1');
    $own->execute([':id' => $id, ':bid' => $businessId]);
    if ($own->fetchColumn() === false) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'], 'pageTitle' => 'Enquiry not found',
            'errorCode' => '404', 'errorHeading' => 'Enquiry not found',
            'errorMessage' => 'That enquiry could not be found in your inbox.',
        ]);
        return;
    }

    $pdo->prepare('UPDATE enquiries SET status = :status WHERE id = :id AND business_id = :bid')
        ->execute([':status' => $status, ':id' => $id, ':bid' => $businessId]);

    set_flash_message('success', 'Enquiry status updated.');
    redirect_to('/dashboard/enquiries');
};
