<?php
declare(strict_types=1);

/**
 * Purpose: Validate, resize, and store an uploaded image for the Page editor at POST /dashboard/page/upload.
 * Inputs: Multipart POST with csrf_token and image file field.
 * Outputs: JSON {ok, path} where path is /uploads/page/{random}.{ext}.
 * Security notes: Guarded by require_merchant(), CSRF verified, magic-byte MIME check and random filename via resize_image().
 * Uses: require_merchant, verify_csrf_token, resize_image, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    require_merchant($pdo);

    $csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Your session expired. Refresh and try again.'], 403);
        return;
    }

    if (empty($_FILES['image']) || !is_array($_FILES['image']) || (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_response(['ok' => false, 'error' => 'Please choose a valid JPEG, PNG, or WebP image.'], 422);
        return;
    }

    $tmpPath = (string) ($_FILES['image']['tmp_name'] ?? '');
    $targetDir = (string) $settings['paths']['root'] . '/public/uploads/page';
    $result = resize_image($tmpPath, $targetDir, 1600, 5242880);

    if (!$result['ok'] || $result['filename'] === null) {
        json_response(['ok' => false, 'error' => (string) ($result['error'] ?? 'Could not process image.')], 422);
        return;
    }

    json_response([
        'ok' => true,
        'path' => '/uploads/page/' . $result['filename'],
    ]);
};
