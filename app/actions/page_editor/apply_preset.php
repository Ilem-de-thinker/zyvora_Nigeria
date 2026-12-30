<?php
declare(strict_types=1);

/**
 * Purpose: Apply one of the 6 whitelisted starter presets to the merchant's draft at POST /dashboard/page/preset.
 * Inputs: POST with csrf_token and preset_key (string).
 * Outputs: JSON {ok, draft, revision, preset_label}.
 * Security notes: Guarded by require_merchant(), CSRF verified, preset_key checked against static allowlist.
 * Uses: require_merchant, verify_csrf_token, get_page_presets, load_page_settings, validate_page_settings.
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

    $presetKey = (string) ($payload['preset_key'] ?? '');
    $presets = get_page_presets($type);
    if (!isset($presets[$presetKey])) {
        json_response(['ok' => false, 'error' => 'Preset not found.'], 404);
        return;
    }

    $preset = $presets[$presetKey];
    $current = load_page_settings($pdo, $business, 'draft');
    $draft = $current['data'];

    $preservedColor = (string) ($draft['style']['brand_color'] ?? '');
    $preservedMode = (string) ($draft['style']['color_mode'] ?? '');
    $preservedTone = (string) ($draft['style']['bg_tone'] ?? '');

    $draft['style'] = array_merge($draft['style'], $preset['style']);
    if (preg_match('/^#[0-9a-f]{6}$/i', $preservedColor) === 1) {
        $draft['style']['brand_color'] = strtolower($preservedColor);
    }
    if ($preservedMode === 'light' || $preservedMode === 'dark') {
        $draft['style']['color_mode'] = $preservedMode;
    }
    if (in_array($preservedTone, ['light', 'warm', 'soft_grey'], true)) {
        $draft['style']['bg_tone'] = $preservedTone;
    }
    $draft['style']['brand_ink'] = pick_readable_text_color((string) $draft['style']['brand_color']);

    foreach ($draft['sections'] as $idx => $sec) {
        $key = (string) ($sec['key'] ?? '');
        if (isset($preset['variants'][$key])) {
            $draft['sections'][$idx]['variant'] = (string) $preset['variants'][$key];
        }
        if ($key === 'hero' && isset($preset['copy'])) {
            $draft['sections'][$idx]['headline'] = (string) ($preset['copy']['headline'] ?? $sec['headline']);
            $draft['sections'][$idx]['text'] = (string) ($preset['copy']['tagline'] ?? $sec['text']);
        }
    }

    $validated = validate_page_settings($draft, $type, $business);
    $newRevision = $current['revision'] + 1;
    $now = gmdate('Y-m-d\TH:i:s\Z');
    $pdo->prepare(
        'UPDATE page_settings SET draft_json = :draft_json, revision = :revision, updated_at = :updated_at WHERE business_id = :business_id'
    )->execute([
        ':draft_json' => (string) json_encode($validated['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ':revision' => $newRevision,
        ':updated_at' => $now,
        ':business_id' => $businessId,
    ]);

    json_response([
        'ok' => true,
        'preset_label' => (string) $preset['label'],
        'revision' => $newRevision,
        'draft' => $validated['data'],
    ]);
};
