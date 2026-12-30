<?php
declare(strict_types=1);

/**
 * Purpose: Suspend or reactivate a merchant business at POST /admin/merchants/{id}/status.
 * Inputs: $params['id'], $_POST (status, reason, csrf_token).
 * Outputs: Updates businesses.status, logs audit entry, and redirects back to merchant detail.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); allowlists target statuses.
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $businessId = (int) ($params['id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');
    $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 240);

    if (!in_array($newStatus, ['active', 'suspended', 'hidden'], true)) {
        set_flash_message('error', 'Invalid status selected.');
        redirect_to('/admin/merchants/' . $businessId);
    }

    $stmt = $pdo->prepare('SELECT id, name, status FROM businesses WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $businessId]);
    $merchant = $stmt->fetch();
    if (!is_array($merchant)) {
        set_flash_message('error', 'Merchant not found.');
        redirect_to('/admin/merchants');
    }

    $isHiding = $newStatus === 'hidden';
    $dbStatus = $isHiding ? 'suspended' : $newStatus;
    $accountStatus = ($isHiding || $newStatus === 'suspended') ? 'suspended_by_admin' : 'active';
    $hiddenReason = $isHiding ? ($reason !== '' ? $reason : 'Hidden pending admin review.') : null;
    $pdo->prepare('UPDATE businesses SET status = :status, account_status = :account_status, hidden_reason = :reason, updated_at = :now WHERE id = :id')
        ->execute([':status' => $dbStatus, ':account_status' => $accountStatus, ':reason' => $hiddenReason, ':now' => gmdate('c'), ':id' => $businessId]);

    $event = match ($newStatus) {
        'suspended' => 'merchant.suspended',
        'hidden' => 'merchant.hidden_pending_review',
        default => 'merchant.reactivated',
    };
    write_audit_log($pdo, $event, (int) $admin['id'], $businessId, 'business', $businessId, [
        'previous_status' => (string) $merchant['status'],
        'new_status' => $dbStatus,
        'account_status' => $accountStatus,
        'hidden_pending_review' => $isHiding,
        'reason' => $reason,
    ]);

    $flashMsg = match ($newStatus) {
        'suspended' => 'Merchant suspended.',
        'hidden' => 'Store hidden pending review.',
        default => 'Store restored and reactivated.',
    };
    set_flash_message('success', $flashMsg);
    $returnTo = (string) ($_POST['return_to'] ?? '');
    if ($returnTo === 'reports') {
        redirect_to('/admin/reports');
    }
    redirect_to('/admin/merchants/' . $businessId);
};
