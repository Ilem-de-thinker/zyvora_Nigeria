<?php
declare(strict_types=1);

/**
 * Purpose: Persist merchant storefront label overrides at POST /dashboard/wording.
 * Inputs: $_POST['wording'] (associative map), csrf_token.
 * Outputs: Saves allowlisted plain-text label overrides to businesses.wording_json and redirects back.
 * Security notes: Guarded by require_merchant() + CSRF; strictly allowlists keys against get_storefront_i18n('en').
 * Uses: require_merchant, verify_post_csrf, get_storefront_i18n, write_audit_log.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];

    $allowedKeys = array_keys(get_storefront_i18n('en'));
    $posted = is_array($_POST['wording'] ?? null) ? $_POST['wording'] : [];
    $clean = [];
    foreach ($allowedKeys as $key) {
        $val = mb_substr(trim((string) ($posted[$key] ?? '')), 0, 120);
        if ($val !== '') {
            $clean[$key] = $val;
        }
    }

    $pdo->prepare('UPDATE businesses SET wording_json = :json, updated_at = :now WHERE id = :id')
        ->execute([
            ':json' => (string) json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ':now' => gmdate('c'),
            ':id' => $businessId,
        ]);

    write_audit_log($pdo, 'storefront.wording_updated', (int) $user['id'], $businessId, 'business', $businessId, ['keys' => count($clean)]);
    set_flash_message('success', 'Store wording saved.');
    redirect_to('/dashboard/wording');
};
