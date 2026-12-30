<?php
declare(strict_types=1);

/**
 * Purpose: Check server readiness (PHP version, extensions, database, writable paths) at GET /health.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Sends HTML health page OR JSON uptime monitor response (?format=json / Accept: application/json)
 *          with HTTP 200 (ok) or 503 (action needed).
 * Security notes: Shows pass/fail status without leaking secrets, credentials, env values, or filesystem paths.
 *                 When HEALTH_TOKEN is configured, hides detailed PHP/extension/log info from unauthenticated callers
 *                 in both JSON and HTML responses. Sets no-referrer and nosniff headers.
 * Uses: app/lib/http/render_view.php, app/views/health.php, count_recent_log_errors(), db_driver().
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $checks = [];
    $dbDriver = db_driver($pdo);
    $wantsJson = strtolower((string) ($_GET['format'] ?? '')) === 'json'
        || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

    // Confirm PHP 8.3+ is running.
    $phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
    $checks[] = [
        'key' => 'php_version',
        'label' => 'PHP version',
        'detail' => PHP_VERSION,
        'ok' => $phpOk,
        'fix' => $phpOk ? '' : 'Upgrade PHP to 8.3 or newer on your host.',
    ];

    // Check required extensions for the active database driver, uploads, email, HTTP calls, and UTF-8 text.
    $dbExtensions = $dbDriver === 'mysql' ? ['pdo_mysql'] : ['pdo_sqlite', 'sqlite3'];
    $requiredExtensions = array_merge($dbExtensions, ['mbstring', 'fileinfo', 'gd', 'curl', 'openssl', 'json']);
    foreach ($requiredExtensions as $ext) {
        if ($ext === 'pdo_sqlite') {
            $loaded = in_array('sqlite', PDO::getAvailableDrivers(), true);
        } elseif ($ext === 'pdo_mysql') {
            $loaded = in_array('mysql', PDO::getAvailableDrivers(), true);
        } else {
            $loaded = extension_loaded($ext);
        }

        $checks[] = [
            'key' => 'ext_' . $ext,
            'label' => 'Extension: ' . $ext,
            'detail' => $loaded ? 'Loaded' : 'Missing',
            'ok' => $loaded,
            'fix' => $loaded ? '' : 'Enable the "' . $ext . '" PHP extension in php.ini or your hosting panel.',
        ];
    }

    // Confirm the active database (SQLite or MySQL) is reachable and migrations table is populated.
    $migrationCount = 0;
    $dbOk = false;
    $dbDetail = 'Unavailable';
    try {
        if ($dbDriver === 'mysql') {
            $pdo->query('SELECT 1');
            $stmt = $pdo->query('SELECT COUNT(*) FROM migrations');
            $migrationCount = $stmt ? (int) $stmt->fetchColumn() : 0;
            $dbOk = $migrationCount > 0;
            $dbDetail = $dbOk ? 'Connected (' . $migrationCount . ' migrations applied)' : 'Connected (migrations pending)';
        } else {
            $dbPath = (string) ($settings['db']['sqlite_path'] ?? $settings['paths']['database']);
            $dbExists = is_file($dbPath) && !is_link($dbPath);
            if ($dbExists) {
                $stmt = $pdo->query('SELECT COUNT(*) FROM migrations');
                $migrationCount = $stmt ? (int) $stmt->fetchColumn() : 0;
            }
            $dbOk = $dbExists && $migrationCount > 0;
            $dbDetail = $dbExists ? 'Ready (' . $migrationCount . ' migrations applied)' : 'Missing';
        }
    } catch (Throwable) {
        $dbOk = false;
        $dbDetail = 'Connection or schema check failed';
    }
    $checks[] = [
        'key' => 'database',
        'label' => $dbDriver === 'mysql' ? 'MySQL database' : 'SQLite database',
        'detail' => $dbDetail,
        'ok' => $dbOk,
        'fix' => $dbOk ? '' : ($dbDriver === 'mysql'
            ? 'Verify DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS and run migrations.'
            : 'Ensure storage/ is writable so the app can create database.sqlite automatically.'),
    ];

    // Confirm critical runtime folders are writable by the PHP process.
    $writableDirs = [
        'storage/' => (string) $settings['paths']['storage'],
        'storage/logs/' => (string) $settings['paths']['logs'],
        'storage/cache/' => (string) $settings['paths']['cache'],
        'storage/rate_limits/' => (string) $settings['paths']['rate_limits'],
        'public/uploads/' => (string) $settings['paths']['uploads'],
    ];

    foreach ($writableDirs as $label => $dirPath) {
        $isWritable = is_dir($dirPath) && !is_link($dirPath) && is_writable($dirPath);
        $checks[] = [
            'key' => 'dir_' . trim(str_replace('/', '_', $label), '_'),
            'label' => 'Writable: ' . $label,
            'detail' => $isWritable ? 'Writable' : 'Not writable',
            'ok' => $isWritable,
            'fix' => $isWritable ? '' : 'Make ' . $label . ' writable by the web server user (chmod 755 or 775).',
        ];
    }

    $allOk = !in_array(false, array_column($checks, 'ok'), true);
    $httpCode = $allOk ? 200 : 503;

    $healthToken = trim((string) ($settings['monitoring']['health_token'] ?? ''));
    $headerToken = trim((string) ($_SERVER['HTTP_X_HEALTH_TOKEN'] ?? ''));
    $queryToken = trim((string) ($_GET['token'] ?? ''));
    $providedToken = $headerToken !== '' ? $headerToken : $queryToken;
    $isAdminSession = (($_SESSION['user_role'] ?? '') === 'admin') && !empty($_SESSION['user_id']);
    $showDetails = $healthToken === ''
        || $isAdminSession
        || ($providedToken !== '' && hash_equals($healthToken, $providedToken));

    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    http_response_code($httpCode);

    if ($wantsJson) {
        $payload = [
            'status' => $allOk ? 'ok' : 'degraded',
            'timestamp' => gmdate('c'),
            'db_driver' => $dbDriver,
        ];

        if ($showDetails) {
            $logStats = ['errors' => 0, 'warnings' => 0];
            try {
                $logStats = count_recent_log_errors((string) $settings['paths']['logs'], 60);
            } catch (Throwable) {
                // Log read errors must not break health checks.
            }
            $payload['errors_last_hour'] = $logStats['errors'];
            $payload['warnings_last_hour'] = $logStats['warnings'];
            $payload['checks'] = array_map(
                static fn(array $c): array => [
                    'key' => (string) $c['key'],
                    'label' => (string) $c['label'],
                    'ok' => (bool) $c['ok'],
                    'detail' => (string) $c['detail'],
                ],
                $checks
            );
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $viewChecks = $showDetails
        ? $checks
        : [[
            'label' => 'Service status',
            'detail' => $allOk ? 'Healthy' : 'Degraded',
            'ok' => $allOk,
            'fix' => '',
        ]];

    echo render_view((string) $settings['paths']['views'], 'health', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Health check — Zyvora NG',
        'checks' => $viewChecks,
        'allOk' => $allOk,
    ]);
};
