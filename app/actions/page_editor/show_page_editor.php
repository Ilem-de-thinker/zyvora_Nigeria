<?php
declare(strict_types=1);

/**
 * Purpose: Render the full-screen Page editor at GET /dashboard/page.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders page_editor/editor.php with draft settings, revision, presets, section schemas, and version history.
 * Security notes: Guarded by require_merchant(); scoped strictly to authenticated owner's business_id.
 * Uses: require_merchant, load_page_settings, get_allowed_page_sections, get_page_presets, generate_csrf_token.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $type = (string) ($business['type'] ?? 'store') === 'business' ? 'business' : 'store';

    $loaded = load_page_settings($pdo, $business, 'draft');
    $verStmt = $pdo->prepare(
        'SELECT id, version_number, created_at
         FROM page_versions
         WHERE business_id = :business_id
         ORDER BY id DESC
         LIMIT 10'
    );
    $verStmt->execute([':business_id' => $businessId]);
    $versions = $verStmt->fetchAll() ?: [];

    $content = get_storefront_content($business);
    $checklist = get_content_checklist($business, $loaded['data'], $content);

    $previewItems = $type === 'business'
        ? get_business_services($pdo, $businessId, false, 2)
        : get_storefront_products($pdo, $businessId, '', '', false, 2);

    echo render_view((string) $settings['paths']['views'], 'page_editor/editor', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Edit page — ' . (string) $business['name'],
        'user' => $user,
        'business' => $business,
        'type' => $type,
        'draft' => $loaded['data'],
        'revision' => $loaded['revision'],
        'updatedAt' => $loaded['updated_at'],
        'publishedAt' => $loaded['published_at'],
        'allowedSections' => get_allowed_page_sections($type),
        'presets' => get_page_presets($type),
        'previewItems' => $previewItems,
        'versions' => $versions,
        'checklist' => $checklist,
        'previewUrl' => '/dashboard/page/preview',
        'publicUrl' => '/' . (string) $business['slug'],
        'csrfToken' => generate_csrf_token(),
    ]);
};
