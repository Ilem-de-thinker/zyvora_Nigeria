<?php
declare(strict_types=1);

/**
 * Purpose: Provide hardened log rotation, recent error counting, SSRF-safe webhook validation,
 *          and atomic cooldown-throttled error alerts.
 * Inputs: Log directory/path, rotation limits, and monitoring config array.
 * Outputs: Rotation booleans, error count summaries, and optional webhook/email alert delivery results.
 * Security notes: Blocks symlinks, rejects IPv4/IPv6 private/loopback/link-local/mapped addresses, pins
 *                 validated DNS IP via CURLOPT_RESOLVE (stops DNS rebinding), enforces TLS verification,
 *                 blocks redirects and sensitive ports, and locks cooldown state against double-sends.
 * Uses: Filesystem storage/logs/, cURL, send_mail(), redact_log_string().
 */

/**
 * Rotate a log file (e.g. app.log -> app.log.1 .. app.log.N) when it exceeds maxBytes.
 *
 * @param string $logPath Full path to the active log file.
 * @param int $maxBytes Rotate when file size is at or above this limit.
 * @param int $maxFiles Maximum number of rotated archives to retain (1..30).
 * @return bool True when a rotation occurred.
 */
function rotate_log_file(string $logPath, int $maxBytes = 5242880, int $maxFiles = 7): bool
{
    $maxBytes = max(1024, $maxBytes);
    $maxFiles = max(1, min(30, $maxFiles));

    if ($logPath === '' || str_contains($logPath, "\0") || is_link($logPath)) {
        return false;
    }

    clearstatcache(true, $logPath);
    if (!is_file($logPath)) {
        return false;
    }
    $size = @filesize($logPath);
    if ($size === false || $size < $maxBytes) {
        return false;
    }

    $dir = dirname($logPath);
    if (is_link($dir)) {
        return false;
    }
    $lockPath = $dir . '/.rotate.lock';
    if (is_link($lockPath)) {
        return false;
    }
    $lockFp = @fopen($lockPath, 'c');
    if ($lockFp === false) {
        return false;
    }

    $rotated = false;
    try {
        if (!@flock($lockFp, LOCK_EX | LOCK_NB)) {
            return false;
        }
        clearstatcache(true, $logPath);
        if (is_link($logPath) || !is_file($logPath)) {
            return false;
        }
        $currentSize = @filesize($logPath);
        if ($currentSize === false || $currentSize < $maxBytes) {
            return false;
        }

        // Remove oldest archive (skipping symlinks) and shift remaining archives up by one.
        $oldest = $logPath . '.' . $maxFiles;
        if (is_file($oldest) && !is_link($oldest)) {
            @unlink($oldest);
        }
        for ($i = $maxFiles - 1; $i >= 1; $i--) {
            $src = $logPath . '.' . $i;
            $dst = $logPath . '.' . ($i + 1);
            if (is_file($src) && !is_link($src) && !is_link($dst)) {
                if (@rename($src, $dst)) {
                    @chmod($dst, 0640);
                }
            }
        }

        $firstArchive = $logPath . '.1';
        if (!is_link($firstArchive) && @rename($logPath, $firstArchive)) {
            @chmod($firstArchive, 0640);
            @touch($logPath);
            @chmod($logPath, 0640);
            $rotated = true;
        }
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }

    return $rotated;
}

/**
 * Count ERROR/CRITICAL and WARNING log entries recorded within the trailing time window.
 *
 * @param string $logDir Absolute path to storage/logs directory.
 * @param int $windowMinutes Trailing minutes to inspect.
 * @return array{errors: int, warnings: int, latest_message: string, latest_time: string}
 */
