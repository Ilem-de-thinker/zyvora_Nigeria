<?php
declare(strict_types=1);

/**
 * Purpose: Render the How It Works page at GET /how-it-works.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_how_it_works.php.
 * Security notes: Static read-only view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_how_it_works.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'page_how_it_works', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'How it works — Zyvora NG',
        'activeNav' => 'how',
    ]);
};
