<?php
declare(strict_types=1);

/**
 * Purpose: Display editable legal pages (terms, privacy, refund) at GET /admin/legal.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders admin/legal.php with modal edit controls for each policy page.
 * Security notes: Guarded by require_admin(); content is stored as plain text and escaped when displayed.
 * Uses: require_admin, get_legal_page, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $defaults = [
        'terms' => ['slug' => 'terms', 'title' => 'Terms of service', 'url' => '/terms', 'content' => '', 'updated_at' => ''],
        'privacy' => ['slug' => 'privacy', 'title' => 'Privacy policy', 'url' => '/privacy', 'content' => '', 'updated_at' => ''],
        'refund' => ['slug' => 'refund', 'title' => 'Refund policy', 'url' => '/refund-policy', 'content' => '', 'updated_at' => ''],
    ];

    foreach (array_keys($defaults) as $slug) {
        $row = get_legal_page($pdo, $slug);
        if ($row !== null) {
            $defaults[$slug]['title'] = $row['title'];
            $defaults[$slug]['content'] = $row['content'];
            $defaults[$slug]['updated_at'] = $row['updated_at'];
        }
    }

    echo render_view((string) $settings['paths']['views'], 'admin/legal', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Legal pages — Admin — Zyvora NG',
        'activeSection' => 'legal',
        'admin' => $admin,
        'legalPages' => array_values($defaults),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
