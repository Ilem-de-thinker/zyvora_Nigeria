<?php
declare(strict_types=1);

/**
 * Purpose: Validate and privately store uploaded KYC documents (JPG, PNG, PDF only) inside data/kyc/.
 * Inputs: $file ($_FILES entry), $settings (array), $kind ('nin'|'selfie'|'cac').
 * Outputs: ['ok' => bool, 'filename' => ?string, 'error' => ?string].
 * Security notes: Validates upload error, max size (5 MB), finfo MIME + magic bytes signature,
 *                 generates cryptographically random filename, and confines write strictly inside data/kyc/.
 */

/**
 * Store one validated KYC document outside public/ inside data/kyc/.
 *
 * @param array<string, mixed> $file One element from $_FILES.
 * @param array<string, mixed> $settings App settings array.
 * @param string $kind Logical document slot ('nin', 'selfie', 'cac').
 * @return array{ok: bool, filename: ?string, error: ?string}
 */
function kyc_store_document(array $file, array $settings, string $kind): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Please choose a valid file to upload.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_file($tmp)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Uploaded file could not be read.'];
    }

    $maxBytes = (int) ($settings['kyc']['max_bytes'] ?? (5 * 1024 * 1024));
    $size = (int) ($file['size'] ?? filesize($tmp));
    if ($size <= 0 || $size > $maxBytes) {
        $maxMb = round($maxBytes / (1024 * 1024));
        return ['ok' => false, 'filename' => null, 'error' => "File must be smaller than {$maxMb} MB."];
    }

    // Read magic bytes and confirm both finfo MIME and binary header match allowed types.
    $fh = fopen($tmp, 'rb');
    $header = $fh !== false ? (string) fread($fh, 12) : '';
    if ($fh !== false) {
        fclose($fh);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($tmp) ?: '');

    $ext = null;
    if ($mime === 'image/jpeg' && str_starts_with($header, "\xFF\xD8\xFF")) {
        $ext = 'jpg';
    } elseif ($mime === 'image/png' && str_starts_with($header, "\x89PNG\r\n\x1A\n")) {
        $ext = 'png';
    } elseif ($mime === 'application/pdf' && str_starts_with($header, '%PDF-')) {
        $ext = 'pdf';
    }

    if ($ext === null) {
        return ['ok' => false, 'filename' => null, 'error' => 'Only genuine JPG, PNG, or PDF files are accepted.'];
    }

    $safeKind = in_array($kind, ['nin', 'selfie', 'cac'], true) ? $kind : 'doc';
    $targetDir = (string) ($settings['paths']['kyc'] ?? dirname(__DIR__, 3) . '/data/kyc');
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0700, true);
    }
    $realDir = realpath($targetDir);
    if ($realDir === false) {
        return ['ok' => false, 'filename' => null, 'error' => 'Private KYC storage is unavailable.'];
    }

    $filename = $safeKind . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $realDir . DIRECTORY_SEPARATOR . $filename;
    if (!str_starts_with($dest, $realDir . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Invalid destination path.'];
    }

    $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
    if (!$moved) {
        return ['ok' => false, 'filename' => null, 'error' => 'Could not save uploaded document safely.'];
    }
    @chmod($dest, 0600);

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Safely delete a previously stored KYC document file inside data/kyc/.
 *
 * @param array<string, mixed> $settings App settings array.
 * @param string|null $filename Stored random filename.
 * @return void
 */
function kyc_delete_document(array $settings, ?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }
    $baseDir = realpath((string) ($settings['paths']['kyc'] ?? dirname(__DIR__, 3) . '/data/kyc'));
    if ($baseDir === false) {
        return;
    }
    $full = realpath($baseDir . DIRECTORY_SEPARATOR . basename($filename));
    if ($full !== false && str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}
