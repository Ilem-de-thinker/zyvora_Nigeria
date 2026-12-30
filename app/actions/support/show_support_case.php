<?php
declare(strict_types=1);

/**
 * Purpose: Random-token public conversation & dispute timeline page for buyers/reporters at GET /support/case/{token}.
 * Inputs: $params['token'] (48-hex-char secret random token).
 * Outputs: Renders support/case_view.php (never shows internal admin notes). Returns 404 for invalid tokens.
 * Security notes: Strict token lookup with zero ID enumeration; clears unread_for_customer; hides is_internal_note=1.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $token = strtolower(trim((string) ($params['token'] ?? '')));
    if (preg_match('/^[a-f0-9]{32,64}$/', $token) !== 1) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name']]);
        return;
    }

    $tStmt = $pdo->prepare(
        'SELECT t.*, b.name AS business_name, b.slug AS business_slug, b.whatsapp_number AS business_whatsapp
         FROM support_threads t
         LEFT JOIN businesses b ON b.id = t.business_id
         WHERE t.access_token = :tok LIMIT 1'
    );
    $tStmt->execute([':tok' => $token]);
    $thread = $tStmt->fetch();
    if (!is_array($thread)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name']]);
        return;
    }

    $pdo->prepare('UPDATE support_threads SET unread_for_customer = 0 WHERE id = :id')->execute([':id' => (int) $thread['id']]);

    $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE thread_id = :tid AND is_internal_note = 0 ORDER BY id ASC');
    $mStmt->execute([':tid' => (int) $thread['id']]);
    $messages = $mStmt->fetchAll();

    $aStmt = $pdo->prepare('SELECT id, message_id, original_name, mime_type, file_size, created_at FROM support_attachments WHERE thread_id = :tid ORDER BY id ASC');
    $aStmt->execute([':tid' => (int) $thread['id']]);
    $attachments = $aStmt->fetchAll();

    $dStmt = $pdo->prepare('SELECT * FROM dispute_cases WHERE thread_id = :tid LIMIT 1');
    $dStmt->execute([':tid' => (int) $thread['id']]);
    $dispute = $dStmt->fetch() ?: null;

    $eStmt = $pdo->prepare('SELECT event_type, actor_role, created_at FROM support_events WHERE thread_id = :tid ORDER BY id ASC');
    $eStmt->execute([':tid' => (int) $thread['id']]);
    $events = $eStmt->fetchAll();

    $order = null;
    if (!empty($thread['order_id'])) {
        $oStmt = $pdo->prepare('SELECT order_number AS reference, status, total_kobo, status AS payment_status, created_at FROM orders WHERE id = :oid LIMIT 1');
        $oStmt->execute([':oid' => (int) $thread['order_id']]);
        $order = $oStmt->fetch() ?: null;
    }

    echo render_view((string) $settings['paths']['views'], 'support/case_view', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Case ' . (string) $thread['reference'] . ' — ' . (string) $settings['app_name'],
        'baseDomain' => (string) $settings['base_domain'],
        'brand' => $settings['brand'],
        'thread' => $thread,
        'messages' => $messages,
        'attachments' => $attachments,
        'dispute' => is_array($dispute) ? $dispute : null,
        'events' => $events,
        'order' => is_array($order) ? $order : null,
        'supportCfg' => support_get_settings($pdo, $settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
