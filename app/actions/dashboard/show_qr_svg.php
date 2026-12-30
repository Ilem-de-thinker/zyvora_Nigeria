<?php
declare(strict_types=1);

/**
 * Purpose: Serve the authenticated merchant's public link QR code as a crisp SVG at GET /dashboard/share/qr.svg.
 * Inputs: $settings (array), $pdo (PDO), optional $_GET['download'] = '1'.
 * Outputs: image/svg+xml response (inline or attachment download).
 * Security notes: Guarded by require_merchant(); encodes only the merchant's own canonical URL; nosniff header sent.
 * Uses: require_merchant, generate_qr_svg.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    $slug = (string) $business['slug'];
    $publicUrl = rtrim((string) $settings['app_url'], '/') . '/' . $slug;
    $svg = generate_qr_svg($publicUrl, 320, '#171614', '#ffffff');

    header('Content-Type: image/svg+xml; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    if ((string) ($_GET['download'] ?? '') === '1') {
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9-]+/', '-', $slug) . '-qr.svg"');
    }
    echo $svg;
};
