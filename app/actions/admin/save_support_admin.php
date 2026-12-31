<?php
declare(strict_types=1);

/**
 * Purpose: Admin Help Centre CRUD, Canned Replies CRUD, and Support Policy Settings at POST /admin/support/admin.
 * Inputs: $_POST (csrf_token, section=help|canned|settings, ...).
 * Outputs: Updates help_articles, canned_replies, or platform_settings and redirects to the active tab.
 * Security notes: Guarded by require_admin(), CSRF check, prepared SQL only.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);
    $section = trim((string) ($_POST['section'] ?? 'settings'));
    $now = gmdate('c');

    if ($section === 'help') {
        $id = (int) ($_POST['article_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $cat = trim((string) ($_POST['category'] ?? 'other'));
        $summary = trim((string) ($_POST['summary'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        $published = !empty($_POST['is_published']) ? 1 : 0;
        $slug = make_slug($title);

        if ($title === '' || $body === '') {
            set_flash_message('error', 'Title and body are required.');
            redirect_to('/admin/support?tab=help');
        }
        if ($id > 0) {
            $pdo->prepare('UPDATE help_articles SET category = :c, title = :t, summary = :s, body = :b, is_published = :p, updated_at = :now WHERE id = :id')
                ->execute([':c' => $cat, ':t' => $title, ':s' => $summary, ':b' => $body, ':p' => $published, ':now' => $now, ':id' => $id]);
        } else {
            $pdo->prepare('INSERT INTO help_articles (slug, category, title, summary, body, is_published, created_at, updated_at) VALUES (:sl, :c, :t, :s, :b, :p, :created_at, :updated_at)')
                ->execute([':sl' => $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4), ':c' => $cat, ':t' => $title, ':s' => $summary, ':b' => $body, ':p' => $published, ':created_at' => $now, ':updated_at' => $now]);
        }
        set_flash_message('success', 'Help article saved.');
        redirect_to('/admin/support?tab=help');
    }

    if ($section === 'canned') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        $delId = (int) ($_POST['delete_id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM canned_replies WHERE id = :id AND scope = 'admin'")->execute([':id' => $delId]);
            set_flash_message('success', 'Canned reply deleted.');
        } elseif ($title !== '' && $body !== '') {
            $pdo->prepare("INSERT INTO canned_replies (scope, business_id, title, body, created_at, updated_at) VALUES ('admin', NULL, :t, :b, :created_at, :updated_at)")
                ->execute([':t' => mb_substr($title, 0, 80), ':b' => mb_substr($body, 0, 1500), ':created_at' => $now, ':updated_at' => $now]);
            set_flash_message('success', 'Canned reply added.');
        }
        redirect_to('/admin/support?tab=canned');
    }

    // Settings update (support email, WhatsApp, working hours, SLA & dispute windows).
    $keys = [
        'support_email',
        'support_whatsapp',
        'support_hours',
        'sla_first_response_hours',
        'sla_resolution_hours',
        'escalation_after_hours',
        'dispute_window_hours',
    ];
    $stmt = $pdo->prepare(
        db_upsert_sql(
            $pdo,
            'platform_settings',
            ['setting_key', 'setting_value', 'updated_at'],
            [':k', ':v', ':now'],
            ['setting_key'],
            ['setting_value', 'updated_at']
        )
    );
    foreach ($keys as $k) {
        $val = trim((string) ($_POST[$k] ?? ''));
        $stmt->execute([':k' => $k, ':v' => $val, ':now' => $now]);
    }
    write_audit_log($pdo, 'support_settings_updated', (int) $admin['id'], null, 'platform_settings', 0, []);
    set_flash_message('success', 'Support settings saved.');
    redirect_to('/admin/support?tab=settings');
};
