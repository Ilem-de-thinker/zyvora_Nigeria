<?php
declare(strict_types=1);

/**
 * Purpose: Render the Terms of Service page at GET /terms.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_terms.php.
 * Security notes: Static legal view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_terms.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $legalPage = get_legal_page($pdo, 'terms');
    echo render_view((string) $settings['paths']['views'], 'page_terms', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => ($legalPage !== null ? $legalPage['title'] : 'Terms of service') . ' — Zyvora NG',
        'legalPage' => $legalPage,
    ]);
};
