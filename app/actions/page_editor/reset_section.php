<?php
declare(strict_types=1);

/**
 * Purpose: Reset one whitelisted section in the merchant's draft back to its default values at POST /dashboard/page/reset-section.
 * Inputs: POST with csrf_token and section_key (string).
 * Outputs: JSON {ok, draft, revision, section}.
 * Security notes: Guarded by require_merchant(), CSRF verified, section_key validated against allowlist.
 * Uses: require_merchant, verify_csrf_token, get_allowed_page_sections, get_default_section_entry, load_page_settings.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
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

    $sectionKey = (string) ($payload['section_key'] ?? '');
    $allowed = get_allowed_page_sections($type);
    if (!isset($allowed[$sectionKey])) {
        json_response(['ok' => false, 'error' => 'Unknown section.'], 404);
        return;
    }

    $current = load_page_settings($pdo, $business, 'draft');
    $draft = $current['data'];
    $defaultEntry = get_default_section_entry($sectionKey, $business);

    foreach ($draft['sections'] as $idx => $sec) {
        if (($sec['key'] ?? '') === $sectionKey) {
            $draft['sections'][$idx] = $defaultEntry;
            break;
        }
    }

    $newRevision = $current['revision'] + 1;
    $now = gmdate('Y-m-d\TH:i:s\Z');
    $pdo->prepare(
        'UPDATE page_settings SET draft_json = :draft_json, revision = :revision, updated_at = :updated_at WHERE business_id = :business_id'
    )->execute([
        ':draft_json' => (string) json_encode($draft, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ':revision' => $newRevision,
        ':updated_at' => $now,
        ':business_id' => $businessId,
    ]);

    json_response(['ok' => true, 'revision' => $newRevision, 'draft' => $draft, 'section' => $defaultEntry]);
};
