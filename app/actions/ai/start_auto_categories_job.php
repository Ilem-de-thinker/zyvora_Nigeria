<?php
declare(strict_types=1);

/**
 * Purpose: Queue an AI auto-categories job for Store products at POST /dashboard/ai/categories/suggest.
 * Inputs: CSRF token via POST.
 * Outputs: JSON {ok, job_id} so ai_jobs.js polls run-next and links to the approval page.
 * Security notes: Guarded by require_merchant('store'), CSRF, is_ai_enabled, and per-plan AI quota.
 * Uses: require_merchant, verify_post_csrf, is_ai_enabled, check_ai_limit, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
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

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE business_id = :bid');
    $countStmt->execute([':bid' => $businessId]);
    if ((int) $countStmt->fetchColumn() === 0) {
        json_response(['ok' => false, 'error' => 'Add products before running AI auto-categories.'], 422);
        return;
    }

    $now = gmdate('c');
    $pdo->prepare(
        "INSERT INTO ai_jobs (business_id, job_type, prompt_summary, payload_json, status, created_at, updated_at)
         VALUES (:bid, 'auto_categories', 'AI category regrouping', '{}', 'queued', :created_at, :updated_at)"
    )->execute([':bid' => $businessId, ':created_at' => $now, ':updated_at' => $now]);

    json_response(['ok' => true, 'job_id' => (int) $pdo->lastInsertId(), 'message' => 'Auto-category job queued.'], 201);
};
