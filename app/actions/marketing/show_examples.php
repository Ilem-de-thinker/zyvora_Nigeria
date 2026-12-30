<?php
declare(strict_types=1);

/**
 * Purpose: Render the Examples showcase page at GET /examples.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_examples.php.
 * Security notes: Read-only editorial examples; no untrusted input.
 * Uses: render_view, app/views/page_examples.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'page_examples', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Examples — Zyvora NG',
        'activeNav' => 'examples',
    ]);
};
