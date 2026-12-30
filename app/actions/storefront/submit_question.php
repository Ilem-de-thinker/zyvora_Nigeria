<?php
declare(strict_types=1);

/**
 * Purpose: Submit a moderated buyer question on a product at POST /{slug}/question.
 * Inputs: $_POST (csrf_token, product_id, author_name, question).
 * Outputs: JSON {ok, message}.
 * Security notes: CSRF verified, rate limited, verifies product ownership under business_id, stored unapproved.
 * Uses: get_storefront_business, verify_csrf_token, check_rate_limit, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    if ($found === null || !empty($found['unavailable'])) {
        json_response(['ok' => false, 'error' => 'Store unavailable.'], 404);
        return;
    }
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
        json_response(['ok' => false, 'error' => 'Session expired.'], 403);
        return;
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'product_question', $slug . ':' . $ip, 6, 600)) {
        json_response(['ok' => false, 'error' => 'Too many questions sent.'], 429);
        return;
    }

    $bid = (int) $found['business']['id'];
    $pid = (int) ($_POST['product_id'] ?? 0);
    $author = mb_substr(trim((string) ($_POST['author_name'] ?? '')), 0, 80);
    $question = mb_substr(trim((string) ($_POST['question'] ?? '')), 0, 500);
    if ($pid <= 0 || $author === '' || mb_strlen($question) < 6) {
        json_response(['ok' => false, 'error' => 'Enter your name and question.'], 422);
        return;
    }
    $chk = $pdo->prepare('SELECT id FROM products WHERE id = :id AND business_id = :bid LIMIT 1');
    $chk->execute([':id' => $pid, ':bid' => $bid]);
    if ($chk->fetchColumn() === false) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        return;
    }

    $pdo->prepare('INSERT INTO product_questions (business_id, product_id, author_name, question, is_approved, created_at) VALUES (:bid, :pid, :a, :q, 0, :now)')
        ->execute([':bid' => $bid, ':pid' => $pid, ':a' => $author, ':q' => $question, ':now' => gmdate('c')]);

    json_response(['ok' => true, 'message' => 'Question received. The store will reply shortly.']);
};
