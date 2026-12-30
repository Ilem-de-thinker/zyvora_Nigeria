<?php
declare(strict_types=1);

/**
 * Purpose: Publish validated draft_json to published_json, snapshot page_versions (last 10), and rebuild CSS cache.
 * Inputs: POST /dashboard/page/publish with csrf_token.
 * Outputs: JSON {ok, published_at, version_number, versions}.
 * Security notes: Guarded by require_merchant(), CSRF verified, business_id scoped, re-validates draft before publishing.
 * Uses: require_merchant, verify_csrf_token, load_page_settings, validate_page_settings, clear_page_css_cache, cache_page_css.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $type = (string) ($business['type'] ?? 'store') === 'business' ? 'business' : 'store';

    $rawBody = file_get_contents('php://input');
    $payload = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
    if (!is_array($payload)) {
        $payload = $_POST;
    }
    $csrf = (string) ($payload['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Your session expired. Refresh and try again.'], 403);
        return;
    }

    $current = load_page_settings($pdo, $business, 'draft');
    $validated = validate_page_settings($current['data'], $type, $business);
    if (!$validated['ok']) {
        json_response([
            'ok' => false,
            'error' => (string) reset($validated['errors']),
            'errors' => $validated['errors'],
        ], 422);
        return;
    }

    $data = $validated['data'];
    $json = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $now = gmdate('Y-m-d\TH:i:s\Z');

    $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(version_number), 0) FROM page_versions WHERE business_id = :business_id');
    $maxStmt->execute([':business_id' => $businessId]);
    $nextVersion = ((int) $maxStmt->fetchColumn()) + 1;

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO page_versions (business_id, version_number, snapshot_json, created_by, created_at)
             VALUES (:business_id, :version_number, :snapshot_json, :created_by, :created_at)'
        )->execute([
            ':business_id' => $businessId,
            ':version_number' => $nextVersion,
            ':snapshot_json' => $json,
            ':created_by' => (int) $user['id'],
            ':created_at' => $now,
        ]);

        // Keep only the 10 most recent published versions per business.
        $pdo->prepare(
            'DELETE FROM page_versions
             WHERE business_id = :business_id
               AND id NOT IN (
                   SELECT id FROM page_versions WHERE business_id = :bid2 ORDER BY id DESC LIMIT 10
               )'
        )->execute([':business_id' => $businessId, ':bid2' => $businessId]);

        $pdo->prepare(
            'UPDATE page_settings
             SET published_json = :published_json, published_at = :published_at, updated_at = :updated_at
             WHERE business_id = :business_id'
        )->execute([
            ':published_json' => $json,
            ':published_at' => $now,
            ':updated_at' => $now,
            ':business_id' => $businessId,
        ]);

        // Keep legacy summary columns in businesses aligned for explore/cards/SEO fallbacks.
        $style = $data['style'];
        $ps = $data['settings'];
        $pdo->prepare(
            'UPDATE businesses
             SET brand_color = :brand_color, bg_tone = :bg_tone, font_choice = :font_choice,
                 announcement_text = :announcement_text, footer_note = :footer_note,
                 instagram_url = :instagram_url, tiktok_url = :tiktok_url, facebook_url = :facebook_url,
                 updated_at = :updated_at
             WHERE id = :id'
        )->execute([
            ':brand_color' => (string) $style['brand_color'],
            ':bg_tone' => (string) $style['bg_tone'],
            ':font_choice' => (string) $style['font_choice'],
            ':announcement_text' => (string) $ps['announcement_text'],
            ':footer_note' => (string) $ps['footer_note'],
            ':instagram_url' => (string) $ps['instagram_url'],
            ':tiktok_url' => (string) $ps['tiktok_url'],
            ':facebook_url' => (string) $ps['facebook_url'],
            ':updated_at' => $now,
            ':id' => $businessId,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        write_log((string) $settings['paths']['logs'], 'ERROR', 'Page publish failed', ['business_id' => $businessId, 'error' => $e->getMessage()]);
        json_response(['ok' => false, 'error' => 'Could not publish right now. Please try again.'], 500);
        return;
    }

    $root = (string) $settings['paths']['root'];
    clear_page_css_cache($root, $businessId);
    cache_page_css($root, $businessId, $data);

    $verStmt = $pdo->prepare('SELECT id, version_number, created_at FROM page_versions WHERE business_id = :business_id ORDER BY id DESC LIMIT 10');
    $verStmt->execute([':business_id' => $businessId]);

    json_response([
        'ok' => true,
        'published_at' => $now,
        'version_number' => $nextVersion,
        'versions' => $verStmt->fetchAll() ?: [],
    ]);
};