function count_recent_log_errors(string $logDir, int $windowMinutes = 60): array
{
    $dir = rtrim($logDir, '/');
    if ($dir === '' || !is_dir($dir) || is_link($dir)) {
        return ['errors' => 0, 'warnings' => 0, 'latest_message' => '', 'latest_time' => ''];
    }

    $cutoff = time() - (max(1, min(1440, $windowMinutes)) * 60);
    $errors = 0;
    $warnings = 0;
    $latestMessage = '';
    $latestTime = '';

    // Inspect active log and most recent rotated archive so the window spans across a rotation.
    $candidates = [$dir . '/app.log', $dir . '/app.log.1'];
    foreach ($candidates as $path) {
        if (is_link($path) || !is_file($path)) {
            continue;
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            continue;
        }
        try {
            // Cap read window to trailing 2 MB per file so /health stays fast even under heavy load.
            $size = (int) (@filesize($path) ?: 0);
            if ($size > 2097152) {
                fseek($handle, $size - 2097152);
                fgets($handle); // Discard partial leading line.
            }
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '' || strlen($line) > 16384) {
                    continue;
                }
                $entry = json_decode($line, true);
                if (!is_array($entry)) {
                    continue;
                }
                $ts = strtotime((string) ($entry['time'] ?? ''));
                if ($ts === false || $ts < $cutoff) {
                    continue;
                }
                $lvl = strtoupper((string) ($entry['level'] ?? ''));
                if ($lvl === 'ERROR' || $lvl === 'CRITICAL') {
                    $errors++;
                    $timeStr = (string) ($entry['time'] ?? '');
                    if ($timeStr >= $latestTime) {
                        $latestTime = $timeStr;
                        $rawMsg = (string) ($entry['message'] ?? '');
                        $latestMessage = function_exists('redact_log_string')
                            ? mb_substr(redact_log_string($rawMsg), 0, 220)
                            : mb_substr($rawMsg, 0, 220);
                    }
                } elseif ($lvl === 'WARNING') {
                    $warnings++;
                }
            }
        } finally {
            fclose($handle);
        }
    }

    return [
        'errors' => $errors,
        'warnings' => $warnings,
        'latest_message' => $latestMessage,
        'latest_time' => $latestTime,
    ];
}

/**
 * Return true only when an IPv4 or IPv6 address (including IPv4-mapped IPv6) is globally routable.
 *
 * @param string $ip Raw IP literal.
 * @return bool
 */
