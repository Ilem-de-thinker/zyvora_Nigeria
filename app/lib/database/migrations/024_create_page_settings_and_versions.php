<?php
declare(strict_types=1);

/**
 * Purpose: Create page_settings (draft/published JSON + revision) and page_versions (last 10 published snapshots).
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates page_settings and page_versions tables idempotently.
 * Security notes: Schema-only migration; stores validated plain-text JSON scoped strictly by business_id.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS page_settings (
            business_id INTEGER PRIMARY KEY,
            draft_json TEXT NOT NULL,
            published_json TEXT NOT NULL,
            revision INTEGER NOT NULL DEFAULT 1,
            updated_at TEXT NOT NULL,
            published_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS page_versions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            version_number INTEGER NOT NULL,
            snapshot_json TEXT NOT NULL,
            created_by INTEGER NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_page_versions_biz ON page_versions (business_id, id DESC)');
};
