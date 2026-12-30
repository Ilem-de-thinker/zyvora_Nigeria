<?php
declare(strict_types=1);

/**
 * Purpose: Render the read-only Services list for Business-type merchants at GET /dashboard/services.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/services.php with modal add/edit/delete forms.
 * Security notes: Guarded by require_merchant('business'); scoped strictly to business_id.
 * Uses: require_merchant, get_merchant_plan, check_plan_limit, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'business');
    $businessId = (int) $business['id'];

    $stmt = $pdo->prepare(
        'SELECT id, name, slug, description, price_kobo, price_label, duration_label,
                image_path, is_featured, is_active
         FROM services
         WHERE business_id = :bid
         ORDER BY sort_order ASC, id DESC'
    );
    $stmt->execute([':bid' => $businessId]);
    $services = $stmt->fetchAll() ?: [];

    $variantCounts = get_service_variant_counts($pdo, $businessId);

    echo render_view((string) $settings['paths']['views'], 'dashboard/services', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Services — ' . (string) $business['name'],
        'activeSection' => 'services',
        'user' => $user,
        'business' => $business,
        'services' => $services,
        'variantCounts' => $variantCounts,
        'plan' => get_merchant_plan($settings, $pdo, $businessId),
        'limitInfo' => check_plan_limit($settings, $pdo, $businessId, 'services', 1),
        'aiEnabled' => is_ai_enabled($settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