function is_public_routable_ip(string $ip): bool
{
    $clean = trim($ip, '[] ');
    if ($clean === '' || filter_var($clean, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    if (filter_var($clean, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return false;
    }

    // Unwrap IPv4-mapped IPv6 addresses so they cannot bypass private or loopback range checks.
    $packed = @inet_pton($clean);
    if ($packed === false) {
        return false;
    }
    if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\x00", 10) . "\xff\xff")) {
        $mappedV4 = inet_ntop(substr($packed, 12, 4));
        if ($mappedV4 === false) {
            return false;
        }
        return filter_var($mappedV4, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
    // Block IPv6 loopback (::1), unspecified (::), link-local (fe80::/10), and ULA (fc00::/7).
    if (strlen($packed) === 16) {
        $first = ord($packed[0]);
        $second = ord($packed[1]);
        if ($clean === '::' || $clean === '::1') {
            return false;
        }
        if (($first & 0xFE) === 0xFC) {
            return false;
        }
        if ($first === 0xFE && ($second & 0xC0) === 0x80) {
            return false;
        }
    }

    return true;
}

/**
 * Validate an outbound alert webhook URL and return the pinned safe IP address to connect to.
 *
 * @param string $url Candidate webhook URL from ALERT_WEBHOOK_URL.
 * @return array{ok: bool, host: string, port: int, ip: string, scheme: string}
 */
function resolve_safe_alert_webhook(string $url): array
{
    $fail = ['ok' => false, 'host' => '', 'port' => 0, 'ip' => '', 'scheme' => ''];
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
        return $fail;
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return $fail;
    }
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return $fail;
    }
    // Block embedded userinfo (user:pass@host) to avoid credential confusion/bypass tricks.
    if (isset($parts['user']) || isset($parts['pass'])) {
        return $fail;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $rawHost = strtolower(trim((string) ($parts['host'] ?? '')));
    $host = trim($rawHost, '[]');
    if (!in_array($scheme, ['http', 'https'], true) || $host === '' || str_ends_with($host, '.')) {
        return $fail;
    }

    $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
    $blockedPorts = [21, 22, 23, 25, 110, 143, 389, 445, 636, 1433, 1521, 3306, 3389, 5432, 6379, 9200, 11211, 27017];
    if ($port < 1 || $port > 65535 || in_array($port, $blockedPorts, true)) {
        return $fail;
    }

    $isIpLiteral = filter_var($host, FILTER_VALIDATE_IP) !== false;
    if ($isIpLiteral) {
        if (!is_public_routable_ip($host)) {
            return $fail;
        }
        return ['ok' => true, 'host' => $host, 'port' => $port, 'ip' => $host, 'scheme' => $scheme];
    }

    // Reject single-label internal hosts and .local domains.
    if (!str_contains($host, '.') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return $fail;
    }

    $ips = [];
    if (function_exists('dns_get_record')) {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        foreach ($records as $rec) {
            if (!empty($rec['ip'])) {
                $ips[] = (string) $rec['ip'];
            }
            if (!empty($rec['ipv6'])) {
                $ips[] = (string) $rec['ipv6'];
            }
        }
    }
    if ($ips === []) {
        $ips = @gethostbynamel($host) ?: [];
    }
    if ($ips === []) {
        return $fail;
    }

    foreach ($ips as $ip) {
        if (!is_public_routable_ip($ip)) {
            return $fail;
        }
    }

    return ['ok' => true, 'host' => $host, 'port' => $port, 'ip' => $ips[0], 'scheme' => $scheme];
}

/**
 * Boolean wrapper confirming whether an outbound alert webhook URL passes SSRF validation.
 *
 * @param string $url Candidate webhook URL.
 * @return bool
 */
function is_safe_alert_webhook_url(string $url): bool
{
    return resolve_safe_alert_webhook($url)['ok'];
}

/**
 * Send a cooldown-throttled error alert to configured webhook and/or email channels.
 *
 * @param array<string, mixed> $settings App settings array.
 * @param string $source Short origin tag (e.g. 'cron', 'runtime').
 * @param int $errorCount Count of errors in the monitoring window.
 * @param string $latestMessage Short summary of the most recent error.
 * @return bool True if an alert was dispatched.
 */
function maybe_send_error_alert(array $settings, string $source, int $errorCount, string $latestMessage = ''): bool
{
    $mon = is_array($settings['monitoring'] ?? null) ? $settings['monitoring'] : [];
    $webhook = trim((string) ($mon['alert_webhook_url'] ?? ''));
    $email = trim((string) ($mon['alert_email'] ?? ''));
    if ($webhook === '' && $email === '') {
        return false;
    }

    $threshold = max(1, (int) ($mon['alert_error_threshold'] ?? 10));
    $windowMinutes = max(1, (int) ($mon['alert_window_minutes'] ?? 15));
    $cooldownMinutes = max(1, (int) ($mon['alert_cooldown_minutes'] ?? 30));

    if ($errorCount < $threshold) {
        return false;
    }

    $logDir = rtrim((string) ($settings['paths']['logs'] ?? ''), '/');
    if ($logDir === '' || !is_dir($logDir) || is_link($logDir)) {
        return false;
    }

    $stateFile = $logDir . '/.alert_last_sent';
    if (is_link($stateFile)) {
        return false;
    }
    $stateFp = @fopen($stateFile, 'c+');
    if ($stateFp === false) {
        return false;
    }

    $sentAny = false;
    try {
        if (!@flock($stateFp, LOCK_EX)) {
            return false;
        }
        $lastRaw = trim((string) stream_get_contents($stateFp));
        $lastSent = ctype_digit($lastRaw) ? (int) $lastRaw : 0;
        if ($lastSent > 0 && (time() - $lastSent) < ($cooldownMinutes * 60)) {
            return false;
        }

        $safeSource = preg_replace('/[^a-zA-Z0-9_-]/', '', $source) ?: 'system';
        $safeMessage = function_exists('redact_log_string')
            ? mb_substr(redact_log_string($latestMessage), 0, 220)
            : mb_substr(str_replace(["\r", "\n"], ' ', $latestMessage), 0, 220);
        $appName = str_replace(["\r", "\n"], ' ', (string) ($settings['app_name'] ?? 'Zyvora'));
        $appUrl = (string) ($settings['app_url'] ?? '');

        $summary = sprintf(
            '[%s] %d errors recorded in the last %d minutes (threshold: %d).',
            $appName,
            $errorCount,
            $windowMinutes,
            $threshold
        );

        if ($webhook !== '' && function_exists('curl_init')) {
            $resolved = resolve_safe_alert_webhook($webhook);
            if ($resolved['ok']) {
                $payload = json_encode([
                    'text' => $summary . ($safeMessage !== '' ? ' Latest: ' . $safeMessage : ''),
                    'app' => $appName,
                    'url' => $appUrl,
                    'source' => $safeSource,
                    'error_count' => $errorCount,
                    'window_minutes' => $windowMinutes,
                    'latest_message' => $safeMessage,
                    'timestamp' => gmdate('c'),
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                if ($payload !== false) {
                    $ch = curl_init($webhook);
                    if ($ch !== false) {
                        $curlOpts = [
                            CURLOPT_POST => true,
                            CURLOPT_POSTFIELDS => $payload,
                            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CONNECTTIMEOUT => 3,
                            CURLOPT_TIMEOUT => 5,
                            CURLOPT_FOLLOWLOCATION => false,
                            CURLOPT_SSL_VERIFYPEER => true,
                            CURLOPT_SSL_VERIFYHOST => 2,
                        ];
                        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
                            $curlOpts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
                        }
                        // Pin the validated public IP to eliminate DNS-rebinding windows between check and request.
                        if (defined('CURLOPT_RESOLVE') && filter_var($resolved['host'], FILTER_VALIDATE_IP) === false) {
                            $resolveIp = str_contains($resolved['ip'], ':') ? '[' . $resolved['ip'] . ']' : $resolved['ip'];
                            $curlOpts[CURLOPT_RESOLVE] = [$resolved['host'] . ':' . $resolved['port'] . ':' . $resolveIp];
                        }
                        curl_setopt_array($ch, $curlOpts);
                        @curl_exec($ch);
                        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        if ($code >= 200 && $code < 300) {
                            $sentAny = true;
                        }
                    }
                }
            }
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && function_exists('send_mail')) {
            try {
                $body = $summary . "\n"
                    . ($appUrl !== '' ? "Site: {$appUrl}\n" : '')
                    . ($safeMessage !== '' ? "Latest error: {$safeMessage}\n" : '')
                    . 'Time (UTC): ' . gmdate('c') . "\n"
                    . 'Check /admin/health or storage/logs/app.log for details.';
                $subject = mb_substr($appName . ' error alert', 0, 120);
                $res = send_mail($settings, $email, $subject, nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')), $body);
                if (!empty($res['ok'])) {
                    $sentAny = true;
                }
            } catch (Throwable) {
                // Alert failures must never crash the main application.
            }
        }

        if ($sentAny) {
            rewind($stateFp);
            ftruncate($stateFp, 0);
            fwrite($stateFp, (string) time());
            fflush($stateFp);
            @chmod($stateFile, 0640);
        }
    } finally {
        @flock($stateFp, LOCK_UN);
        @fclose($stateFp);
    }

    return $sentAny;
}
