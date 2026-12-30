<?php
declare(strict_types=1);

/**
 * Purpose: Add payload_json to ai_jobs and create ai_drafts table preserving uploaded draft images.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Safely alters ai_jobs and creates ai_drafts table if absent.
 * Security notes: Scoped by business_id with foreign key cascade; never stores API keys or auth tokens.
 * Uses: app/lib/database/run_migrations.php, businesses and ai_jobs tables.
 */

return static function (PDO $pdo): void {
    // Check ai_jobs columns so re-running migrations remains idempotent.
    $cols = $pdo->query('PRAGMA table_info(ai_jobs)')->fetchAll() ?: [];
    $hasPayload = false;
    foreach ($cols as $col) {
        if ((string) ($col['name'] ?? '') === 'payload_json') {
            $hasPayload = true;
            break;
        }
    }
    if (!$hasPayload) {
        $pdo->exec('ALTER TABLE ai_jobs ADD COLUMN payload_json TEXT NULL');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ai_drafts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            job_id INTEGER NULL,
            item_type TEXT NOT NULL CHECK (item_type IN ('product', 'service')),
            name TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            suggested_price_kobo INTEGER NOT NULL DEFAULT 0 CHECK (suggested_price_kobo >= 0),
            price_range_label TEXT NOT NULL DEFAULT '',
            category_name TEXT NOT NULL DEFAULT '',
            images_json TEXT NOT NULL DEFAULT '[]',
            status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'published', 'discarded')),
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (job_id) REFERENCES ai_jobs (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_ai_drafts_business_status ON ai_drafts (business_id, status)');
};
