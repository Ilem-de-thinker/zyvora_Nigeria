<?php
declare(strict_types=1);

/**
 * Purpose: Call Groq OpenAI-compatible chat completions API via call_api() with JSON mode,
 *          schema validation, and one automatic retry on invalid JSON.
 * Inputs: $settings (array), $userContent (string|array), $systemInstruction (string), $schema (array), $useVision (bool).
 * Outputs: Array ['ok' => bool, 'data' => array|null, 'error' => string|null].
 * Security notes: Reads GROQ_API_KEY strictly from $settings; never logs keys or user prompts; validates JSON structure.
 * Uses: app/lib/http/call_api.php, app/lib/ai/validate_ai_schema.php.
 */

/**
 * Send a structured JSON completion request to Groq with optional vision blocks and 1 auto-retry.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string|array<int, array<string, mixed>> $userContent String prompt or OpenAI multimodal content array.
 * @param string $systemInstruction System prompt guiding safety and format.
 * @param array<string, mixed> $schema Schema enforced by validate_ai_schema().
 * @param bool $useVision Select GROQ_VISION_MODEL when true.
 * @param array<int, array{role: string, content: string}> $history Optional prior conversation messages.
 * @return array{ok: bool, data: array<mixed>|null, error: string|null}
 */
function call_groq_json(
    array $settings,
    string|array $userContent,
    string $systemInstruction,
    array $schema,
    bool $useVision = false,
    array $history = []
): array {
    $groq = is_array($settings['groq'] ?? null) ? $settings['groq'] : [];
    $apiKey = trim((string) ($groq['api_key'] ?? ''));
    if ($apiKey === '') {
        return ['ok' => false, 'data' => null, 'error' => 'AI is not configured yet.'];
    }

    $baseUrl = rtrim((string) ($groq['base_url'] ?? 'https://api.groq.com/openai/v1'), '/');
    $model = $useVision
        ? (string) ($groq['vision_model'] ?? 'qwen/qwen3.8-27b')
        : (string) ($groq['text_model'] ?? 'openai/gpt-oss-120b');

    $schemaHint = json_encode($schema, JSON_UNESCAPED_UNICODE);
    $sysFull = trim($systemInstruction) . "\nReturn ONLY valid JSON matching this schema (no markdown fences, no commentary): " . $schemaHint;

    $messages = [['role' => 'system', 'content' => $sysFull]];
    foreach (array_slice($history, -8) as $turn) {
        $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $messages[] = ['role' => $role, 'content' => mb_substr((string) ($turn['content'] ?? ''), 0, 800)];
    }
    $messages[] = ['role' => 'user', 'content' => $userContent];

    $headers = [
        'Authorization' => 'Bearer ' . $apiKey,
        'Content-Type' => 'application/json',
    ];

    $lastError = 'AI service could not complete the request.';
    // Attempt up to 2 times so a stray malformed JSON response gets one clean retry.
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $attempt === 0 ? 0.35 : 0.1,
            'max_tokens' => 2200,
            'response_format' => ['type' => 'json_object'],
        ];

        $response = call_api('POST', $baseUrl . '/chat/completions', $payload, $headers, 35.0);
        if (!$response['ok'] || !is_array($response['json'])) {
            $lastError = 'AI service is temporarily unavailable. Please try again.';
            break;
        }

        $content = (string) ($response['json']['choices'][0]['message']['content'] ?? '');
        $trimmed = trim(preg_replace('/^```(?:json)?\s*|\s*```$/is', '', trim($content)) ?? '');
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            $lastError = 'AI returned invalid JSON.';
            $messages[] = ['role' => 'assistant', 'content' => mb_substr($content, 0, 300)];
            $messages[] = ['role' => 'user', 'content' => 'Your previous output was not valid JSON matching the schema. Return ONLY the corrected JSON object.'];
            continue;
        }

        $check = validate_ai_schema($decoded, $schema);
        if ($check['ok']) {
            return ['ok' => true, 'data' => $decoded, 'error' => null];
        }
        $lastError = $check['error'] ?? 'AI response did not match expected format.';
        $messages[] = ['role' => 'user', 'content' => 'Validation error: ' . $lastError . ' Return ONLY valid JSON fixing this issue.'];
    }

    return ['ok' => false, 'data' => null, 'error' => $lastError];
}
