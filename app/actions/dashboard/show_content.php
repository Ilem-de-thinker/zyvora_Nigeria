<?php
declare(strict_types=1);

/**
 * Purpose: Render the merchant Storefront Content manager at GET /dashboard/content.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders app/views/dashboard/content.php scoped to the authenticated merchant's business.
 * Security notes: Guarded by require_merchant(); escapes all output in view; never exposes other merchants' data.
 * Uses: require_merchant, get_merchant_plan, get_storefront_content, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $plan = get_merchant_plan($settings, $pdo, $businessId);
    $content = get_storefront_content($business);

    $teamStmt = $pdo->prepare('SELECT id, name, role, bio, image_path FROM team_members WHERE business_id = :bid ORDER BY sort_order ASC, id ASC');
    $teamStmt->execute([':bid' => $businessId]);
    $teamMembers = $teamStmt->fetchAll() ?: [];

    $flashStmt = $pdo->prepare('SELECT id, title, subtitle, ends_at, is_active FROM flash_sales WHERE business_id = :bid ORDER BY id DESC LIMIT 1');
    $flashStmt->execute([':bid' => $businessId]);
    $flashSale = $flashStmt->fetch() ?: null;

    echo render_view((string) $settings['paths']['views'], 'dashboard/content', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Content — Dashboard',
        'activeSection' => 'content',
        'user' => $user,
        'business' => $business,
        'plan' => $plan,
        'content' => $content,
        'teamMembers' => $teamMembers,
        'flashSale' => $flashSale,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
