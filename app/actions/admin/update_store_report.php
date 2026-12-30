<?php
declare(strict_types=1);

/**
 * Purpose: Update the review status and admin note of a submitted store report at POST /admin/reports/status.
 * Inputs: $settings (array), $pdo (PDO), $_POST (csrf_token, id, status, admin_note).
 * Outputs: Updates store_reports row, writes admin audit log entry, redirects to /admin/reports.
 * Security notes: Guarded by require_admin() + CSRF; allowlisted status values only.
 * Uses: require_admin, verify_post_csrf, log_admin_action, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $reportId = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    $note = mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 500);

    if ($reportId <= 0 || !in_array($status, ['open', 'reviewed', 'dismissed'], true)) {
        set_flash_message('error', 'Invalid report status update.');
        redirect_to('/admin/reports');
    }

    $stmt = $pdo->prepare('UPDATE store_reports SET status = :status, admin_note = :note, updated_at = :now WHERE id = :id');
    $stmt->execute([
        ':status' => $status,
        ':note' => $note !== '' ? $note : null,
        ':now' => gmdate('c'),
        ':id' => $reportId,
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        set_flash_message('error', 'Report not found.');
        redirect_to('/admin/reports');
    }

    if (function_exists('log_admin_action')) {
        log_admin_action($pdo, (int) $admin['id'], 'report.status', 'store_report', $reportId, ['status' => $status]);
    }

    set_flash_message('success', 'Store report updated.');
    redirect_to('/admin/reports');
};
