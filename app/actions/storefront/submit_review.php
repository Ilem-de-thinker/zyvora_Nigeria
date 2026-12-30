<?php
declare(strict_types=1);

/**
 * Purpose: Submit a moderated customer review for a product or service at POST /{slug}/review.
 * Inputs: $_POST (csrf_token, product_id|service_id, author_name, rating, title, body).
 * Outputs: JSON {ok, message} or error.
 * Security notes: CSRF checked, rate-limited per IP, verifies item belongs to business_id, stored unapproved (is_approved=0).
 * Uses: get_public_business, verify_csrf_token, check_rate_limit, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_public_business($pdo, $slug);
    if ($found === null || !empty($found['unavailable'])) {
        json_response(['ok' => false, 'error' => 'Store unavailable.'], 404);
        return;
    }
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Session expired. Please refresh.'], 403);
        return;
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'submit_review', $slug . ':' . $ip, 5, 600)) {
        json_response(['ok' => false, 'error' => 'Too many reviews sent. Try again later.'], 429);
        return;
    }

    $bid = (int) $found['business']['id'];
    $productId = (int) ($_POST['product_id'] ?? 0);
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $author = mb_substr(trim((string) ($_POST['author_name'] ?? '')), 0, 80);
    $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 120);
    $body = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 1200);
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));

    if ($author === '' || mb_strlen($body) < 8) {
        json_response(['ok' => false, 'error' => 'Please enter your name and a brief review.'], 422);
        return;
    }

    if ($productId > 0) {
        $chk = $pdo->prepare('SELECT id FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
        $chk->execute([':id' => $productId, ':bid' => $bid]);
        if ($chk->fetchColumn() === false) {
            json_response(['ok' => false, 'error' => 'Product not found.'], 404);
            return;
        }
    } elseif ($serviceId > 0) {
        $chk = $pdo->prepare('SELECT id FROM services WHERE id = :id AND business_id = :bid LIMIT 1');
        $chk->execute([':id' => $serviceId, ':bid' => $bid]);
        if ($chk->fetchColumn() === false) {
            json_response(['ok' => false, 'error' => 'Service not found.'], 404);
            return;
        }
    } else {
        json_response(['ok' => false, 'error' => 'Missing item reference.'], 422);
        return;
    }

    $pdo->prepare(
        'INSERT INTO product_reviews (business_id, product_id, service_id, author_name, rating, title, body, is_verified_buyer, is_sample, is_approved, created_at)
         VALUES (:bid, :pid, :sid, :author, :rating, :title, :body, 0, 0, 0, :now)'
    )->execute([
        ':bid' => $bid,
        ':pid' => $productId > 0 ? $productId : null,
        ':sid' => $serviceId > 0 ? $serviceId : null,
        ':author' => $author,
        ':rating' => $rating,
        ':title' => $title !== '' ? $title : null,
        ':body' => $body,
        ':now' => gmdate('c'),
    ]);

    json_response(['ok' => true, 'message' => 'Thank you. Your review will appear after store moderation.']);
};
