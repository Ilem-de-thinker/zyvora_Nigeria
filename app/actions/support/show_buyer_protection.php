<?php
declare(strict_types=1);

/**
 * Purpose: Render the public Buyer Protection page at GET /buyer-protection.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders support/buyer_protection.php detailing escalation windows, evidence rules, refunds, and merchant standards.
 * Security notes: Public read-only page; reads live policy windows from platform_settings.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'support/buyer_protection', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Buyer Protection — ' . (string) $settings['app_name'],
        'baseDomain' => (string) $settings['base_domain'],
        'brand' => $settings['brand'],
        'supportCfg' => support_get_settings($pdo, $settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
