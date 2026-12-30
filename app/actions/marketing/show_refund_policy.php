<?php
declare(strict_types=1);

/**
 * Purpose: Render the Refund Policy page at GET /refund-policy.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_refund_policy.php.
 * Security notes: Static legal view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_refund_policy.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $legalPage = get_legal_page($pdo, 'refund');
    echo render_view((string) $settings['paths']['views'], 'page_refund_policy', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => ($legalPage !== null ? $legalPage['title'] : 'Refund policy') . ' — Zyvora NG',
        'legalPage' => $legalPage,
    ]);
};
