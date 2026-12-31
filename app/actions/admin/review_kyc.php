<?php
declare(strict_types=1);

/**
 * Purpose: Review a KYC submission at POST /admin/kyc/review (in_review, needs_more_info, approved, rejected, revoked).
 * Inputs: $_POST (id, status, reviewer_note, checklist[], csrf_token).
 * Outputs: Updates kyc_submissions & businesses.kyc_status; disables online payments on reject/revoke/more_info; sends email.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); allowlists status values; never logs/emails NIN or filenames.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $kycId = (int) ($_POST['id'] ?? 0);
    $status = strtolower(trim((string) ($_POST['status'] ?? '')));
    $note = mb_substr(trim((string) ($_POST['reviewer_note'] ?? '')), 0, 500);

    $allowed = ['in_review', 'needs_more_info', 'approved', 'rejected', 'revoked'];
    if (!in_array($status, $allowed, true)) {
        set_flash_message('error', 'Choose a valid review decision.');
        redirect_to('/admin/kyc');
    }

    $stmt = $pdo->prepare(
        'SELECT k.id, k.business_id, b.name AS business_name, u.email AS owner_email, u.name AS owner_name
         FROM kyc_submissions k
         INNER JOIN businesses b ON b.id = k.business_id
         INNER JOIN users u ON u.id = b.user_id
         WHERE k.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $kycId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        set_flash_message('error', 'KYC submission not found.');
        redirect_to('/admin/kyc');
    }

    $rawChecklist = is_array($_POST['checklist'] ?? null) ? $_POST['checklist'] : [];
    $cleanChecklist = [
        'id_legible' => !empty($rawChecklist['id_legible']),
        'selfie_match' => !empty($rawChecklist['selfie_match']),
        'name_match' => !empty($rawChecklist['name_match']),
        'cac_valid' => !empty($rawChecklist['cac_valid']),
    ];

    $businessId = (int) $row['business_id'];
    $now = gmdate('c');

    $pdo->prepare(
        'UPDATE kyc_submissions
         SET status = :status, reviewer_note = :note, admin_checklist_json = :chk,
             reviewed_by = :by, reviewed_at = :reviewed_at, updated_at = :updated_at
         WHERE id = :id'
    )->execute([
        ':status' => $status,
        ':note' => $note !== '' ? $note : null,
        ':chk' => json_encode($cleanChecklist),
        ':by' => (int) $admin['id'],
        ':reviewed_at' => $now,
        ':updated_at' => $now,
        ':id' => $kycId,
    ]);

    // Sync businesses.kyc_status; revoke/reject/needs_more_info immediately disables online payments.
    if ($status === 'approved') {
        $pdo->prepare("UPDATE businesses SET kyc_status = 'approved', updated_at = :now WHERE id = :bid")
            ->execute([':now' => $now, ':bid' => $businessId]);
    } elseif (in_array($status, ['revoked', 'rejected', 'needs_more_info'], true)) {
        $bizKyc = $status === 'revoked' ? 'rejected' : $status;
        $pdo->prepare('UPDATE businesses SET kyc_status = :ks, online_payments_enabled = 0, updated_at = :now WHERE id = :bid')
            ->execute([':ks' => $bizKyc, ':now' => $now, ':bid' => $businessId]);
    } else {
        $pdo->prepare("UPDATE businesses SET kyc_status = 'in_review', updated_at = :now WHERE id = :bid")
            ->execute([':now' => $now, ':bid' => $businessId]);
    }

    write_audit_log($pdo, 'kyc.' . $status, (int) $admin['id'], $businessId, 'kyc_submission', $kycId, [
        'reviewer_note' => $note,
        'checklist' => $cleanChecklist,
    ]);

    $label = ucwords(str_replace('_', ' ', $status));
    $lines = [
        'Hello ' . (string) ($row['owner_name'] ?? 'Merchant') . ',',
        'Your verification status for ' . (string) $row['business_name'] . ' is now: ' . $label . '.',
    ];
    if ($status === 'approved') {
        $lines[] = 'You can now connect your payout bank account and switch on online payments in your dashboard.';
    } elseif ($status === 'revoked') {
        $lines[] = 'Online payments have been paused immediately. Your public store stays live for WhatsApp orders and enquiries.';
    }
    if ($note !== '') {
        $lines[] = 'Reviewer note: ' . $note;
    }

    send_email(
        $settings,
        (string) $row['owner_email'],
        (string) ($row['owner_name'] ?? 'Merchant'),
        'Verification update: ' . $label . ' — ' . (string) $row['business_name'],
        $lines
    );

    set_flash_message('success', 'KYC submission marked as ' . $label . ($status === 'revoked' ? ' and online payments were disabled immediately.' : '.'));
    redirect_to('/admin/kyc');
};
