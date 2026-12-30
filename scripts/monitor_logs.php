#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Purpose: CLI cron script to rotate oversized logs, count recent errors, and trigger threshold alerts.
 * Usage: php scripts/monitor_logs.php [--fail-on-alert]
 * Security notes: CLI-only; locked against overlapping cron runs; reads config strictly from env; outputs safe JSON summary.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/lib/http/load_helpers.php';
require_once $root . '/app/config/app_settings.php';

load_helpers($root);
load_env($root);
$settings = load_app_settings($root);

$logDir = rtrim((string) $settings['paths']['logs'], '/');
if ($logDir === '' || is_link($logDir)) {
    fwrite(STDERR, "Invalid log directory.\n");
    exit(1);
}
if (!is_dir($logDir) && !@mkdir($logDir, 0750, true) && !is_dir($logDir)) {
    fwrite(STDERR, "Log directory is not writable.\n");
    exit(1);
}

$cronLockPath = $logDir . '/.monitor.lock';
if (is_link($cronLockPath)) {
    fwrite(STDERR, "Refusing to use symlink lock file.\n");
    exit(1);
}
$lockFp = @fopen($cronLockPath, 'c');
if ($lockFp === false || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo json_encode(['time' => gmdate('c'), 'skipped' => 'already_running'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

try {
    $logPath = $logDir . '/app.log';
    $mon = is_array($settings['monitoring'] ?? null) ? $settings['monitoring'] : [];
    $maxBytes = (int) ($mon['log_max_bytes'] ?? (5 * 1024 * 1024));
    $maxFiles = (int) ($mon['log_max_files'] ?? 7);
    $windowMinutes = (int) ($mon['alert_window_minutes'] ?? 15);
    $threshold = (int) ($mon['alert_error_threshold'] ?? 10);

    $rotated = rotate_log_file($logPath, $maxBytes, $maxFiles);
    $stats = count_recent_log_errors($logDir, $windowMinutes);
    $alertTriggered = $stats['errors'] >= $threshold;
    $alertSent = $alertTriggered
        ? maybe_send_error_alert($settings, 'cron', $stats['errors'], $stats['latest_message'])
        : false;

    echo json_encode([
        'time' => gmdate('c'),
        'rotated' => $rotated,
        'window_minutes' => $windowMinutes,
        'threshold' => $threshold,
        'errors' => $stats['errors'],
        'warnings' => $stats['warnings'],
        'alert_triggered' => $alertTriggered,
        'alert_sent' => $alertSent,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;

    $failOnAlert = in_array('--fail-on-alert', $argv ?? [], true);
    $exitCode = ($failOnAlert && $alertTriggered) ? 1 : 0;
} finally {
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
}

exit($exitCode);
