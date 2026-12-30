<?php
declare(strict_types=1);

/**
 * Purpose: Unified Admin Support Area at GET /admin/support with tabs:
 *          Merchant tickets, Disputes, Reports, Help centre, Canned replies, Settings.
 * Inputs: $_GET (tab, status, category, priority, plan, q, thread, dispute).
 * Outputs: Renders admin/support.php with metrics, SLA overdue flags, side-by-side dispute review, and Trust Scores.
 * Security notes: Guarded by require_admin(); enforces support_admin_can_view_thread() on private customer↔merchant threads.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    $tab = trim((string) ($_GET['tab'] ?? 'tickets'));
    if (!in_array($tab, ['tickets', 'disputes', 'reports', 'help', 'canned', 'settings'], true)) {
        $tab = 'tickets';
    }

    $supportCfg = support_get_settings($pdo, $settings);
    $statusFilter = trim((string) ($_GET['status'] ?? ''));
    $catFilter = trim((string) ($_GET['category'] ?? ''));
    $prioFilter = trim((string) ($_GET['priority'] ?? ''));
    $planFilter = trim((string) ($_GET['plan'] ?? ''));
    $searchQ = trim((string) ($_GET['q'] ?? ''));
    $selectedThreadId = (int) ($_GET['thread'] ?? 0);

    // Metrics across all support channels.
    $metrics = [
        'open_tickets' => (int) $pdo->query("SELECT COUNT(*) FROM support_threads WHERE channel = 'merchant_support' AND status IN ('open','waiting_on_support')")->fetchColumn(),
        'open_disputes' => (int) $pdo->query("SELECT COUNT(*) FROM dispute_cases WHERE status NOT IN ('resolved','closed')")->fetchColumn(),
        'open_reports' => (int) $pdo->query("SELECT COUNT(*) FROM support_threads WHERE channel = 'store_report' AND status IN ('open','waiting_on_support')")->fetchColumn(),
        'avg_first_response_hrs' => 0.0,
    ];
    $frRows = $pdo->query("SELECT created_at, first_response_at FROM support_threads WHERE channel = 'merchant_support' AND first_response_at IS NOT NULL ORDER BY id DESC LIMIT 50")->fetchAll();
    if ($frRows !== []) {
        $sum = 0.0;
        $cnt = 0;
        foreach ($frRows as $r) {
            $a = strtotime((string) $r['created_at']);
            $b = strtotime((string) $r['first_response_at']);
            if ($a && $b && $b >= $a) {
                $sum += ($b - $a) / 3600;
                $cnt++;
            }
        }
        if ($cnt > 0) {
            $metrics['avg_first_response_hrs'] = round($sum / $cnt, 1);
        }
    }

    // Load filtered tickets/reports list.
    $channelForTab = $tab === 'reports' ? 'store_report' : ($tab === 'disputes' ? 'dispute' : 'merchant_support');
    $sql = 'SELECT t.*, b.name AS business_name, b.slug AS business_slug, u.name AS assigned_name
            FROM support_threads t
            LEFT JOIN businesses b ON b.id = t.business_id
            LEFT JOIN users u ON u.id = t.assigned_admin_id
            WHERE t.channel = :ch';
    $bind = [':ch' => $channelForTab];
    if ($statusFilter !== '') {
        $sql .= ' AND t.status = :st';
        $bind[':st'] = $statusFilter;
    }
    if ($catFilter !== '') {
        $sql .= ' AND t.category = :cat';
        $bind[':cat'] = $catFilter;
    }
    if ($prioFilter !== '') {
        $sql .= ' AND t.priority = :pr';
        $bind[':pr'] = $prioFilter;
    }
    if ($planFilter !== '') {
        $sql .= ' AND t.plan_tier = :pl';
        $bind[':pl'] = $planFilter;
    }
    if ($searchQ !== '') {
        $sql .= ' AND (LOWER(t.reference) LIKE :q OR LOWER(t.subject) LIKE :q OR LOWER(COALESCE(b.name,\'\')) LIKE :q OR LOWER(COALESCE(t.requester_email,\'\')) LIKE :q)';
        $bind[':q'] = '%' . mb_strtolower($searchQ) . '%';
    }
    $sql .= ' ORDER BY t.unread_for_staff DESC, t.last_message_at DESC';
    $tStmt = $pdo->prepare($sql);
    $tStmt->execute($bind);
    $threads = $tStmt->fetchAll();

    // Active thread detail (with strict private-thread access guard!).
    $activeThread = null;
    $messages = [];
    $attachments = [];
    $activeDispute = null;
    $activeOrder = null;
    $activeTrustScore = null;
    $activeStrikes = [];
    $accessBlocked = false;

    if ($selectedThreadId > 0) {
        $oneStmt = $pdo->prepare(
            'SELECT t.*, b.name AS business_name, b.slug AS business_slug, b.account_status AS business_account_status
             FROM support_threads t
             LEFT JOIN businesses b ON b.id = t.business_id
             WHERE t.id = :id LIMIT 1'
        );
        $oneStmt->execute([':id' => $selectedThreadId]);
        $cand = $oneStmt->fetch();
        if (is_array($cand)) {
            if (!support_admin_can_view_thread($pdo, $cand, (int) $admin['id'])) {
                $accessBlocked = true;
            } else {
                $activeThread = $cand;
                $pdo->prepare('UPDATE support_threads SET unread_for_staff = 0 WHERE id = :id')->execute([':id' => $selectedThreadId]);
                $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE thread_id = :tid ORDER BY id ASC');
                $mStmt->execute([':tid' => $selectedThreadId]);
                $messages = $mStmt->fetchAll();
                $aStmt = $pdo->prepare('SELECT id, message_id, original_name, mime_type, file_size FROM support_attachments WHERE thread_id = :tid ORDER BY id ASC');
                $aStmt->execute([':tid' => $selectedThreadId]);
                $attachments = $aStmt->fetchAll();
                $dStmt = $pdo->prepare('SELECT * FROM dispute_cases WHERE thread_id = :tid LIMIT 1');
                $dStmt->execute([':tid' => $selectedThreadId]);
                $activeDispute = $dStmt->fetch() ?: null;
                if (!empty($cand['order_id'])) {
                    $oStmt = $pdo->prepare('SELECT *, order_number AS reference, status AS payment_status FROM orders WHERE id = :oid LIMIT 1');
                    $oStmt->execute([':oid' => (int) $cand['order_id']]);
                    $activeOrder = $oStmt->fetch() ?: null;
                }
                if (!empty($cand['business_id'])) {
                    $activeTrustScore = support_compute_trust_score($pdo, (int) $cand['business_id']);
                    $sStmt = $pdo->prepare('SELECT * FROM merchant_strikes WHERE business_id = :bid ORDER BY id DESC');
                    $sStmt->execute([':bid' => (int) $cand['business_id']]);
                    $activeStrikes = $sStmt->fetchAll();
                }
            }
        }
    }

    $admins = $pdo->query("SELECT id, name, email FROM users WHERE role = 'admin' ORDER BY name ASC")->fetchAll();
    $helpArticles = $pdo->query('SELECT * FROM help_articles ORDER BY category ASC, title ASC')->fetchAll();
    $cannedReplies = $pdo->query("SELECT * FROM canned_replies WHERE scope = 'admin' ORDER BY id ASC")->fetchAll();
    $disputesList = $pdo->query(
        'SELECT d.*, t.reference, t.subject, t.status AS thread_status, b.name AS business_name, o.order_number AS order_ref, o.total_kobo
         FROM dispute_cases d
         JOIN support_threads t ON t.id = d.thread_id
         JOIN businesses b ON b.id = d.business_id
         LEFT JOIN orders o ON o.id = d.order_id
         ORDER BY d.id DESC'
    )->fetchAll();

    echo render_view((string) $settings['paths']['views'], 'admin/support', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Support Hub — Admin',
        'activeSection' => 'support',
        'admin' => $admin,
        'tab' => $tab,
        'metrics' => $metrics,
        'supportCfg' => $supportCfg,
        'threads' => $threads,
        'disputesList' => $disputesList,
        'activeThread' => $activeThread,
        'activeDispute' => is_array($activeDispute) ? $activeDispute : null,
        'activeOrder' => is_array($activeOrder) ? $activeOrder : null,
        'activeTrustScore' => $activeTrustScore,
        'activeStrikes' => $activeStrikes,
        'accessBlocked' => $accessBlocked,
        'messages' => $messages,
        'attachments' => $attachments,
        'admins' => $admins,
        'helpArticles' => $helpArticles,
        'cannedReplies' => $cannedReplies,
        'filters' => [
            'status' => $statusFilter,
            'category' => $catFilter,
            'priority' => $prioFilter,
            'plan' => $planFilter,
            'q' => $searchQ,
        ],
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
