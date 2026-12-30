<?php
declare(strict_types=1);

/**
 * Purpose: Create the rate_limits table for fixed-window request throttling.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates rate_limits table and reset_at index if absent.
 * Security notes: Stores hashed bucket keys instead of raw emails or IP addresses.
 * Uses: app/lib/database/run_migrations.php, app/lib/security/check_rate_limit.php.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rate_limits (
            bucket_key TEXT PRIMARY KEY,
            scope TEXT NOT NULL,
            attempts INTEGER NOT NULL DEFAULT 0,
            reset_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_rate_limits_reset_at ON rate_limits (reset_at)');
};
