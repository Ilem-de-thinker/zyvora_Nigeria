<?php
declare(strict_types=1);

/**
 * Purpose: Validate, resize, and save an uploaded image under a random filename using Intervention Image (GD).
 * Inputs: $sourcePath (string), $targetDir (string), $maxWidth (int), $maxBytes (int), $allowedMimes (array).
 * Outputs: Array with 'ok' (bool), 'filename' (string|null), 'error' (string|null).
 * Security notes: Checks real MIME type via finfo, rejects oversized files, never trusts client filenames, re-encodes image.
 * Uses: vendor/autoload.php (intervention/image with GD driver).
 */

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Verify real image MIME type, resize proportionally, and write to disk under a random name.
 *
 * @param string $sourcePath Temporary uploaded file path.
 * @param string $targetDir Absolute destination directory inside public/uploads/.
 * @param int $maxWidth Maximum image width in pixels (default 1200).
 * @param int $maxBytes Maximum allowed file size in bytes (default 5 MB).
 * @param array<string, string> $allowedMimes Map of allowed MIME type => safe file extension.
 * @return array{ok: bool, filename: string|null, error: string|null}
 */
function resize_image(
    string $sourcePath,
    string $targetDir,
    int $maxWidth = 1200,
    int $maxBytes = 5242880,
    array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ]
): array {
    if (!is_file($sourcePath) || !is_readable($sourcePath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Uploaded file could not be read.'];
    }

    $size = filesize($sourcePath);
    if ($size === false || $size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'filename' => null, 'error' => 'Image file size exceeds the allowed limit.'];
    }

    // Inspect real file bytes instead of trusting browser-supplied extension or MIME header.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($sourcePath);
    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Only JPEG, PNG, and WebP images are allowed.'];
    }

    $dir = rtrim($targetDir, '/');
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Upload folder is not available.'];
    }

    $extension = $allowedMimes[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $dir . '/' . $filename;

    try {
        // Re-encoding through GD strips stray payloads and normalizes oversized uploads.
        $manager = new ImageManager(new Driver());
        $image = $manager->read($sourcePath);
        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        match ($extension) {
            'png' => $image->toPng()->save($destination),
            'webp' => $image->toWebp(quality: 82)->save($destination),
            default => $image->toJpeg(quality: 82)->save($destination),
        };

        return ['ok' => true, 'filename' => $filename, 'error' => null];
    } catch (Throwable) {
        return ['ok' => false, 'filename' => null, 'error' => 'Image could not be processed.'];
    }
}
