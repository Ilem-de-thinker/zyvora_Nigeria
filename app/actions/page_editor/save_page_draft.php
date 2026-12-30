<?php
declare(strict_types=1);

/**
 * Purpose: Validate and autosave draft page_settings JSON with optimistic revision conflict check at POST /dashboard/page/draft.
 * Inputs: JSON or form POST with csrf_token, revision (int), draft (array/JSON string).
 * Outputs: JSON {ok, revision, updated_at, draft, errors}.
 * Security notes: Guarded by require_merchant(), CSRF verified, business_id scoped, strict validate_page_settings().
 * Uses: require_merchant, verify_csrf_token, load_page_settings, validate_page_settings, json_response.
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

    $current = load_page_settings($pdo, $business, 'draft');
    $clientRevision = (int) ($payload['revision'] ?? 0);
    if ($clientRevision > 0 && $clientRevision !== $current['revision']) {
        json_response([
            'ok' => false,
            'conflict' => true,
            'revision' => $current['revision'],
            'error' => 'This page was updated in another tab. Reload to keep the latest version.',
        ], 409);
        return;
    }

    $draftInput = $payload['draft'] ?? null;
    if (is_string($draftInput)) {
        $draftInput = json_decode($draftInput, true);
    }

    $validated = validate_page_settings($draftInput, $type, $business);
    if (!$validated['ok']) {
        json_response([
            'ok' => false,
            'error' => (string) reset($validated['errors']),
            'errors' => $validated['errors'],
        ], 422);
        return;
    }

    $newRevision = $current['revision'] + 1;
    $now = gmdate('Y-m-d\TH:i:s\Z');
    $json = (string) json_encode($validated['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare(
        'UPDATE page_settings
         SET draft_json = :draft_json, revision = :revision, updated_at = :updated_at
         WHERE business_id = :business_id AND revision = :expected_rev'
    );
    $stmt->execute([
        ':draft_json' => $json,
        ':revision' => $newRevision,
        ':updated_at' => $now,
        ':business_id' => $businessId,
        ':expected_rev' => $current['revision'],
    ]);

    if ($stmt->rowCount() === 0) {
        json_response([
            'ok' => false,
            'conflict' => true,
            'error' => 'This page was updated in another tab. Reload before saving.',
        ], 409);
        return;
    }

    json_response([
        'ok' => true,
        'revision' => $newRevision,
        'updated_at' => $now,
        'draft' => $validated['data'],
    ]);
};
