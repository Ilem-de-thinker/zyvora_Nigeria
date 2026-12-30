<?php
declare(strict_types=1);

/**
 * Purpose: Render the merchant Enquiries inbox at GET /dashboard/enquiries with status filter.
 * Inputs: $settings (array), $pdo (PDO), $_GET['status'].
 * Outputs: Renders dashboard/enquiries.php with read-only list, WhatsApp reply buttons, and status modal.
 * Security notes: Guarded by require_merchant(); scoped strictly to business_id; status filter allowlisted.
 * Uses: require_merchant, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $filter = (string) ($_GET['status'] ?? '');
    $allowed = ['new', 'contacted', 'closed'];
    if (!in_array($filter, $allowed, true)) {
        $filter = '';
    }

    $sql = 'SELECT id, customer_name, phone, message, source, status, created_at
            FROM enquiries
            WHERE business_id = :bid';
    $bind = [':bid' => $businessId];
    if ($filter !== '') {
        $sql .= ' AND status = :status';
        $bind[':status'] = $filter;
    }
    $sql .= ' ORDER BY id DESC LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $enquiries = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'dashboard/enquiries', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Enquiries — ' . (string) $business['name'],
        'activeSection' => 'enquiries',
        'user' => $user,
        'business' => $business,
        'enquiries' => $enquiries,
        'activeFilter' => $filter,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
