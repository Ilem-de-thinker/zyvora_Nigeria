<?php
declare(strict_types=1);

/**
 * Purpose: Create the audit_log table capturing key admin and merchant security events.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates audit_log table and indexes if absent.
 * Security notes: Never record passwords, session tokens, CSRF tokens, or API keys in details_json.
 * Uses: app/lib/database/run_migrations.php, businesses and users tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NULL,
            user_id INTEGER NULL,
            action TEXT NOT NULL,
            entity_type TEXT NULL,
            entity_id INTEGER NULL,
            details_json TEXT NULL,
            ip_address TEXT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE SET NULL,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_audit_log_business_id ON audit_log (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_audit_log_user_id ON audit_log (user_id)');
};
