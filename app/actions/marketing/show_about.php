<?php
declare(strict_types=1);

/**
 * Purpose: Render the About page at GET /about.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_about.php.
 * Security notes: Read-only view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_about.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'page_about', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'About — Zyvora NG',
        'activeNav' => 'about',
    ]);
};
