<?php
declare(strict_types=1);

/**
 * Purpose: Channel A Merchant-to-Zyvora Support dashboard at GET /dashboard/support.
 * Inputs: $_GET (status, thread).
 * Outputs: Renders dashboard/support.php with tickets, active thread, attachments, WhatsApp prefilled link, and working hours.
 * Security notes: Guarded by require_merchant(); strictly scoped to business_id + channel='merchant_support'; returns 404 on foreign thread IDs; hides internal notes.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $bizId = (int) $business['id'];
    $statusFilter = trim((string) ($_GET['status'] ?? ''));
    $threadId = (int) ($_GET['thread'] ?? 0);

    $sql = "SELECT * FROM support_threads WHERE business_id = :bid AND channel = 'merchant_support'";
    $bind = [':bid' => $bizId];
    if (in_array($statusFilter, ['open', 'waiting_on_customer', 'waiting_on_support', 'resolved', 'closed'], true)) {
        $sql .= ' AND status = :st';
        $bind[':st'] = $statusFilter;
    }
    $sql .= ' ORDER BY last_message_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $tickets = $stmt->fetchAll();

    $activeThread = null;
    $messages = [];
    $attachments = [];
    if ($threadId > 0) {
        $tStmt = $pdo->prepare("SELECT * FROM support_threads WHERE id = :id AND business_id = :bid AND channel = 'merchant_support' LIMIT 1");
        $tStmt->execute([':id' => $threadId, ':bid' => $bizId]);
        $activeThread = $tStmt->fetch() ?: null;
        if (!is_array($activeThread)) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name']]);
            return;
        }
        $pdo->prepare('UPDATE support_threads SET unread_for_merchant = 0 WHERE id = :id')->execute([':id' => $threadId]);
        $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE thread_id = :tid AND is_internal_note = 0 ORDER BY id ASC');
        $mStmt->execute([':tid' => $threadId]);
        $messages = $mStmt->fetchAll();
        $aStmt = $pdo->prepare('SELECT id, message_id, original_name, mime_type, file_size FROM support_attachments WHERE thread_id = :tid ORDER BY id ASC');
        $aStmt->execute([':tid' => $threadId]);
        $attachments = $aStmt->fetchAll();
    }

    $supportCfg = support_get_settings($pdo, $settings);
    $planInfo = get_merchant_plan($settings, $pdo, $bizId);
    $waRef = is_array($activeThread) ? (string) $activeThread['reference'] : 'new ticket';
    $waText = "Hello Zyvora NG Support, I need help with {$business['name']} (Plan: {$planInfo['name']}, Ref: {$waRef}).";
    $waUrl = $supportCfg['support_whatsapp'] !== '' ? make_whatsapp_link($supportCfg['support_whatsapp'], $waText) : '';

    echo render_view((string) $settings['paths']['views'], 'dashboard/support', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Support — ' . (string) $business['name'],
        'activeSection' => 'support',
        'user' => $user,
        'business' => $business,
        'tickets' => $tickets,
        'activeThread' => $activeThread,
        'messages' => $messages,
        'attachments' => $attachments,
        'statusFilter' => $statusFilter,
        'supportCfg' => $supportCfg,
        'waSupportUrl' => $waUrl,
        'planName' => (string) ($planInfo['name'] ?? 'Starter'),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
