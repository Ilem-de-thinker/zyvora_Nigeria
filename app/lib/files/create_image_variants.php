<?php
declare(strict_types=1);

/**
 * Purpose: Generate responsive WebP sizes (480, 960, 1600) plus a tiny blurred data URI placeholder via GD.
 * Inputs: $sourcePath (string), $targetDir (string), $urlPrefix (string), $maxBytes (int).
 * Outputs: Array with ok, image_path, src_480, src_960, src_1600, blur_data, error.
 * Security notes: Checks real MIME with finfo, uses random filenames, re-encodes via GD to strip stray payloads.
 * Uses: PHP GD extension with WebP support.
 */

/**
 * Load a GD image resource from a verified JPEG, PNG, or WebP file.
 *
 * @param string $path File path on disk.
 * @param string $mime Detected MIME type.
 * @return GdImage|null
 */
function load_gd_from_mime(string $path, string $mime): ?GdImage
{
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png' => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => false,
    };
    return $img instanceof GdImage ? $img : null;
}

/**
 * Resize a GdImage proportionally and save as WebP (or JPEG fallback if WebP unsupported).
 *
 * @param GdImage $src Source image.
 * @param string $dest Absolute output path.
 * @param int $targetWidth Maximum output width in pixels.
 * @param int $quality Compression quality (1-100).
 * @return bool
 */
function save_resized_webp(GdImage $src, string $dest, int $targetWidth, int $quality = 82): bool
{
    $origW = imagesx($src);
    $origH = imagesy($src);
    if ($origW <= 0 || $origH <= 0) {
        return false;
    }
    $width = min($origW, $targetWidth);
    $height = max(1, (int) round(($origH / $origW) * $width));
    $canvas = imagecreatetruecolor($width, $height);
    if (!$canvas instanceof GdImage) {
        return false;
    }
    imagealphablending($canvas, true);
    imagesavealpha($canvas, false);
    $white = imagecolorallocate($canvas, 255, 255, 255);
    imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
    imagecopyresampled($canvas, $src, 0, 0, 0, 0, $width, $height, $origW, $origH);

    $ok = function_exists('imagewebp') ? @imagewebp($canvas, $dest, $quality) : @imagejpeg($canvas, $dest, $quality);
    imagedestroy($canvas);
    return $ok;
}

/**
 * Build a tiny 24px blurred WebP/JPEG data URI placeholder for zero-CLS blur-up loading.
 *
 * @param GdImage $src Source image.
 * @return string
 */
function make_blur_placeholder(GdImage $src): string
{
    $origW = imagesx($src);
    $origH = imagesy($src);
    $w = 24;
    $h = max(1, (int) round(($origH / max(1, $origW)) * $w));
    $tiny = imagecreatetruecolor($w, $h);
    if (!$tiny instanceof GdImage) {
        return '';
    }
    imagecopyresampled($tiny, $src, 0, 0, 0, 0, $w, $h, $origW, $origH);
    @imagefilter($tiny, IMG_FILTER_GAUSSIAN_BLUR);
    ob_start();
    if (function_exists('imagewebp')) {
        imagewebp($tiny, null, 45);
        $mime = 'image/webp';
    } else {
        imagejpeg($tiny, null, 45);
        $mime = 'image/jpeg';
    }
    $bytes = ob_get_clean();
    imagedestroy($tiny);
    return is_string($bytes) && $bytes !== '' ? 'data:' . $mime . ';base64,' . base64_encode($bytes) : '';
}

/**
 * Process an uploaded or local image into 480w, 960w, and 1600w WebP files plus a blur data URI.
 *
 * @param string $sourcePath Path to source file.
 * @param string $targetDir Absolute directory inside public/uploads/.
 * @param string $urlPrefix Public URL prefix matching $targetDir (e.g. '/uploads/products').
 * @param string|null $fixedBase Optional deterministic stem (used by demo seeders only).
 * @param int $maxBytes Maximum accepted source bytes.
 * @return array{ok: bool, image_path: string, src_480: string, src_960: string, src_1600: string, blur_data: string, error: string|null}
 */
function create_image_variants(
    string $sourcePath,
    string $targetDir,
    string $urlPrefix,
    ?string $fixedBase = null,
    int $maxBytes = 8388608
): array {
    $empty = ['ok' => false, 'image_path' => '', 'src_480' => '', 'src_960' => '', 'src_1600' => '', 'blur_data' => '', 'error' => null];
    if (!is_file($sourcePath) || !is_readable($sourcePath)) {
        return array_merge($empty, ['error' => 'Image file could not be read.']);
    }
    $size = filesize($sourcePath);
    if ($size === false || $size <= 0 || $size > $maxBytes) {
        return array_merge($empty, ['error' => 'Image file exceeds size limit.']);
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($sourcePath);
    $src = load_gd_from_mime($sourcePath, $mime);
    if (!$src instanceof GdImage) {
        return array_merge($empty, ['error' => 'Only valid JPEG, PNG, and WebP images are allowed.']);
    }

    $dir = rtrim($targetDir, '/');
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        imagedestroy($src);
        return array_merge($empty, ['error' => 'Upload directory unavailable.']);
    }

    $stem = $fixedBase !== null ? preg_replace('/[^a-z0-9_-]+/i', '-', $fixedBase) : bin2hex(random_bytes(10));
    $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
    $prefix = rtrim($urlPrefix, '/');

    $p480 = $dir . '/' . $stem . '-480.' . $ext;
    $p960 = $dir . '/' . $stem . '-960.' . $ext;
    $p1600 = $dir . '/' . $stem . '-1600.' . $ext;

    save_resized_webp($src, $p480, 480, 80);
    save_resized_webp($src, $p960, 960, 82);
    save_resized_webp($src, $p1600, 1600, 84);
    $blur = make_blur_placeholder($src);
    imagedestroy($src);

    return [
        'ok' => true,
        'image_path' => $prefix . '/' . $stem . '-960.' . $ext,
        'src_480' => $prefix . '/' . $stem . '-480.' . $ext,
        'src_960' => $prefix . '/' . $stem . '-960.' . $ext,
        'src_1600' => $prefix . '/' . $stem . '-1600.' . $ext,
        'blur_data' => $blur,
        'error' => null,
    ];
}

/**
 * Build a srcset attribute string from an image row when responsive WebP URLs exist.
 *
 * @param array<string, mixed> $img Row containing image_path and optional src_480/src_960/src_1600.
 * @return string
 */
function build_img_srcset(array $img): string
{
    $parts = [];
    if (!empty($img['src_480'])) {
        $parts[] = $img['src_480'] . ' 480w';
    }
    if (!empty($img['src_960'])) {
        $parts[] = $img['src_960'] . ' 960w';
    }
    if (!empty($img['src_1600'])) {
        $parts[] = $img['src_1600'] . ' 1600w';
    }
    return implode(', ', $parts);
}
