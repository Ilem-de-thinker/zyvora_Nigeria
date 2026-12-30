<?php
declare(strict_types=1);

/**
 * Purpose: Parse and preview an uploaded products CSV at POST /dashboard/products/import/preview with row-by-row errors.
 * Inputs: $_FILES['csv_file'], $_POST['csrf_token'].
 * Outputs: Stores valid preview rows in session scoped to business_id and renders dashboard/products_import_preview.php.
 * Security notes: CSRF check, require_merchant(), size cap (2 MB), CSV extension/MIME check, formula-prefix guarding.
 * Uses: require_merchant, verify_post_csrf, parse_products_csv, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    if ((string) $business['type'] !== 'store') {
        set_flash_message('error', 'Product CSV import is only available for Store accounts.');
        redirect_to('/dashboard');
    }

    $file = $_FILES['csv_file'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        set_flash_message('error', 'Please choose a valid CSV file to upload.');
        redirect_to('/dashboard/products');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        set_flash_message('error', 'CSV file must be between 1 byte and 2 MB.');
        redirect_to('/dashboard/products');
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file((string) $file['tmp_name']);
    $allowedMimes = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'text/x-comma-separated-values'];
    if ($ext !== 'csv' || !in_array($mime, $allowedMimes, true)) {
        set_flash_message('error', 'Please upload a plain .csv file.');
        redirect_to('/dashboard/products');
    }

    $parsed = parse_products_csv((string) $file['tmp_name'], 250);
    if ($parsed['header_error'] !== '') {
        set_flash_message('error', $parsed['header_error']);
        redirect_to('/dashboard/products');
    }

    $_SESSION['csv_import_preview'] = [
        'business_id' => (int) $business['id'],
        'created_at' => time(),
        'rows' => $parsed['valid_rows'],
    ];

    echo render_view((string) $settings['paths']['views'], 'dashboard/products_import_preview', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Preview CSV Import — ' . (string) $business['name'],
        'activeSection' => 'products',
        'user' => $user,
        'business' => $business,
        'parsed' => $parsed,
        'plan' => get_merchant_plan($settings, $pdo, (int) $business['id']),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
