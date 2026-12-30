<?php
declare(strict_types=1);

/**
 * Purpose: Save an editable legal page (terms, privacy, refund) from modal at POST /admin/legal/save.
 * Inputs: $_POST (slug, title, content, csrf_token).
 * Outputs: Upserts legal_pages row, logs audit entry, and redirects to /admin/legal.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); slug allowlisted; stored as plain text (escaped on public view).
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
    $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 120);
    $content = mb_substr(trim((string) ($_POST['content'] ?? '')), 0, 20000);

    if (!in_array($slug, ['terms', 'privacy', 'refund'], true) || $title === '') {
        set_flash_message('error', 'Choose a valid legal page and enter a title.');
        redirect_to('/admin/legal');
    }

    $now = gmdate('c');
    $pdo->prepare(
        db_upsert_sql(
            $pdo,
            'legal_pages',
            ['slug', 'title', 'content', 'updated_by', 'updated_at'],
            [':slug', ':title', ':content', ':uid', ':now'],
            ['slug'],
            ['title', 'content', 'updated_by', 'updated_at']
        )
    )->execute([
        ':slug' => $slug,
        ':title' => $title,
        ':content' => $content,
        ':uid' => (int) $admin['id'],
        ':now' => $now,
    ]);

    write_audit_log($pdo, 'legal_page.updated', (int) $admin['id'], null, 'legal_page', null, [
        'slug' => $slug,
        'title' => $title,
    ]);

    set_flash_message('success', 'Legal page saved.');
    redirect_to('/admin/legal');
};
