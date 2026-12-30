<?php
declare(strict_types=1);

/**
 * Purpose: Handle POST /{slug}/help-me-buy concierge requests and return scoped product/service recommendations as JSON.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]), JSON/POST body (csrf_token, query, budget, category, occasion).
 * Outputs: JSON {ok, advice, mode, items} or 403/404/429 error JSON.
 * Security notes: CSRF validated, rate-limited (15 per 600s), strictly scoped to verified active public business_id.
 * Uses: get_public_business, verify_csrf_token, check_rate_limit, help_me_buy_recommend, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_public_business($pdo, $slug);
    if ($found === null || !empty($found['unavailable'])) {
        json_response(['ok' => false, 'error' => 'Store not available.'], 404);
        return;
    }

    $raw = file_get_contents('php://input');
    $jsonBody = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    $input = is_array($jsonBody) ? $jsonBody : $_POST;

    $csrf = (string) ($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Session expired. Please refresh and try again.'], 403);
        return;
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $allowed = check_rate_limit($pdo, 'help_buy_' . (int) $found['business']['id'], $ip, 15, 600);
    if (!$allowed) {
        json_response(['ok' => false, 'error' => 'Too many concierge requests. Please try again in a few minutes.'], 429);
        return;
    }

    $query = mb_substr(trim((string) ($input['query'] ?? '')), 0, 320);
    $budget = (string) ($input['budget'] ?? '');
    $category = mb_substr(trim((string) ($input['category'] ?? '')), 0, 80);
    $occasion = mb_substr(trim((string) ($input['occasion'] ?? '')), 0, 80);
    $histKey = 'hmb_history_' . (int) $found['business']['id'];
    if (!empty($input['reset'])) {
        $_SESSION[$histKey] = [];
    }
    $history = is_array($_SESSION[$histKey] ?? null) ? $_SESSION[$histKey] : [];

    $result = help_me_buy_recommend($pdo, $settings, $found['business'], $query, $budget, $category, $occasion, $history);

    if ($query !== '') {
        $history[] = ['role' => 'user', 'content' => scrub_ai_pii($query, 280)];
        $history[] = ['role' => 'assistant', 'content' => mb_substr((string) ($result['advice'] ?? ''), 0, 280)];
        $_SESSION[$histKey] = array_slice($history, -8);
    }
    json_response($result);
};
