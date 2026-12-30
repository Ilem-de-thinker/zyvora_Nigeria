<?php
declare(strict_types=1);

/**
 * Purpose: Render the admin Store Reports review queue at GET /admin/reports.
 * Inputs: $settings (array), $pdo (PDO), $_GET['status'] (optional filter).
 * Outputs: Renders admin/reports.php with open/reviewed/dismissed store reports.
 * Security notes: Guarded strictly by require_admin(); prepared statements only.
 * Uses: require_admin, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    $status = (string) ($_GET['status'] ?? '');
    if (!in_array($status, ['open', 'reviewed', 'dismissed'], true)) {
        $status = '';
    }

    $sql = 'SELECT r.*, b.name AS business_name, b.slug AS business_slug, b.status AS business_status, b.hidden_reason AS business_hidden_reason
            FROM store_reports r
            JOIN businesses b ON b.id = r.business_id';
    $bind = [];
    if ($status !== '') {
        $sql .= ' WHERE r.status = :status';
        $bind[':status'] = $status;
    }
    $sql .= ' ORDER BY CASE r.status WHEN \'open\' THEN 0 ELSE 1 END, r.id DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $reports = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/reports', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Store reports — Admin',
        'activeSection' => 'reports',
        'admin' => $admin,
        'reports' => $reports,
        'selectedStatus' => $status,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
