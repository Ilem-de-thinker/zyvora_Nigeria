<?php
declare(strict_types=1);

/**
 * Purpose: Validate, privately store, and safely locate support/dispute/report attachments outside public/.
 * Inputs: $file ($_FILES entry), $settings (array).
 * Outputs: Random stored filename metadata in data/support/ or explicit rejection error.
 * Security notes: Enforces max 5 MB, finfo MIME + magic bytes (JPG, PNG, PDF ONLY — blocks PHP/HTML disguised as images),
 *                 cryptographically random filenames, chmod 0600, and strict path confinement inside data/support/.
 */

/**
 * Validate and store one uploaded support attachment inside data/support/.
 *
 * @param array<string, mixed> $file Single $_FILES element.
 * @param array<string, mixed> $settings App settings array.
 * @return array{ok: bool, filename: ?string, original_name: ?string, mime: ?string, size: int, error: ?string}
 */
function support_store_attachment(array $file, array $settings): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'No file uploaded.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Could not upload that file. Please try again.'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_file($tmp)) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Uploaded file could not be read.'];
    }

    $maxBytes = (int) ($settings['support']['max_attachment_bytes'] ?? (5 * 1024 * 1024));
    $size = (int) ($file['size'] ?? filesize($tmp));
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Attachment must be smaller than 5 MB.'];
    }

    // Verify genuine magic bytes AND finfo MIME type together.
    $fh = fopen($tmp, 'rb');
    $header = $fh !== false ? (string) fread($fh, 16) : '';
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
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Only genuine JPG, PNG, or PDF attachments are accepted.'];
    }

    // Secondary safeguard: reject files containing obvious PHP open tags in head.
    if (stripos($header, '<?php') !== false || stripos($header, '<?=') !== false) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Invalid file content detected.'];
    }

    $targetDir = (string) ($settings['paths']['support'] ?? dirname(__DIR__, 3) . '/data/support');
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0700, true);
    }
    $realDir = realpath($targetDir);
    if ($realDir === false) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Private attachment storage is unavailable.'];
    }

    $stored = 'att_' . bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $realDir . DIRECTORY_SEPARATOR . $stored;
    if (!str_starts_with($dest, $realDir . DIRECTORY_SEPARATOR)) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Invalid storage path.'];
    }

    $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
    if (!$moved) {
        return ['ok' => false, 'filename' => null, 'original_name' => null, 'mime' => null, 'size' => 0, 'error' => 'Could not store attachment safely.'];
    }
    @chmod($dest, 0600);

    $orig = preg_replace('/[^\w.\- ()]/u', '_', basename((string) ($file['name'] ?? 'attachment.' . $ext))) ?: ('attachment.' . $ext);

    return [
        'ok' => true,
        'filename' => $stored,
        'original_name' => mb_substr($orig, 0, 120),
        'mime' => $mime,
        'size' => $size,
        'error' => null,
    ];
}

/**
 * Resolve a stored attachment path strictly confined within data/support/.
 *
 * @param array<string, mixed> $settings App settings array.
 * @param string $storedFilename Stored basename.
 * @return string|null Absolute readable file path or null.
 */
function support_resolve_attachment_path(array $settings, string $storedFilename): ?string
{
    $baseDir = realpath((string) ($settings['paths']['support'] ?? dirname(__DIR__, 3) . '/data/support'));
    if ($baseDir === false) {
        return null;
    }
    $full = realpath($baseDir . DIRECTORY_SEPARATOR . basename($storedFilename));
    if ($full === false || !str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }
    return $full;
}
