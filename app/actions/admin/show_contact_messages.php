<?php
declare(strict_types=1);

/**
 * Purpose: Display public contact form submissions inbox at GET /admin/messages.
 * Inputs: $settings (array), $pdo (PDO), $_GET['status'].
 * Outputs: Renders admin/messages.php with status filters and view/update modal.
 * Security notes: Guarded by require_admin(); escapes all message text on render.
 * Uses: require_admin, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $status = (string) ($_GET['status'] ?? 'all');
    if (!in_array($status, ['all', 'new', 'read', 'archived'], true)) {
        $status = 'all';
    }

    $sql = 'SELECT id, name, email, phone, subject, message, status, created_at FROM contact_messages';
    $bind = [];
    if ($status !== 'all') {
        $sql .= ' WHERE status = :status';
        $bind[':status'] = $status;
    }
    $sql .= ' ORDER BY id DESC LIMIT 200';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $messages = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/messages', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Messages — Admin — Zyvora NG',
        'activeSection' => 'messages',
        'admin' => $admin,
        'messages' => $messages,
        'statusFilter' => $status,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
