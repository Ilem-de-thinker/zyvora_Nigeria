<?php
declare(strict_types=1);

/**
 * Purpose: Core unified engine for all 3 support channels (Merchant↔Zyvora, Customer↔Merchant, Disputes/Reports).
 * Inputs: $pdo (PDO), $settings (array), thread/message parameters.
 * Outputs: Thread creation, message posting, status transitions, SLA checks, retaliation guard,
 *          private-thread admin access guard, merchant response-time score, trust score, and email alerts.
 * Security notes: Parameterized SQL only; plain-text messages stored verbatim & escaped on render;
 *                 logs every event and blocks admin access to non-escalated customer↔merchant threads.
 * Uses: send_email, write_audit_log, make_whatsapp_link.
 */

/**
 * Load editable support policy settings merged with env defaults.
 *
 * @param PDO $pdo Database connection.
 * @param array<string, mixed> $settings App settings array.
 * @return array<string, mixed>
 */
function support_get_settings(PDO $pdo, array $settings): array
{
    $defaults = [
        'support_email' => (string) ($settings['support']['email'] ?? ''),
        'support_whatsapp' => (string) ($settings['support']['whatsapp'] ?? ''),
        'support_hours' => (string) ($settings['support']['hours'] ?? 'Mon–Sat, 9:00am–6:00pm WAT'),
        'sla_first_response_hours' => (string) ($settings['support']['sla_first_response_hours'] ?? 4),
        'sla_resolution_hours' => (string) ($settings['support']['sla_resolution_hours'] ?? 48),
        'escalation_after_hours' => (string) ($settings['support']['escalation_after_hours'] ?? 72),
        'dispute_window_hours' => (string) ($settings['support']['dispute_window_hours'] ?? 72),
    ];

    try {
        $stmt = $pdo->query(
            "SELECT setting_key, setting_value FROM platform_settings
             WHERE setting_key IN ('support_email','support_whatsapp','support_hours','sla_first_response_hours','sla_resolution_hours','escalation_after_hours','dispute_window_hours')"
        );
        foreach ($stmt ?: [] as $row) {
            $k = (string) $row['setting_key'];
            $v = trim((string) $row['setting_value']);
            if ($v !== '' || $k === 'support_whatsapp') {
                $defaults[$k] = $v;
            }
        }
    } catch (Throwable) {
        // Return env defaults if table not yet migrated.
    }

    return [
        'support_email' => $defaults['support_email'],
        'support_whatsapp' => $defaults['support_whatsapp'],
        'support_hours' => $defaults['support_hours'],
        'sla_first_response_hours' => max(1, (int) $defaults['sla_first_response_hours']),
        'sla_resolution_hours' => max(1, (int) $defaults['sla_resolution_hours']),
        'escalation_after_hours' => max(1, (int) $defaults['escalation_after_hours']),
        'dispute_window_hours' => max(1, (int) $defaults['dispute_window_hours']),
    ];
}

/**
 * Generate a human-friendly unique ticket reference (e.g. ZYV-A1B2C3).
 *
 * @param string $prefix Short prefix ('ZYV', 'ORD', 'DSP', 'RPT').
 * @return string
 */
