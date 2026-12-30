<?php
declare(strict_types=1);

/**
 * Purpose: Display the read-only platform audit log viewer at GET /admin/audit-log.
 * Inputs: $settings (array), $pdo (PDO), $_GET['q'].
 * Outputs: Renders admin/audit_log.php with recent admin and billing events.
 * Security notes: Guarded by require_admin(); audit details never contain secrets/passwords/tokens.
 * Uses: require_admin, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $q = trim((string) ($_GET['q'] ?? ''));
    $sql = 'SELECT a.id, a.action, a.entity_type, a.entity_id, a.details_json, a.ip_address, a.created_at,
                   u.email AS user_email, b.name AS business_name
            FROM audit_log a
            LEFT JOIN users u ON u.id = a.user_id
            LEFT JOIN businesses b ON b.id = a.business_id';
    $bind = [];
    if ($q !== '') {
        $sql .= ' WHERE a.action LIKE :q OR u.email LIKE :q OR b.name LIKE :q';
        $bind[':q'] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY a.id DESC LIMIT 150';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $logs = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/audit_log', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Audit log — Admin — Zyvora NG',
        'activeSection' => 'audit',
        'admin' => $admin,
        'logs' => $logs,
        'q' => $q,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
