<?php
declare(strict_types=1);

/**
 * Purpose: Render the AI Drafts review page at GET /dashboard/ai/drafts before publishing.
 * Inputs: Authenticated merchant session.
 * Outputs: Renders dashboard/ai_drafts.php with attached images, price suggestions, and publish/discard controls.
 * Security notes: Guarded by require_merchant; strictly scoped by business_id.
 * Uses: require_merchant, check_plan_limit, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $resource = (string) $business['type'] === 'store' ? 'products' : 'services';

    $stmt = $pdo->prepare(
        "SELECT id, item_type, name, description, suggested_price_kobo, price_range_label, category_name, images_json, created_at
         FROM ai_drafts
         WHERE business_id = :bid AND status = 'pending'
         ORDER BY id DESC"
    );
    $stmt->execute([':bid' => $businessId]);
    $rows = $stmt->fetchAll() ?: [];

    $drafts = [];
    foreach ($rows as $row) {
        $imgs = json_decode((string) $row['images_json'], true);
        $row['images'] = is_array($imgs) ? array_values($imgs) : [];
        $drafts[] = $row;
    }

    echo render_view((string) $settings['paths']['views'], 'dashboard/ai_drafts', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Review AI drafts — ' . (string) $business['name'],
        'activeSection' => $resource,
        'user' => $user,
        'business' => $business,
        'drafts' => $drafts,
        'limitInfo' => check_plan_limit($settings, $pdo, $businessId, $resource, 1),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
