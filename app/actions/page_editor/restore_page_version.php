<?php
declare(strict_types=1);

/**
 * Purpose: Restore one saved page_versions snapshot back into the merchant's draft at POST /dashboard/page/restore.
 * Inputs: POST with csrf_token and version_id (int).
 * Outputs: JSON {ok, draft, revision, version_number} or 404 when version is missing or belongs to another merchant.
 * Security notes: Guarded by require_merchant(), CSRF verified, strictly scoped by business_id (404 on foreign ID).
 * Uses: require_merchant, verify_csrf_token, load_page_settings, validate_page_settings.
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

    $versionId = (int) ($payload['version_id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT id, version_number, snapshot_json
         FROM page_versions
         WHERE id = :id AND business_id = :business_id
         LIMIT 1'
    );
    $stmt->execute([':id' => $versionId, ':business_id' => $businessId]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        json_response(['ok' => false, 'error' => 'Version not found.'], 404);
        return;
    }

    $decoded = json_decode((string) $row['snapshot_json'], true);
    $validated = validate_page_settings($decoded, $type, $business);
    $current = load_page_settings($pdo, $business, 'draft');
    $newRevision = $current['revision'] + 1;
    $now = gmdate('Y-m-d\TH:i:s\Z');
    $json = (string) json_encode($validated['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $pdo->prepare(
        'UPDATE page_settings
         SET draft_json = :draft_json, revision = :revision, updated_at = :updated_at
         WHERE business_id = :business_id'
    )->execute([
        ':draft_json' => $json,
        ':revision' => $newRevision,
        ':updated_at' => $now,
        ':business_id' => $businessId,
    ]);

    json_response([
        'ok' => true,
        'version_number' => (int) $row['version_number'],
        'revision' => $newRevision,
        'draft' => $validated['data'],
    ]);
};
