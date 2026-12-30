<?php
declare(strict_types=1);

/**
 * Purpose: Render the Features marketing page at GET /features.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_features.php.
 * Security notes: Static read-only view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_features.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'page_features', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Features — Zyvora NG',
        'activeNav' => 'features',
    ]);
};
