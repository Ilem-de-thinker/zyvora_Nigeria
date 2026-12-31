<?php
declare(strict_types=1);

/**
 * Purpose: Queue an AI product/service draft generation job (single or bulk mode) at POST /dashboard/ai/drafts/start.
 * Inputs: $_POST (item_type, notes, bulk_mode, csrf_token), optional $_FILES['images'].
 * Outputs: JSON {ok, job_id, message} after saving resized images into public/uploads/ai_tmp/.
 * Security notes: Guarded by require_merchant, CSRF check, per-plan AI quota, finfo MIME validation via resize_image.
 * Uses: require_merchant, verify_post_csrf, is_ai_enabled, check_ai_limit, resize_image, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    if (!is_ai_enabled($settings)) {
        json_response(['ok' => false, 'error' => 'AI tools are unavailable.'], 404);
        return;
    }

    $businessId = (int) $business['id'];
    $expectedType = (string) $business['type'] === 'business' ? 'service' : 'product';
    $itemType = (string) ($_POST['item_type'] ?? $expectedType);
    if ($itemType !== $expectedType) {
        json_response(['ok' => false, 'error' => 'Item type does not match your account.'], 403);
        return;
    }

    $limit = check_ai_limit($settings, $pdo, $businessId, 1);
    if (!$limit['ok']) {
        json_response(['ok' => false, 'error' => $limit['message']], 403);
        return;
    }

    $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 800);
    $bulk = !empty($_POST['bulk_mode']);
    $tmpDir = (string) $settings['paths']['uploads'] . '/ai_tmp';
    $uploaded = [];

    if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
        $count = min(10, count($_FILES['images']['name']));
        for ($i = 0; $i < $count; $i++) {
            if ((int) ($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $saved = resize_image(
                (string) $_FILES['images']['tmp_name'][$i],
                $tmpDir,
                1400,
                (int) $settings['uploads']['max_bytes'],
                (array) $settings['uploads']['allowed_mimes']
            );
            if ($saved['ok'] && $saved['filename'] !== null) {
                $uploaded[] = 'ai_tmp/' . $saved['filename'];
            }
        }
    }

    if ($uploaded === [] && $notes === '') {
        json_response(['ok' => false, 'error' => 'Upload at least one photo or enter a short description.'], 422);
        return;
    }

    // Bulk mode requires at least one uploaded photo so each draft keeps its own image attached.
    if ($bulk && $uploaded === []) {
        json_response(['ok' => false, 'error' => 'Bulk mode needs one or more uploaded photos.'], 422);
        return;
    }

    $now = gmdate('c');
    $summary = ($bulk ? 'Bulk AI ' : 'AI ') . $itemType . ' draft' . ($uploaded !== [] ? ' (' . count($uploaded) . ' photo' . (count($uploaded) === 1 ? '' : 's') . ')' : '');
    $payload = [
        'item_type' => $itemType,
        'notes' => $notes,
        'bulk' => $bulk,
        'images' => $uploaded,
    ];

    $stmt = $pdo->prepare(
        "INSERT INTO ai_jobs (business_id, job_type, prompt_summary, payload_json, status, created_at, updated_at)
         VALUES (:bid, :type, :summary, :payload, 'queued', :created_at, :updated_at)"
    );
    $stmt->execute([
        ':bid' => $businessId,
        ':type' => 'draft_' . $itemType,
        ':summary' => $summary,
        ':payload' => json_encode($payload, JSON_UNESCAPED_SLASHES),
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    json_response(['ok' => true, 'job_id' => (int) $pdo->lastInsertId(), 'message' => 'AI job queued.'], 201);
};
