<?php
declare(strict_types=1);

/**
 * Purpose: Render the merchant dashboard overview at GET /dashboard.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/overview.php with greeting, link copy, checklist, key counts, and recent enquiries.
 * Security notes: Guarded by require_merchant(); every SQL query scoped strictly to business_id.
 * Uses: require_merchant, get_merchant_plan, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $isStore = (string) $business['type'] === 'store';

    $countSql = $isStore
        ? 'SELECT COUNT(*) FROM products WHERE business_id = :bid'
        : 'SELECT COUNT(*) FROM services WHERE business_id = :bid';
    $stmt = $pdo->prepare($countSql);
    $stmt->execute([':bid' => $businessId]);
    $itemCount = (int) $stmt->fetchColumn();

    $weekAgo = gmdate('c', time() - 7 * 86400);
    $enqCountStmt = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE business_id = :bid AND created_at >= :since');
    $enqCountStmt->execute([':bid' => $businessId, ':since' => $weekAgo]);
    $enquiriesWeek = (int) $enqCountStmt->fetchColumn();

    $recentStmt = $pdo->prepare(
        'SELECT id, customer_name, phone, message, status, created_at
         FROM enquiries
         WHERE business_id = :bid
         ORDER BY id DESC
         LIMIT 5'
    );
    $recentStmt->execute([':bid' => $businessId]);
    $recentEnquiries = $recentStmt->fetchAll() ?: [];

    $days = ((int) ($_GET['days'] ?? 7)) === 30 ? 30 : 7;
    $analytics = get_analytics_summary($pdo, $businessId, $days);
    $chartSvg = render_analytics_svg($analytics['series']);
    $firstName = explode(' ', trim((string) $user['name']))[0] ?: 'there';
    $publicUrl = rtrim((string) $settings['app_url'], '/') . '/' . (string) $business['slug'];

    echo render_view((string) $settings['paths']['views'], 'dashboard/overview', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Dashboard — ' . (string) $business['name'],
        'activeSection' => 'overview',
        'user' => $user,
        'business' => $business,
        'firstName' => $firstName,
        'publicUrl' => $publicUrl,
        'itemCount' => $itemCount,
        'enquiriesWeek' => $enquiriesWeek,
        'recentEnquiries' => $recentEnquiries,
        'analytics' => $analytics,
        'chartSvg' => $chartSvg,
        'hasAbout' => trim((string) ($business['about_text'] ?? '')) !== '',
        'hasLogoOrCover' => !empty($business['logo_path']) || !empty($business['cover_path']),
        'plan' => get_merchant_plan($settings, $pdo, $businessId),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
