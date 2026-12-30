<?php
declare(strict_types=1);

/**
 * Purpose: Append structured, recursively secret-scrubbed log entries to storage/logs/app.log.
 * Inputs: $logDir (string), $level (string), $message (string), $context (array).
 * Outputs: None; writes one safe JSON line when the log directory is writable.
 * Security notes: Recursively redacts credentials/PII keys, masks token-like values, strips CR/LF from messages,
 *                 rejects symlinks, and enforces 0640 file permissions with locked size rotation.
 * Uses: Filesystem directory storage/logs/, rotate_log_file().
 */

/**
 * Redact secret-like values inside a free-form string (e.g. Bearer tokens, API keys, DSN passwords).
 *
 * @param string $text Raw string.
 * @return string Scrubbed string capped safely for logs/alerts.
 */
function redact_log_string(string $text): string
{
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', ' ', $text) ?? $text;
    $clean = str_replace(["\r", "\n"], ' ', $clean);
    $clean = preg_replace('/(Bearer\s+)[A-Za-z0-9\-._~+\/=]+/i', '$1[REDACTED]', $clean) ?? $clean;
    $clean = preg_replace('/\b(sk_live|sk_test|pk_live|pk_test|gsk|ghp|AIza)[A-Za-z0-9_\-]{8,}/i', '[REDACTED]', $clean) ?? $clean;
    $clean = preg_replace('/([?&](?:token|key|secret|password|sig|signature)=)[^&\s]+/i', '$1[REDACTED]', $clean) ?? $clean;
    $clean = preg_replace('/((?:password|passwd|pass|pwd|secret|api_key)\s*[:=]\s*)[^\s,;]+/i', '$1[REDACTED]', $clean) ?? $clean;
    return mb_substr(trim($clean), 0, 1000);
}

/**
 * Recursively redact sensitive keys in log context arrays up to a safe nesting depth.
 *
 * @param mixed $value Context value.
 * @param int $depth Current recursion depth.
 * @return mixed
 */
function redact_log_context(mixed $value, int $depth = 0): mixed
{
    if ($depth > 4) {
        return '[TRUNCATED]';
    }
    if (is_string($value)) {
        return redact_log_string($value);
    }
    if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
        return $value;
    }
    if (!is_array($value)) {
        return is_object($value) ? ('[object ' . $value::class . ']') : '[UNKNOWN]';
    }

    $sensitiveTokens = [
        'password', 'passwd', 'pwd', 'token', 'secret', 'api_key', 'apikey',
        'authorization', 'cookie', 'set-cookie', 'passphrase', 'private_key',
        'signature', 'db_pass', 'dsn', 'bvn', 'nin', 'card', 'cvv', 'pin', 'totp',
    ];

    $out = [];
    $count = 0;
    foreach ($value as $k => $v) {
        if (++$count > 40) {
            $out['_truncated'] = true;
            break;
        }
        $lowerKey = strtolower((string) $k);
        $isSensitive = false;
        foreach ($sensitiveTokens as $tok) {
            if (str_contains($lowerKey, $tok)) {
                $isSensitive = true;
                break;
            }
        }
        $out[$k] = $isSensitive ? '[REDACTED]' : redact_log_context($v, $depth + 1);
    }

    return $out;
}

/**
 * Write a single structured log line while redacting credentials, PII, and control characters.
 *
 * @param string $logDir Absolute path to storage/logs directory.
 * @param string $level Log severity such as 'INFO', 'WARNING', 'ERROR', or 'CRITICAL'.
 * @param string $message Short human-readable log message.
 * @param array<string, mixed> $context Additional non-secret metadata.
 * @return void
 */
function write_log(string $logDir, string $level, string $message, array $context = []): void
{
    $dir = rtrim($logDir, '/');
    if ($dir === '' || str_contains($dir, "\0")) {
        return;
    }
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        return;
    }
    if (is_link($dir)) {
        return;
    }

    $allowedLevels = ['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL'];
    $normLevel = strtoupper(trim($level));
    if (!in_array($normLevel, $allowedLevels, true)) {
        $normLevel = 'INFO';
    }

    $redacted = redact_log_context($context);
    $entry = json_encode([
        'time' => gmdate('c'),
        'level' => $normLevel,
        'message' => redact_log_string($message),
        'context' => is_array($redacted) ? $redacted : [],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($entry === false) {
        return;
    }

    $logPath = $dir . '/app.log';
    if (is_link($logPath)) {
        return;
    }

    $maxBytes = max(65536, (int) ($_ENV['LOG_MAX_BYTES'] ?? getenv('LOG_MAX_BYTES') ?: (5 * 1024 * 1024)));
    $maxFiles = max(1, min(30, (int) ($_ENV['LOG_MAX_FILES'] ?? getenv('LOG_MAX_FILES') ?: 7)));

    if (function_exists('rotate_log_file')) {
        rotate_log_file($logPath, $maxBytes, $maxFiles);
    }

    $existed = is_file($logPath);
    // FILE_APPEND with LOCK_EX prevents interleaved lines across concurrent requests.
    if (@file_put_contents($logPath, $entry . PHP_EOL, FILE_APPEND | LOCK_EX) !== false && !$existed) {
        @chmod($logPath, 0640);
    }
}
