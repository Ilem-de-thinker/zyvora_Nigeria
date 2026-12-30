<?php
declare(strict_types=1);

/**
 * Purpose: Display AI-suggested categories for merchant approval at GET /dashboard/ai/categories.
 * Inputs: $_GET['job'] job ID owned by business_id.
 * Outputs: Renders dashboard/ai_categories.php with proposed groups and product names.
 * Security notes: Guarded by require_merchant('store'); strictly scoped by business_id (404 otherwise).
 * Uses: require_merchant, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];
    $jobId = (int) ($_GET['job'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT id, result_text, status FROM ai_jobs
         WHERE id = :id AND business_id = :bid AND job_type = 'auto_categories' LIMIT 1"
    );
    $stmt->execute([':id' => $jobId, ':bid' => $businessId]);
    $job = $stmt->fetch();

    if (!is_array($job) || (string) $job['status'] !== 'completed') {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Suggestion not found']);
        return;
    }

    $decoded = json_decode((string) ($job['result_text'] ?? '{}'), true);
    $suggested = is_array($decoded['categories'] ?? null) ? $decoded['categories'] : [];

    $pStmt = $pdo->prepare('SELECT id, name FROM products WHERE business_id = :bid');
    $pStmt->execute([':bid' => $businessId]);
    $productMap = [];
    foreach ($pStmt->fetchAll() ?: [] as $row) {
        $productMap[(int) $row['id']] = (string) $row['name'];
    }

    echo render_view((string) $settings['paths']['views'], 'dashboard/ai_categories', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Review AI categories — ' . (string) $business['name'],
        'activeSection' => 'categories',
        'user' => $user,
        'business' => $business,
        'jobId' => $jobId,
        'suggested' => $suggested,
        'productMap' => $productMap,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
