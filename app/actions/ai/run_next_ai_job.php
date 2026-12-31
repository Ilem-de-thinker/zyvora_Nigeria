<?php
declare(strict_types=1);

/**
 * Purpose: Run the oldest queued AI job for the signed-in merchant at POST /dashboard/ai/jobs/run-next.
 * Inputs: CSRF token via POST.
 * Outputs: JSON describing job execution status and result link.
 * Security notes: Guarded by require_merchant and CSRF; strictly scoped by business_id; never leaks API keys.
 * Uses: require_merchant, verify_post_csrf, is_ai_enabled, draft_item_from_ai, suggest_categories_ai, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    if (!is_ai_enabled($settings)) {
        json_response(['ok' => false, 'idle' => true], 200);
        return;
    }

    $businessId = (int) $business['id'];
    $stmt = $pdo->prepare(
        "SELECT id, job_type, payload_json FROM ai_jobs
         WHERE business_id = :bid AND status = 'queued'
         ORDER BY id ASC LIMIT 1"
    );
    $stmt->execute([':bid' => $businessId]);
    $job = $stmt->fetch();

    if (!is_array($job)) {
        json_response(['ok' => true, 'idle' => true], 200);
        return;
    }

    $jobId = (int) $job['id'];
    $now = gmdate('c');
    $pdo->prepare("UPDATE ai_jobs SET status = 'running', updated_at = :now WHERE id = :id AND business_id = :bid")
        ->execute([':now' => $now, ':id' => $jobId, ':bid' => $businessId]);

    $payload = json_decode((string) ($job['payload_json'] ?? '{}'), true);
    $payload = is_array($payload) ? $payload : [];
    $jobType = (string) $job['job_type'];
    $uploadsRoot = rtrim((string) $settings['paths']['uploads'], '/');

    if ($jobType === 'draft_product' || $jobType === 'draft_service') {
        $itemType = $jobType === 'draft_service' ? 'service' : 'product';
        $relImages = is_array($payload['images'] ?? null) ? array_values($payload['images']) : [];
        $absImages = [];
        foreach ($relImages as $rel) {
            $safe = basename((string) $rel);
            $full = $uploadsRoot . '/ai_tmp/' . $safe;
            if (is_file($full)) {
                $absImages[] = $full;
            }
        }
        $bulk = !empty($payload['bulk']);
        $res = draft_item_from_ai($settings, $itemType, (string) ($payload['notes'] ?? ''), $absImages, $bulk);
        if (!$res['ok']) {
            $pdo->prepare("UPDATE ai_jobs SET status = 'failed', error_message = :err, updated_at = :now WHERE id = :id AND business_id = :bid")
                ->execute([':err' => (string) ($res['error'] ?? 'AI failed.'), ':now' => gmdate('c'), ':id' => $jobId, ':bid' => $businessId]);
            json_response(['ok' => false, 'job_id' => $jobId, 'error' => (string) ($res['error'] ?? 'AI failed.')], 200);
            return;
        }

        $ins = $pdo->prepare(
            "INSERT INTO ai_drafts (business_id, job_id, item_type, name, description, suggested_price_kobo, price_range_label, category_name, images_json, status, created_at, updated_at)
             VALUES (:bid, :jid, :type, :name, :desc, :price, :range, :cat, :imgs, 'pending', :created_at, :updated_at)"
        );
        foreach ($res['drafts'] as $idx => $draft) {
            // Keep uploaded image(s) attached to each draft so publishing carries them into the real item.
            $attached = $bulk
                ? (isset($relImages[$idx]) ? ['ai_tmp/' . basename((string) $relImages[$idx])] : [])
                : array_map(static fn (string $r): string => 'ai_tmp/' . basename($r), $relImages);
            $ins->execute([
                ':bid' => $businessId, ':jid' => $jobId, ':type' => $itemType,
                ':name' => (string) $draft['name'], ':desc' => (string) $draft['description'],
                ':price' => (int) $draft['suggested_price_kobo'], ':range' => (string) $draft['price_range_label'],
                ':cat' => (string) $draft['category_name'], ':imgs' => json_encode($attached, JSON_UNESCAPED_SLASHES),
                ':created_at' => gmdate('c'),
                ':updated_at' => gmdate('c'),
            ]);
        }

        $pdo->prepare("UPDATE ai_jobs SET status = 'completed', result_text = :res, updated_at = :now WHERE id = :id AND business_id = :bid")
            ->execute([':res' => json_encode(['url' => '/dashboard/ai/drafts', 'count' => count($res['drafts'])]), ':now' => gmdate('c'), ':id' => $jobId, ':bid' => $businessId]);
        json_response(['ok' => true, 'job_id' => $jobId, 'status' => 'completed', 'url' => '/dashboard/ai/drafts'], 200);
        return;
    }

    if ($jobType === 'auto_categories') {
        $pStmt = $pdo->prepare('SELECT id, name, description FROM products WHERE business_id = :bid ORDER BY id DESC LIMIT 80');
        $pStmt->execute([':bid' => $businessId]);
        $products = $pStmt->fetchAll() ?: [];
        $res = suggest_categories_ai($settings, $products);
        if (!$res['ok']) {
            $pdo->prepare("UPDATE ai_jobs SET status = 'failed', error_message = :err, updated_at = :now WHERE id = :id AND business_id = :bid")
                ->execute([':err' => (string) ($res['error'] ?? 'Could not suggest categories.'), ':now' => gmdate('c'), ':id' => $jobId, ':bid' => $businessId]);
            json_response(['ok' => false, 'job_id' => $jobId, 'error' => (string) ($res['error'] ?? 'AI failed.')], 200);
            return;
        }
        $pdo->prepare("UPDATE ai_jobs SET status = 'completed', result_text = :res, updated_at = :now WHERE id = :id AND business_id = :bid")
            ->execute([':res' => json_encode(['url' => '/dashboard/ai/categories?job=' . $jobId, 'categories' => $res['categories']]), ':now' => gmdate('c'), ':id' => $jobId, ':bid' => $businessId]);
        json_response(['ok' => true, 'job_id' => $jobId, 'status' => 'completed', 'url' => '/dashboard/ai/categories?job=' . $jobId], 200);
        return;
    }

    $pdo->prepare("UPDATE ai_jobs SET status = 'failed', error_message = 'Unknown job type.', updated_at = :now WHERE id = :id AND business_id = :bid")
        ->execute([':now' => gmdate('c'), ':id' => $jobId, ':bid' => $businessId]);
    json_response(['ok' => false, 'job_id' => $jobId, 'error' => 'Unknown job type.'], 200);
};
