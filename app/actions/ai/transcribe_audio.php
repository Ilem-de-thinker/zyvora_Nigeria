<?php
declare(strict_types=1);

/**
 * Purpose: Transcribe a merchant voice note uploaded from the product/service editor via Groq Whisper.
 * Inputs: $_FILES['audio'], CSRF token.
 * Outputs: JSON {ok, text, error}.
 * Security notes: Requires authenticated merchant session, CSRF, rate limit, and MIME/size check.
 * Uses: require_merchant, verify_post_csrf, check_rate_limit, transcribe_groq_audio.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    require_merchant($pdo);
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'ai_stt', $ip, 20, 600)) {
        json_response(['ok' => false, 'text' => '', 'error' => 'Too many voice requests. Please pause a moment.'], 429);
    }

    if (empty($_FILES['audio']['tmp_name']) || !is_uploaded_file((string) $_FILES['audio']['tmp_name'])) {
        json_response(['ok' => false, 'text' => '', 'error' => 'No voice recording received.'], 422);
    }

    $res = transcribe_groq_audio($settings, (string) $_FILES['audio']['tmp_name'], (string) ($_FILES['audio']['name'] ?? 'note.webm'));
    json_response($res, $res['ok'] ? 200 : 422);
};
