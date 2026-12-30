<?php
declare(strict_types=1);

/**
 * Purpose: Create the categories table owned by each business.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates categories table and business_id index if absent.
 * Security notes: Scoped by business_id for multi-tenant isolation.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            UNIQUE (business_id, slug),
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    // Index business_id for fast tenant-scoped queries.
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_categories_business_id ON categories (business_id)');
};
