<?php
declare(strict_types=1);

/**
 * Purpose: Build the central application settings array from environment values and brand config.
 * Inputs: $basePath (string) project root path; $_ENV / getenv() values loaded via load_env().
 * Outputs: Associative array of non-secret runtime settings, brand identity, derived URL/domain, paths, and integration configs.
 * Security notes: Fails loudly when APP_URL is missing in production; never hard-codes secrets or keys.
 * Uses: app/lib/security/load_env.php, app/config/brand.php.
 */

require_once __DIR__ . '/brand.php';

/**
 * Build runtime settings using safe defaults for local development and strict checks in production.
 *
 * @param string $basePath Absolute path to the project root directory.
 * @return array<string, mixed>
 */
function load_app_settings(string $basePath): array
{
    $root = rtrim($basePath, '/');
    $brand = load_brand_config();
    $env = strtolower(trim((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production')));
    $isProduction = $env === 'production';

    $rawAppUrl = trim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''));
    if ($rawAppUrl === '') {
        if ($isProduction) {
            throw new RuntimeException('APP_URL is required when APP_ENV=production. Set APP_URL in your environment (for example https://zyvora.com.ng).');
        }
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https'
            : 'http';
        $host = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? ''));
        $rawAppUrl = $host !== '' ? $scheme . '://' . $host : 'https://' . (string) $brand['domain'];
    }

    $appUrl = rtrim($rawAppUrl, '/');
    $parsedUrl = parse_url($appUrl);
    $appScheme = strtolower((string) ($parsedUrl['scheme'] ?? 'https'));
    $appHost = strtolower((string) ($parsedUrl['host'] ?? $brand['domain']));
    if ($isProduction && (!in_array($appScheme, ['http', 'https'], true) || $appHost === '')) {
        throw new RuntimeException('APP_URL must be a valid http(s) URL when APP_ENV=production.');
    }

    $baseDomain = preg_replace('/^www\./i', '', $appHost) ?: (string) $brand['domain'];
    $cookieSecure = $appScheme === 'https';

    $storageDir = $root . '/storage';
    $rawDriver = strtolower(trim((string) ($_ENV['DB_DRIVER'] ?? getenv('DB_DRIVER') ?: 'sqlite')));
    if (!in_array($rawDriver, ['sqlite', 'mysql'], true)) {
        throw new RuntimeException('Unsupported DB_DRIVER "' . $rawDriver . '". Allowed values are "sqlite" or "mysql".');
    }

    // Confine optional DB_SQLITE_PATH strictly inside storage/ (prevents path traversal or arbitrary file access).
    $sqlitePath = $storageDir . '/database.sqlite';
    $customSqlite = trim((string) ($_ENV['DB_SQLITE_PATH'] ?? getenv('DB_SQLITE_PATH') ?: ''));
    if ($customSqlite !== '') {
        if (str_contains($customSqlite, "\0") || preg_match('/(^|[\\\\\/])\.\.([\\\\\/]|$)/', $customSqlite) === 1) {
            throw new RuntimeException('DB_SQLITE_PATH must stay inside storage/ without path traversal segments.');
        }
        $candidate = str_starts_with($customSqlite, '/') ? $customSqlite : $root . '/' . ltrim($customSqlite, '/');
        $storageReal = realpath($storageDir);
        $parentReal = realpath(dirname($candidate));
        if ($storageReal === false || $parentReal === false) {
            throw new RuntimeException('DB_SQLITE_PATH parent directory must exist inside storage/.');
        }
        $storagePrefix = rtrim($storageReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($parentReal !== $storageReal && !str_starts_with($parentReal . DIRECTORY_SEPARATOR, $storagePrefix)) {
            throw new RuntimeException('DB_SQLITE_PATH must reside inside the storage/ directory.');
        }
        $sqlitePath = $parentReal . DIRECTORY_SEPARATOR . basename($candidate);
    }

    $dbCharset = strtolower(trim((string) ($_ENV['DB_CHARSET'] ?? getenv('DB_CHARSET') ?: 'utf8mb4')));
    if (!in_array($dbCharset, ['utf8mb4', 'utf8mb3'], true)) {
        $dbCharset = 'utf8mb4';
    }

    return [
        'brand' => $brand,
        'app_name' => (string) $brand['shortName'],
        'app_full_name' => (string) $brand['name'],
        'app_url' => $appUrl,
        'app_scheme' => $appScheme,
        'base_domain' => $baseDomain,
        'cookie_secure' => $cookieSecure,
        'app_env' => $env,
        'is_production' => $isProduction,
        'admin_email' => (string) ($_ENV['ADMIN_EMAIL'] ?? getenv('ADMIN_EMAIL') ?: ''),
        'paths' => [
            'root' => $root,
            'public' => $root . '/public',
            'uploads' => $root . '/public/uploads',
            'views' => $root . '/app/views',
            'storage' => $storageDir,
            'database' => $sqlitePath,
            'logs' => $root . '/storage/logs',
            'cache' => $root . '/storage/cache',
            'rate_limits' => $root . '/storage/rate_limits',
            'kyc' => $root . '/data/kyc',
            'support' => $root . '/data/support',
            'migrations' => $root . '/app/lib/database/migrations',
        ],
        'uploads' => [
            'max_bytes' => 5 * 1024 * 1024,
            'allowed_mimes' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ],
        ],
        'google' => [
            'client_id' => trim((string) ($_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '')),
            'client_secret' => trim((string) ($_ENV['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: '')),
            'redirect_uri' => $appUrl . '/auth/google/callback',
        ],
        'paystack' => [
            'secret_key' => (string) ($_ENV['PAYSTACK_SECRET_KEY'] ?? getenv('PAYSTACK_SECRET_KEY') ?: ''),
            'public_key' => (string) ($_ENV['PAYSTACK_PUBLIC_KEY'] ?? getenv('PAYSTACK_PUBLIC_KEY') ?: ''),
        ],
        'groq' => [
            'api_key' => (string) ($_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?: ''),
            'base_url' => rtrim((string) ($_ENV['GROQ_BASE_URL'] ?? getenv('GROQ_BASE_URL') ?: 'https://api.groq.com/openai/v1'), '/'),
            'text_model' => (string) ($_ENV['GROQ_TEXT_MODEL'] ?? getenv('GROQ_TEXT_MODEL') ?: 'openai/gpt-oss-120b'),
            'vision_model' => (string) ($_ENV['GROQ_VISION_MODEL'] ?? getenv('GROQ_VISION_MODEL') ?: 'qwen/qwen3.8-27b'),
            'stt_model' => (string) ($_ENV['GROQ_STT_MODEL'] ?? getenv('GROQ_STT_MODEL') ?: 'whisper-large-v3-turbo'),
        ],
        'mail' => [
            'host' => (string) ($_ENV['MAIL_HOST'] ?? getenv('MAIL_HOST') ?: ''),
            'port' => (int) ($_ENV['MAIL_PORT'] ?? getenv('MAIL_PORT') ?: 587),
            'encryption' => (string) ($_ENV['MAIL_ENCRYPTION'] ?? getenv('MAIL_ENCRYPTION') ?: 'tls'),
            'username' => (string) ($_ENV['MAIL_USERNAME'] ?? getenv('MAIL_USERNAME') ?: ''),
            'password' => (string) ($_ENV['MAIL_PASSWORD'] ?? getenv('MAIL_PASSWORD') ?: ''),
            'from_address' => (string) ($_ENV['MAIL_FROM_ADDRESS'] ?? getenv('MAIL_FROM_ADDRESS') ?: $brand['noReplyEmail']),
            'from_name' => (string) ($_ENV['MAIL_FROM_NAME'] ?? getenv('MAIL_FROM_NAME') ?: $brand['shortName']),
        ],
        'kyc' => [
            'encryption_key' => (string) ($_ENV['KYC_ENCRYPTION_KEY'] ?? getenv('KYC_ENCRYPTION_KEY') ?: ''),
            'nin_provider_enabled' => filter_var((string) ($_ENV['NIN_PROVIDER_ENABLED'] ?? getenv('NIN_PROVIDER_ENABLED') ?: 'false'), FILTER_VALIDATE_BOOLEAN),
            'retention_days' => max(7, (int) ($_ENV['KYC_RETENTION_DAYS'] ?? getenv('KYC_RETENTION_DAYS') ?: 90)),
            'max_bytes' => 5 * 1024 * 1024,
        ],
        'db' => [
            'driver' => $rawDriver,
            'sqlite_path' => $sqlitePath,
            'host' => trim((string) ($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '')),
            'port' => max(1, min(65535, (int) ($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306))),
            'name' => trim((string) ($_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '')),
            'user' => (string) ($_ENV['DB_USER'] ?? getenv('DB_USER') ?: ''),
            'pass' => (string) ($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: ''),
            'charset' => $dbCharset,
        ],
        'monitoring' => [
            'log_max_bytes' => max(65536, (int) ($_ENV['LOG_MAX_BYTES'] ?? getenv('LOG_MAX_BYTES') ?: (5 * 1024 * 1024))),
            'log_max_files' => max(1, min(30, (int) ($_ENV['LOG_MAX_FILES'] ?? getenv('LOG_MAX_FILES') ?: 7))),
            'alert_webhook_url' => trim((string) ($_ENV['ALERT_WEBHOOK_URL'] ?? getenv('ALERT_WEBHOOK_URL') ?: '')),
            'alert_email' => trim((string) ($_ENV['ALERT_EMAIL'] ?? getenv('ALERT_EMAIL') ?: '')),
            'alert_error_threshold' => max(1, (int) ($_ENV['ALERT_ERROR_THRESHOLD'] ?? getenv('ALERT_ERROR_THRESHOLD') ?: 10)),
            'alert_window_minutes' => max(1, (int) ($_ENV['ALERT_WINDOW_MINUTES'] ?? getenv('ALERT_WINDOW_MINUTES') ?: 15)),
            'alert_cooldown_minutes' => max(1, (int) ($_ENV['ALERT_COOLDOWN_MINUTES'] ?? getenv('ALERT_COOLDOWN_MINUTES') ?: 30)),
            'health_token' => trim((string) ($_ENV['HEALTH_TOKEN'] ?? getenv('HEALTH_TOKEN') ?: '')),
        ],
        'support' => [
            'email' => (string) $brand['supportEmail'],
            'whatsapp' => (string) $brand['supportWhatsApp'],
            'hours' => trim((string) ($_ENV['SUPPORT_HOURS'] ?? getenv('SUPPORT_HOURS') ?: 'Mon–Sat, 9:00am–6:00pm WAT')),
            'sla_first_response_hours' => max(1, (int) ($_ENV['SUPPORT_SLA_FIRST_RESPONSE_HOURS'] ?? getenv('SUPPORT_SLA_FIRST_RESPONSE_HOURS') ?: 4)),
            'sla_resolution_hours' => max(1, (int) ($_ENV['SUPPORT_SLA_RESOLUTION_HOURS'] ?? getenv('SUPPORT_SLA_RESOLUTION_HOURS') ?: 48)),
            'escalation_after_hours' => max(1, (int) ($_ENV['SUPPORT_ESCALATION_AFTER_HOURS'] ?? getenv('SUPPORT_ESCALATION_AFTER_HOURS') ?: 72)),
            'dispute_window_hours' => max(1, (int) ($_ENV['SUPPORT_DISPUTE_WINDOW_HOURS'] ?? getenv('SUPPORT_DISPUTE_WINDOW_HOURS') ?: 72)),
            'max_attachment_bytes' => 5 * 1024 * 1024,
        ],
    ];
}