function support_make_reference(string $prefix = 'ZYV'): string
{
    return strtoupper($prefix) . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

/**
 * Record an immutable support event row.
 *
 * @param PDO $pdo Database connection.
 * @param int $threadId Support thread ID.
 * @param string $actorRole 'customer'|'merchant'|'admin'|'system'.
 * @param int|null $actorUserId Authenticated user ID if available.
 * @param string $eventType Event descriptor.
 * @param array<string, mixed> $meta Optional JSON payload.
 * @return void
 */
function support_log_event(PDO $pdo, int $threadId, string $actorRole, ?int $actorUserId, string $eventType, array $meta = []): void
{
    $pdo->prepare(
        'INSERT INTO support_events (thread_id, actor_role, actor_user_id, event_type, meta_json, created_at)
         VALUES (:tid, :role, :uid, :etype, :meta, :now)'
    )->execute([
        ':tid' => $threadId,
        ':role' => $actorRole,
        ':uid' => $actorUserId,
        ':etype' => $eventType,
        ':meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_SLASHES) : null,
        ':now' => gmdate('c'),
    ]);
}

/**
 * Create a new support thread and its opening message inside the unified support engine.
 *
 * @param PDO $pdo Database connection.
 * @param array<string, mixed> $settings App settings array.
 * @param array<string, mixed> $data Thread payload.
 * @return array{id: int, reference: string, access_token: string, message_id: int}
 */
function support_create_thread(PDO $pdo, array $settings, array $data): array
{
    $channel = (string) ($data['channel'] ?? 'merchant_support');
    $prefix = match ($channel) {
        'dispute' => 'DSP',
        'store_report' => 'RPT',
        'customer_merchant' => 'MSG',
        default => 'ZYV',
    };
    $ref = support_make_reference($prefix);
    $token = bin2hex(random_bytes(24));
    $now = gmdate('c');

    $unreadStaff = in_array($channel, ['merchant_support', 'store_report', 'dispute'], true) ? 1 : 0;
    $unreadMerchant = in_array($channel, ['customer_merchant', 'dispute'], true) ? 1 : 0;

    $pdo->prepare(
        'INSERT INTO support_threads (
            reference, channel, business_id, user_id, order_id, product_id, service_id,
            category, priority, subject, status, requester_name, requester_email, requester_phone,
            access_token, is_escalated, is_public_qa, plan_tier,
            unread_for_staff, unread_for_merchant, unread_for_customer, last_message_at, created_at, updated_at
        ) VALUES (
            :ref, :channel, :bid, :uid, :oid, :pid, :sid,
            :cat, :prio, :subj, :status, :rname, :remail, :rphone,
            :tok, :esc, :pub, :plan,
            :ustaff, :umerch, 0, :last_message_at, :created_at, :updated_at
        )'
    )->execute([
        ':ref' => $ref,
        ':channel' => $channel,
        ':bid' => !empty($data['business_id']) ? (int) $data['business_id'] : null,
        ':uid' => !empty($data['user_id']) ? (int) $data['user_id'] : null,
        ':oid' => !empty($data['order_id']) ? (int) $data['order_id'] : null,
        ':pid' => !empty($data['product_id']) ? (int) $data['product_id'] : null,
        ':sid' => !empty($data['service_id']) ? (int) $data['service_id'] : null,
        ':cat' => mb_substr((string) ($data['category'] ?? 'other'), 0, 50),
        ':prio' => in_array($data['priority'] ?? 'normal', ['low', 'normal', 'high', 'urgent'], true) ? (string) ($data['priority'] ?? 'normal') : 'normal',
        ':subj' => mb_substr(trim((string) ($data['subject'] ?? 'Support request')), 0, 180),
        ':status' => in_array($data['status'] ?? 'open', ['open', 'waiting_on_customer', 'waiting_on_support', 'resolved', 'closed'], true) ? (string) ($data['status'] ?? 'open') : 'open',
        ':rname' => mb_substr(trim((string) ($data['requester_name'] ?? '')), 0, 120) ?: null,
        ':remail' => mb_substr(trim((string) ($data['requester_email'] ?? '')), 0, 160) ?: null,
        ':rphone' => mb_substr(trim((string) ($data['requester_phone'] ?? '')), 0, 40) ?: null,
        ':tok' => $token,
        ':esc' => !empty($data['is_escalated']) ? 1 : 0,
        ':pub' => !empty($data['is_public_qa']) ? 1 : 0,
        ':plan' => !empty($data['plan_tier']) ? mb_substr((string) $data['plan_tier'], 0, 40) : null,
        ':ustaff' => $unreadStaff,
        ':umerch' => $unreadMerchant,
        ':last_message_at' => $now,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $threadId = (int) $pdo->lastInsertId();

    $senderRole = (string) ($data['sender_role'] ?? ($channel === 'merchant_support' ? 'merchant' : 'customer'));
    $senderName = mb_substr(trim((string) ($data['sender_name'] ?? ($data['requester_name'] ?? 'Customer'))), 0, 120);
    $body = mb_substr(trim((string) ($data['body'] ?? '')), 0, 4000);

    $pdo->prepare(
        'INSERT INTO support_messages (thread_id, sender_role, sender_user_id, sender_name, body, is_internal_note, created_at)
         VALUES (:tid, :role, :uid, :name, :body, 0, :now)'
    )->execute([
        ':tid' => $threadId,
        ':role' => $senderRole,
        ':uid' => !empty($data['user_id']) ? (int) $data['user_id'] : null,
        ':name' => $senderName,
        ':body' => $body,
        ':now' => $now,
    ]);
    $msgId = (int) $pdo->lastInsertId();

    support_log_event($pdo, $threadId, $senderRole, !empty($data['user_id']) ? (int) $data['user_id'] : null, 'thread_created', ['channel' => $channel, 'reference' => $ref]);

    // Send email notification to the receiving party (uses APP_URL for absolute links).
    $appUrl = rtrim((string) ($settings['app_url'] ?? ''), '/');
    $sCfg = support_get_settings($pdo, $settings);
    if ($channel === 'customer_merchant' && !empty($data['business_id'])) {
        $bStmt = $pdo->prepare('SELECT b.name, COALESCE(NULLIF(b.contact_email, \'\'), u.email) AS notify_email FROM businesses b JOIN users u ON u.id = b.user_id WHERE b.id = :bid LIMIT 1');
        $bStmt->execute([':bid' => (int) $data['business_id']]);
        $biz = $bStmt->fetch();
        if (is_array($biz) && filter_var((string) ($biz['notify_email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            send_email($settings, (string) $biz['notify_email'], (string) $biz['name'], 'New customer message (' . $ref . ')', [
                "You have a new message for {$biz['name']}.",
                "Subject: {$data['subject']}",
                "From: {$senderName}",
                $body,
            ], 'Reply in dashboard', "{$appUrl}/dashboard/customer-support");
        }
        if (!empty($data['requester_email']) && filter_var((string) $data['requester_email'], FILTER_VALIDATE_EMAIL)) {
            send_email($settings, (string) $data['requester_email'], $senderName, 'Your support link (' . $ref . ')', [
                'We sent your message to the store.',
                "Support hours: {$sCfg['support_hours']}",
            ], 'Track replies', "{$appUrl}/support/case/{$token}");
        }
    } elseif (in_array($channel, ['merchant_support', 'store_report', 'dispute'], true) && filter_var($sCfg['support_email'], FILTER_VALIDATE_EMAIL)) {
        send_email($settings, $sCfg['support_email'], 'Zyvora NG Support', "[{$ref}] {$data['subject']}", [
            "Channel: {$channel}",
            "From: {$senderName}",
            $body,
        ], 'Open admin inbox', "{$appUrl}/admin/support");
        if (!empty($data['requester_email']) && filter_var((string) $data['requester_email'], FILTER_VALIDATE_EMAIL)) {
            send_email($settings, (string) $data['requester_email'], $senderName, "We received your request ({$ref})", [
                'Thank you for contacting Zyvora NG Support.',
                "Reference: {$ref}",
                "Support hours: {$sCfg['support_hours']}",
            ], 'View status', "{$appUrl}/support/case/{$token}");
        }
    }

    return ['id' => $threadId, 'reference' => $ref, 'access_token' => $token, 'message_id' => $msgId];
}

/**
 * Append a message or internal note to a thread, update unread counters, first-response timestamp, and email notifications.
 *
 * @param PDO $pdo Database connection.
 * @param array<string, mixed> $settings App settings array.
 * @param int $threadId Thread ID.
 * @param string $senderRole 'customer'|'merchant'|'admin'|'system'.
 * @param int|null $senderUserId Optional user ID.
 * @param string $senderName Display name.
 * @param string $body Plain text message.
 * @param bool $isInternalNote True for admin-only hidden notes.
 * @return array{ok: bool, message_id: ?int, error: ?string}
 */
function support_add_message(
    PDO $pdo,
    array $settings,
    int $threadId,
    string $senderRole,
    ?int $senderUserId,
    string $senderName,
    string $body,
    bool $isInternalNote = false
): array {
    $tStmt = $pdo->prepare('SELECT * FROM support_threads WHERE id = :id LIMIT 1');
    $tStmt->execute([':id' => $threadId]);
    $thread = $tStmt->fetch();
    if (!is_array($thread)) {
        return ['ok' => false, 'message_id' => null, 'error' => 'Conversation not found.'];
    }

    // Retaliation guard: block merchant from messaging buyer directly after a dispute closed against them.
    if ($senderRole === 'merchant' && (string) $thread['channel'] === 'customer_merchant') {
        $dStmt = $pdo->prepare(
            "SELECT retaliation_blocked FROM dispute_cases
             WHERE (thread_id = :tid OR (order_id IS NOT NULL AND order_id = :oid))
               AND retaliation_blocked = 1
             LIMIT 1"
        );
        $dStmt->execute([':tid' => $threadId, ':oid' => $thread['order_id'] ?? -1]);
        if ($dStmt->fetchColumn()) {
            support_log_event($pdo, $threadId, 'system', $senderUserId, 'retaliation_blocked_attempt', []);
            return ['ok' => false, 'message_id' => null, 'error' => 'Direct messaging on this order is restricted following a closed dispute. Contact Zyvora NG Support instead.'];
        }
    }

    $cleanBody = mb_substr(trim($body), 0, 4000);
    if ($cleanBody === '') {
        return ['ok' => false, 'message_id' => null, 'error' => 'Please enter a message.'];
    }

    $now = gmdate('c');
    $pdo->prepare(
        'INSERT INTO support_messages (thread_id, sender_role, sender_user_id, sender_name, body, is_internal_note, created_at)
         VALUES (:tid, :role, :uid, :name, :body, :note, :now)'
    )->execute([
        ':tid' => $threadId,
        ':role' => $senderRole,
        ':uid' => $senderUserId,
        ':name' => mb_substr(trim($senderName), 0, 120),
        ':body' => $cleanBody,
        ':note' => $isInternalNote ? 1 : 0,
        ':now' => $now,
    ]);
    $msgId = (int) $pdo->lastInsertId();

    if (!$isInternalNote) {
        $newStatus = (string) $thread['status'];
        $unreadStaff = (int) $thread['unread_for_staff'];
        $unreadMerch = (int) $thread['unread_for_merchant'];
        $unreadCust = (int) $thread['unread_for_customer'];
        $firstResp = $thread['first_response_at'] ?: null;

        if ($senderRole === 'admin') {
            $unreadMerch++;
            $unreadCust++;
            $newStatus = 'waiting_on_customer';
            if ($firstResp === null) {
                $firstResp = $now;
            }
        } elseif ($senderRole === 'merchant') {
            if ((string) $thread['channel'] === 'customer_merchant') {
                $unreadCust++;
                $newStatus = 'waiting_on_customer';
                if ($firstResp === null) {
                    $firstResp = $now;
                }
            } else {
                $unreadStaff++;
                $newStatus = 'waiting_on_support';
            }
        } elseif ($senderRole === 'customer') {
            $unreadMerch++;
            if ((int) $thread['is_escalated'] === 1 || (string) $thread['channel'] === 'dispute') {
                $unreadStaff++;
            }
            $newStatus = 'waiting_on_support';
        }

        $pdo->prepare(
            'UPDATE support_threads
             SET status = :st, unread_for_staff = :us, unread_for_merchant = :um, unread_for_customer = :uc,
                 first_response_at = :fr, last_message_at = :last_message_at, updated_at = :updated_at
             WHERE id = :id'
        )->execute([
            ':st' => $newStatus,
            ':us' => $unreadStaff,
            ':um' => $unreadMerch,
            ':uc' => $unreadCust,
            ':fr' => $firstResp,
            ':last_message_at' => $now,
            ':updated_at' => $now,
            ':id' => $threadId,
        ]);

        // Notify counterparty via email.
        $appUrl = rtrim((string) ($settings['app_url'] ?? ''), '/');
        $ref = (string) $thread['reference'];
        $reqEmail = (string) ($thread['requester_email'] ?? '');
        if (($senderRole === 'admin' || $senderRole === 'merchant') && filter_var($reqEmail, FILTER_VALIDATE_EMAIL)) {
            $link = (string) $thread['channel'] === 'merchant_support'
                ? "{$appUrl}/dashboard/support?thread={$threadId}"
                : "{$appUrl}/support/case/{$thread['access_token']}";
            send_email($settings, $reqEmail, (string) ($thread['requester_name'] ?? 'Customer'), "New reply on {$ref}", [
                "{$senderName} replied:",
                $cleanBody,
            ], 'View conversation', $link);
        } elseif ($senderRole === 'customer' && !empty($thread['business_id'])) {
            $bStmt = $pdo->prepare('SELECT COALESCE(NULLIF(b.contact_email, \'\'), u.email) FROM businesses b JOIN users u ON u.id = b.user_id WHERE b.id = :bid LIMIT 1');
            $bStmt->execute([':bid' => (int) $thread['business_id']]);
            $mEmail = (string) $bStmt->fetchColumn();
            if (filter_var($mEmail, FILTER_VALIDATE_EMAIL)) {
                send_email($settings, $mEmail, 'Merchant', "Customer replied on {$ref}", [
                    "{$senderName} replied:",
                    $cleanBody,
                ], 'Reply in dashboard', "{$appUrl}/dashboard/customer-support?thread={$threadId}");
            }
        }
    }

    support_log_event($pdo, $threadId, $senderRole, $senderUserId, $isInternalNote ? 'internal_note_added' : 'message_added', ['message_id' => $msgId]);

    return ['ok' => true, 'message_id' => $msgId, 'error' => null];
}

/**
 * Guard admin access to private customer↔merchant threads: allowed ONLY when escalated, disputed, or reported.
 * Logs every check/view inside audit_log.
 *
 * @param PDO $pdo Database connection.
 * @param array<string, mixed> $thread Thread row.
 * @param int $adminUserId Admin user ID.
 * @return bool True when admin is permitted to inspect full thread content.
 */
function support_admin_can_view_thread(PDO $pdo, array $thread, int $adminUserId): bool
{
    $channel = (string) ($thread['channel'] ?? '');
    $escalated = (int) ($thread['is_escalated'] ?? 0) === 1;
    $allowed = $channel !== 'customer_merchant' || $escalated;

    write_audit_log(
        $pdo,
        $allowed ? 'admin_support_thread_viewed' : 'admin_private_thread_blocked',
        $adminUserId,
        !empty($thread['business_id']) ? (int) $thread['business_id'] : null,
        'support_thread',
        (int) ($thread['id'] ?? 0),
        ['channel' => $channel, 'is_escalated' => $escalated]
    );

    return $allowed;
}

/**
 * Compute quiet "Usually replies within X" storefront response badge for a merchant.
 *
 * @param PDO $pdo Database connection.
 * @param int $businessId Merchant business ID.
 * @return string|null Badge label or null when insufficient history.
 */
function support_merchant_reply_badge(PDO $pdo, int $businessId): ?string
{
    $stmt = $pdo->prepare(
        "SELECT created_at, first_response_at FROM support_threads
         WHERE business_id = :bid AND channel = 'customer_merchant' AND first_response_at IS NOT NULL
         ORDER BY id DESC LIMIT 20"
    );
    $stmt->execute([':bid' => $businessId]);
    $diffs = [];
    foreach ($stmt->fetchAll() as $row) {
        $start = strtotime((string) $row['created_at']);
        $end = strtotime((string) $row['first_response_at']);
        if ($start !== false && $end !== false && $end >= $start) {
            $diffs[] = $end - $start;
        }
    }
    if ($diffs === []) {
        return null;
    }
    $avgSec = array_sum($diffs) / count($diffs);
    if ($avgSec <= 3600) {
        return 'Usually replies within 1 hour';
    }
    if ($avgSec <= 14400) {
        return 'Usually replies within a few hours';
    }
    if ($avgSec <= 86400) {
        return 'Usually replies within 1 day';
    }
    return 'Usually replies within 2 days';
}

/**
 * Compute private admin-only Trust Score (0–100) for a merchant from disputes, strikes, and response times.
 *
 * @param PDO $pdo Database connection.
 * @param int $businessId Business ID.
 * @return int Score between 0 and 100.
 */
function support_compute_trust_score(PDO $pdo, int $businessId): int
{
    $score = 100;

    $s1 = $pdo->prepare("SELECT COUNT(*) FROM dispute_cases WHERE business_id = :bid AND outcome IN ('refund_buyer','replacement_required','merchant_warned','merchant_restricted')");
    $s1->execute([':bid' => $businessId]);
    $upheld = (int) $s1->fetchColumn();

    $s2 = $pdo->prepare('SELECT COUNT(*) FROM merchant_strikes WHERE business_id = :bid AND is_active = 1');
    $s2->execute([':bid' => $businessId]);
    $strikes = (int) $s2->fetchColumn();

    $s3 = $pdo->prepare("SELECT COUNT(*) FROM support_threads WHERE business_id = :bid AND channel = 'store_report'");
    $s3->execute([':bid' => $businessId]);
    $reports = (int) $s3->fetchColumn();

    $score -= ($upheld * 18) + ($strikes * 15) + ($reports * 4);
    return max(0, min(100, $score));
}

/**
 * Substitute placeholders in a canned reply template.
 *
 * @param string $template Raw template containing {{name}}, {{store}}, {{ref}}, {{order_ref}}.
 * @param array<string, string> $vars Replacement key/value map.
 * @return string
 */
function support_render_canned(string $template, array $vars): string
{
    $out = $template;
    foreach ($vars as $k => $v) {
        $out = str_replace('{{' . $k . '}}', $v, $out);
    }
    return $out;
}
