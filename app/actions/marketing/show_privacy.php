<?php
declare(strict_types=1);

/**
 * Purpose: Render the Privacy Policy page at GET /privacy.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_privacy.php.
 * Security notes: Static legal view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_privacy.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $legalPage = get_legal_page($pdo, 'privacy');
    echo render_view((string) $settings['paths']['views'], 'page_privacy', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => ($legalPage !== null ? $legalPage['title'] : 'Privacy policy') . ' — Zyvora NG',
        'legalPage' => $legalPage,
    ]);
};
