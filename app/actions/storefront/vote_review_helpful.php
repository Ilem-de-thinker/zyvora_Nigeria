<?php
declare(strict_types=1);

/**
 * Purpose: Record a helpful vote on an approved review at POST /{slug}/review/{id}/helpful.
 * Inputs: $params['slug'], $params['id'], CSRF token.
 * Outputs: JSON {ok, helpful_count}.
 * Security notes: Scoped by business_id, rate limited, CSRF verified.
 * Uses: get_public_business, verify_csrf_token, check_rate_limit, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $reviewId = (int) ($params['id'] ?? 0);
    $found = get_public_business($pdo, $slug);
    if ($found === null || $reviewId <= 0) {
        json_response(['ok' => false], 404);
        return;
    }
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Session expired.'], 403);
        return;
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'review_vote', $reviewId . ':' . $ip, 2, 3600)) {
        json_response(['ok' => false, 'error' => 'Already noted.'], 429);
        return;
    }
    $bid = (int) $found['business']['id'];
    $pdo->prepare('UPDATE product_reviews SET helpful_count = helpful_count + 1 WHERE id = :id AND business_id = :bid AND is_approved = 1')
        ->execute([':id' => $reviewId, ':bid' => $bid]);
    $cnt = $pdo->prepare('SELECT helpful_count FROM product_reviews WHERE id = :id AND business_id = :bid LIMIT 1');
    $cnt->execute([':id' => $reviewId, ':bid' => $bid]);
    json_response(['ok' => true, 'helpful_count' => (int) $cnt->fetchColumn()]);
};
