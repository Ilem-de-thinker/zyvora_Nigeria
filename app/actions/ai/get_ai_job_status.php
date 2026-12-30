<?php
declare(strict_types=1);

/**
 * Purpose: Return running and recently finished AI jobs for the floating indicator at GET /dashboard/ai/jobs/status.
 * Inputs: Authenticated merchant session.
 * Outputs: JSON array of jobs owned strictly by business_id with result URLs.
 * Security notes: Guarded by require_merchant; selects non-sensitive columns scoped by business_id.
 * Uses: require_merchant, json_response, ai_jobs table.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];

    $since = gmdate('c', time() - 3600);
    $stmt = $pdo->prepare(
        "SELECT id, job_type, prompt_summary, result_text, status, error_message, updated_at
         FROM ai_jobs
         WHERE business_id = :bid AND (status IN ('queued', 'running') OR updated_at >= :since)
         ORDER BY id DESC
         LIMIT 5"
    );
    $stmt->execute([':bid' => $businessId, ':since' => $since]);
    $rows = $stmt->fetchAll() ?: [];

    $jobs = [];
    $hasQueued = false;
    foreach ($rows as $row) {
        if ((string) $row['status'] === 'queued') {
            $hasQueued = true;
        }
        $meta = json_decode((string) ($row['result_text'] ?? '{}'), true);
        $url = is_array($meta) ? (string) ($meta['url'] ?? '') : '';
        if ($url !== '' && !str_starts_with($url, '/dashboard/')) {
            $url = '';
        }
        $jobs[] = [
            'id' => (int) $row['id'],
            'summary' => (string) $row['prompt_summary'],
            'status' => (string) $row['status'],
            'error' => (string) ($row['error_message'] ?? ''),
            'url' => $url,
        ];
    }

    json_response(['ok' => true, 'has_queued' => $hasQueued, 'jobs' => $jobs], 200);
};
