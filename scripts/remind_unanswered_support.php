<?php
declare(strict_types=1);

/**
 * Purpose: Send gentle email reminders for customer↔merchant threads unanswered for 24+ hours.
 * Inputs: CLI invocation (`php scripts/remind_unanswered_support.php`).
 * Outputs: Prints count of reminders sent; logs reminders via last_reminded_at.
 * Security notes: CLI-only script; uses load_helpers() safely without executing seed scripts.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/lib/http/load_helpers.php';
require_once $root . '/app/config/app_settings.php';

load_helpers($root);
load_env($root);
$settings = load_app_settings($root);
$pdo = connect_database((string) $settings['paths']['database']);

$cutoff = gmdate('c', time() - 86400);
$stmt = $pdo->prepare(
    "SELECT t.id, t.reference, t.subject, b.name AS biz_name, COALESCE(NULLIF(b.contact_email, ''), u.email) AS notify_email
     FROM support_threads t
     JOIN businesses b ON b.id = t.business_id
     JOIN users u ON u.id = b.user_id
     WHERE t.channel = 'customer_merchant'
       AND t.status IN ('open', 'waiting_on_support')
       AND t.first_response_at IS NULL
       AND t.created_at <= :cutoff1
       AND (t.last_reminded_at IS NULL OR t.last_reminded_at <= :cutoff)"
);
$stmt->execute([':cutoff' => $cutoff, ':cutoff1' => $cutoff]);
$rows = $stmt->fetchAll();

$appUrl = rtrim((string) $settings['app_url'], '/');
$sent = 0;
foreach ($rows as $row) {
    $email = (string) ($row['notify_email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        continue;
    }
    send_email(
        $settings,
        $email,
        (string) $row['biz_name'],
        "Reminder: customer waiting on {$row['reference']}",
        [
            "A customer sent a message to {$row['biz_name']} over 24 hours ago and is waiting for a reply.",
            "Subject: {$row['subject']}",
        ],
        'Reply now',
        "{$appUrl}/dashboard/customer-support?thread={$row['id']}"
    );
    $pdo->prepare('UPDATE support_threads SET last_reminded_at = :now WHERE id = :id')
        ->execute([':now' => gmdate('c'), ':id' => (int) $row['id']]);
    $sent++;
}

echo "Sent {$sent} unanswered support reminder(s).\n";
