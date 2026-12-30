<?php
declare(strict_types=1);

/**
 * Purpose: List merchants for admins at GET /admin/merchants with search and type/status filters.
 * Inputs: $settings (array), $pdo (PDO), $_GET (q, type, status).
 * Outputs: Renders admin/merchants.php.
 * Security notes: Guarded by require_admin(); uses prepared statements with allowlisted filter values.
 * Uses: require_admin, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $q = trim((string) ($_GET['q'] ?? ''));
    $type = (string) ($_GET['type'] ?? '');
    $status = (string) ($_GET['status'] ?? '');
    if (!in_array($type, ['store', 'business'], true)) {
        $type = '';
    }
    if (!in_array($status, ['active', 'draft', 'suspended'], true)) {
        $status = '';
    }

    $where = [];
    $bind = [];
    if ($q !== '') {
        $where[] = '(b.name LIKE :q OR b.slug LIKE :q OR u.email LIKE :q)';
        $bind[':q'] = '%' . $q . '%';
    }
    if ($type !== '') {
        $where[] = 'b.type = :type';
        $bind[':type'] = $type;
    }
    if ($status !== '') {
        $where[] = 'b.status = :status';
        $bind[':status'] = $status;
    }

    $sql = 'SELECT b.id, b.name, b.slug, b.type, b.category, b.status, b.created_at, u.email,
                   (SELECT p.name FROM subscriptions s INNER JOIN plans p ON p.id = s.plan_id
                    WHERE s.business_id = b.id AND s.status = \'active\' ORDER BY s.id DESC LIMIT 1) AS active_plan
            FROM businesses b
            INNER JOIN users u ON u.id = b.user_id';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY b.id DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $merchants = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/merchants', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Merchants — Admin — Zyvora NG',
        'activeSection' => 'merchants',
        'admin' => $admin,
        'merchants' => $merchants,
        'q' => $q,
        'typeFilter' => $type,
        'statusFilter' => $status,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
