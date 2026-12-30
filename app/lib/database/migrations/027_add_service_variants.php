<?php
declare(strict_types=1);

/**
 * Purpose: Create service_variants table so Business services support selectable options, price differences, and durations.
 * Inputs: $pdo (PDO) SQLite connection passed by run_migrations().
 * Outputs: Creates service_variants table and index idempotently.
 * Security notes: Schema-only migration with business_id foreign key cascade; integer kobo deltas only.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS service_variants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            service_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            price_delta_kobo INTEGER NOT NULL DEFAULT 0,
            duration_label TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_service_variants_svc ON service_variants (business_id, service_id, sort_order)');
};
