<?php
declare(strict_types=1);

/**
 * Purpose: Render the admin Platform Health dashboard at GET /admin/health.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders admin/health.php with database size, uploads size, last backup status, and 24-hour error count.
 * Security notes: Guarded strictly by require_admin(); never leaks secrets, env values, or full server stack traces.
 * Uses: require_admin, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    $root = rtrim((string) $settings['paths']['root'], '/');
    $dbPath = (string) $settings['paths']['database'];
    $uploadsPath = $root . '/public/uploads';
    $logPath = $root . '/storage/logs/app.log';
    $backupMetaPath = $root . '/storage/backups/last_backup.json';

    $formatBytes = static function (int $bytes): string {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return number_format($bytes / 1048576, 2) . ' MB';
    };

    $dbIsMysql = db_is_mysql($pdo);
    $dbBytes = db_database_bytes($pdo, $dbPath);
    $walBytes = !$dbIsMysql && is_file($dbPath . '-wal') && !is_link($dbPath . '-wal') ? (int) filesize($dbPath . '-wal') : 0;
    $tableCount = db_count_tables($pdo);

    $uploadsBytes = 0;
    if (is_dir($uploadsPath)) {
        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsPath, FilesystemIterator::SKIP_DOTS));
        foreach ($iter as $file) {
            if ($file->isFile()) {
                $uploadsBytes += $file->getSize();
            }
        }
    }

    // Read last recorded backup timestamp from scripts/backup.sh metadata or latest archive mtime.
    $lastBackup = null;
    if (is_file($backupMetaPath)) {
        $decoded = json_decode((string) file_get_contents($backupMetaPath), true);
        if (is_array($decoded) && !empty($decoded['created_at'])) {
            $lastBackup = $decoded;
        }
    }
    if ($lastBackup === null) {
        $candidates = array_merge(glob($root . '/backups/*.sqlite') ?: [], glob($root . '/storage/backups/*.sqlite') ?: []);
        if ($candidates !== []) {
            usort($candidates, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $latest = $candidates[0];
            $lastBackup = [
                'created_at' => gmdate('c', (int) filemtime($latest)),
                'db_file' => basename($latest),
                'uploads_file' => null,
            ];
        }
    }

    // Count ERROR entries written in the last 24 hours from storage/logs/app.log.
    $cutoff = time() - 86400;
    $errorCount24h = 0;
    $warningCount24h = 0;
    $recentErrors = [];
    if (is_file($logPath)) {
        $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach (array_reverse($lines) as $line) {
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
                $errorCount24h++;
                if (count($recentErrors) < 10) {
                    $recentErrors[] = [
                        'time' => (string) ($entry['time'] ?? ''),
                        'message' => mb_substr((string) ($entry['message'] ?? ''), 0, 180),
                    ];
                }
            } elseif ($lvl === 'WARNING') {
                $warningCount24h++;
            }
        }
    }

    $openReports = (int) ($pdo->query("SELECT COUNT(*) FROM store_reports WHERE status = 'open'")->fetchColumn() ?: 0);
    $hiddenStores = (int) ($pdo->query("SELECT COUNT(*) FROM businesses WHERE status = 'suspended' AND hidden_reason IS NOT NULL AND hidden_reason != ''")->fetchColumn() ?: 0);

    $checks = [
        ['label' => 'storage/ writable', 'ok' => is_writable($root . '/storage')],
        ['label' => 'storage/logs/ writable', 'ok' => is_writable($root . '/storage/logs')],
        ['label' => 'public/uploads/ writable', 'ok' => is_writable($uploadsPath)],
    ];

    echo render_view((string) $settings['paths']['views'], 'admin/health', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Platform health — Admin',
        'activeSection' => 'health',
        'admin' => $admin,
        'dbSizeDisplay' => $formatBytes($dbBytes),
        'walSizeDisplay' => $formatBytes($walBytes),
        'tableCount' => $tableCount,
        'uploadsSizeDisplay' => $formatBytes($uploadsBytes),
        'lastBackup' => $lastBackup,
        'errorCount24h' => $errorCount24h,
        'warningCount24h' => $warningCount24h,
        'recentErrors' => $recentErrors,
        'openReports' => $openReports,
        'hiddenStores' => $hiddenStores,
        'checks' => $checks,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
