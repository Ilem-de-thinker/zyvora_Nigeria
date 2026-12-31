<?php
declare(strict_types=1);

/**
 * Purpose: Write a product or service description, SEO copy, alt text, or translation via Groq at POST /dashboard/ai/describe.
 * Inputs: $_POST (item_type, name, category, notes, csrf_token).
 * Outputs: JSON {ok, description} and logs one completed/failed ai_jobs row for quota tracking.
 * Security notes: Guarded by require_merchant, CSRF, is_ai_enabled, and per-plan AI quota; scrubs PII.
 * Uses: require_merchant, verify_post_csrf, is_ai_enabled, check_ai_limit, write_description_ai, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    if (!is_ai_enabled($settings)) {
        json_response(['ok' => false, 'error' => 'AI tools are unavailable.'], 404);
        return;
    }

    $businessId = (int) $business['id'];
    $limit = check_ai_limit($settings, $pdo, $businessId, 1);
    if (!$limit['ok']) {
        json_response(['ok' => false, 'error' => $limit['message']], 403);
        return;
    }

    $itemType = (string) $business['type'] === 'business' ? 'service' : 'product';
    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
    $category = mb_substr(trim((string) ($_POST['category'] ?? '')), 0, 60);
    $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 500);

    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Enter an item name first.'], 422);
        return;
    }

    $task = (string) ($_POST['task'] ?? 'describe');
    if (!in_array($task, ['describe', 'rewrite', 'seo', 'alt', 'translate'], true)) {
        $task = 'describe';
    }
    $targetLang = mb_substr(trim((string) ($_POST['target_lang'] ?? 'French')), 0, 30);

    $res = write_description_ai($settings, $itemType, $name, $category, $notes, $task, $targetLang);
    $now = gmdate('c');
    $pdo->prepare(
        'INSERT INTO ai_jobs (business_id, job_type, prompt_summary, result_text, status, error_message, created_at, updated_at)
         VALUES (:bid, :type, :summary, :res, :status, :err, :created_at, :updated_at)'
    )->execute([
        ':bid' => $businessId,
        ':type' => $task . '_' . $itemType,
        ':summary' => ucfirst($task) . ': ' . mb_substr($name, 0, 60),
        ':res' => $res['ok'] ? mb_substr($res['description'], 0, 2000) : null,
        ':status' => $res['ok'] ? 'completed' : 'failed',
        ':err' => $res['ok'] ? null : ($res['error'] ?? 'Failed'),
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    if (!$res['ok']) {
        json_response(['ok' => false, 'error' => $res['error'] ?? 'Could not generate copy.'], 502);
        return;
    }

    json_response($res, 200);
};
