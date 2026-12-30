<?php
declare(strict_types=1);

/**
 * Purpose: Transcribe a short merchant voice note using Groq Whisper speech-to-text REST endpoint.
 * Inputs: $settings (array), $audioPath (string), $filename (string).
 * Outputs: Array ['ok' => bool, 'text' => string, 'error' => string|null].
 * Security notes: Checks real file size (<= 15 MB) and allowed audio MIME types; never logs audio bytes or keys.
 * Uses: PHP curl extension against GROQ_BASE_URL/audio/transcriptions.
 */

/**
 * Send an uploaded audio file to Groq Whisper and return the plain transcript text.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $audioPath Path to temporary uploaded audio file.
 * @param string $originalName Safe client filename for extension hint.
 * @return array{ok: bool, text: string, error: string|null}
 */
function transcribe_groq_audio(array $settings, string $audioPath, string $originalName = 'note.webm'): array
{
    $groq = is_array($settings['groq'] ?? null) ? $settings['groq'] : [];
    $apiKey = trim((string) ($groq['api_key'] ?? ''));
    if ($apiKey === '') {
        return ['ok' => false, 'text' => '', 'error' => 'Voice transcription is not configured yet.'];
    }
    if (!is_file($audioPath) || !is_readable($audioPath)) {
        return ['ok' => false, 'text' => '', 'error' => 'Audio file could not be read.'];
    }
    $size = filesize($audioPath);
    if ($size === false || $size <= 0 || $size > 15 * 1024 * 1024) {
        return ['ok' => false, 'text' => '', 'error' => 'Voice note must be under 15 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($audioPath) ?: 'audio/webm');
    $allowed = ['audio/webm', 'video/webm', 'audio/mpeg', 'audio/mp4', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'application/octet-stream'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'text' => '', 'error' => 'Unsupported audio format.'];
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['webm', 'mp3', 'mp4', 'm4a', 'wav', 'ogg'], true)) {
        $ext = 'webm';
    }

    $baseUrl = rtrim((string) ($groq['base_url'] ?? 'https://api.groq.com/openai/v1'), '/');
    $model = (string) ($groq['stt_model'] ?? 'whisper-large-v3-turbo');

    $ch = curl_init($baseUrl . '/audio/transcriptions');
    if ($ch === false) {
        return ['ok' => false, 'text' => '', 'error' => 'Could not initialize audio upload.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey],
        CURLOPT_POSTFIELDS => [
            'model' => $model,
            'file' => new CURLFile($audioPath, $mime, 'voice.' . $ext),
            'response_format' => 'json',
        ],
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($raw) || $code < 200 || $code >= 300) {
        return ['ok' => false, 'text' => '', 'error' => 'Could not transcribe voice note right now.'];
    }
    $decoded = json_decode($raw, true);
    $text = trim((string) ($decoded['text'] ?? ''));
    return $text !== ''
        ? ['ok' => true, 'text' => mb_substr($text, 0, 2000), 'error' => null]
        : ['ok' => false, 'text' => '', 'error' => 'No speech detected in the recording.'];
}
