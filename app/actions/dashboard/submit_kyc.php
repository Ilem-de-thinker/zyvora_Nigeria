<?php
declare(strict_types=1);

/**
 * Purpose: Submit merchant KYC verification details and ID photo at POST /dashboard/settings/kyc.
 * Inputs: $_POST (document_type, id_number, csrf_token), $_FILES['document_photo'].
 * Outputs: Stores resized photo inside private storage/kyc/ (outside public/) and saves pending kyc_submissions row.
 * Security notes: CSRF check, allowlisted ID types, finfo MIME verification via resize_image(), private non-web storage.
 * Uses: require_merchant, verify_post_csrf, resize_image, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $docType = (string) ($_POST['document_type'] ?? '');
    $allowedTypes = ['nin', 'drivers_licence', 'voters_card', 'passport', 'cac'];
    $idNumber = mb_substr(trim((string) ($_POST['id_number'] ?? '')), 0, 60);

    if (!in_array($docType, $allowedTypes, true) || mb_strlen($idNumber) < 4) {
        set_flash_message('error', 'Please choose an ID type and enter a valid ID number.');
        redirect_to('/dashboard/settings');
    }

    if (empty($_FILES['document_photo']['tmp_name']) || (int) ($_FILES['document_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        set_flash_message('error', 'Please upload a clear photo of your ID document.');
        redirect_to('/dashboard/settings');
    }

    // Store KYC documents inside storage/kyc/ so they are never web-accessible from public/.
    $privateDir = (string) $settings['paths']['storage'] . '/kyc';
    $saved = resize_image(
        (string) $_FILES['document_photo']['tmp_name'],
        $privateDir,
        1400,
        (int) $settings['uploads']['max_bytes'],
        (array) $settings['uploads']['allowed_mimes']
    );
    if (!$saved['ok'] || $saved['filename'] === null) {
        set_flash_message('error', (string) ($saved['error'] ?? 'Could not save ID photo.'));
        redirect_to('/dashboard/settings');
    }

    $now = gmdate('c');
    $pdo->prepare(
        'INSERT INTO kyc_submissions (business_id, document_type, id_number, document_path, status, created_at, updated_at)
         VALUES (:bid, :type, :num, :path, :status, :created_at, :updated_at)'
    )->execute([
        ':bid' => (int) $business['id'], ':type' => $docType, ':num' => $idNumber,
        ':path' => 'kyc/' . $saved['filename'], ':status' => 'pending', ':created_at' => $now, ':updated_at' => $now,
    ]);

    set_flash_message('success', 'KYC submitted and pending review.');
    redirect_to('/dashboard/settings');
};
