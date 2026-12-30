<?php
declare(strict_types=1);

/**
 * Purpose: Dispatch 7-day and 1-day subscription expiry reminder emails at POST /admin/reminders/run.
 * Inputs: $settings (array), $pdo (PDO), $_POST['csrf_token'].
 * Outputs: Sends reminders via send_expiry_reminder_email(), records each sent pair in subscription_reminders, redirects to /admin.
 * Security notes: Guarded by require_admin() + CSRF; prevents duplicate reminders via UNIQUE (subscription_id, reminder_type).
 * Uses: require_admin, verify_post_csrf, send_expiry_reminder_email, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $nowTs = time();
    $stmt = $pdo->query(
        "SELECT s.id AS sub_id, s.ends_at, b.name AS business_name, u.name AS owner_name, u.email AS owner_email
         FROM subscriptions s
         JOIN businesses b ON b.id = s.business_id
         JOIN users u ON u.id = b.user_id
         WHERE s.status = 'active' AND s.ends_at IS NOT NULL"
    );
    $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];

    $sent7 = 0;
    $sent1 = 0;
    $checkStmt = $pdo->prepare('SELECT 1 FROM subscription_reminders WHERE subscription_id = :sid AND reminder_type = :type LIMIT 1');
    $insertStmt = $pdo->prepare('INSERT INTO subscription_reminders (subscription_id, reminder_type, sent_at) VALUES (:sid, :type, :now)');

    foreach ($rows as $row) {
        $endsTs = strtotime((string) $row['ends_at']);
        if ($endsTs === false || $endsTs <= $nowTs) {
            continue;
        }
        $daysLeft = (int) ceil(($endsTs - $nowTs) / 86400);
        $reminderType = null;
        if ($daysLeft <= 1) {
            $reminderType = '1d';
        } elseif ($daysLeft <= 7) {
            $reminderType = '7d';
        } else {
            continue;
        }

        $subId = (int) $row['sub_id'];
        $checkStmt->execute([':sid' => $subId, ':type' => $reminderType]);
        if ($checkStmt->fetchColumn() !== false) {
            continue;
        }

        $res = send_expiry_reminder_email(
            $settings,
            (string) $row['owner_email'],
            (string) $row['owner_name'],
            (string) $row['business_name'],
            (string) $row['ends_at'],
            $reminderType
        );
        if (!empty($res['sent']) || !empty($res['logged'])) {
            $insertStmt->execute([':sid' => $subId, ':type' => $reminderType, ':now' => gmdate('c')]);
            if ($reminderType === '1d') {
                $sent1++;
            } else {
                $sent7++;
            }
        }
    }

    if (function_exists('log_admin_action')) {
        log_admin_action($pdo, (int) $admin['id'], 'reminders.run', 'subscription', null, ['sent_7d' => $sent7, 'sent_1d' => $sent1]);
    }

    set_flash_message('success', "Expiry reminders sent: {$sent7} (7-day), {$sent1} (1-day).");
    redirect_to('/admin');
};
