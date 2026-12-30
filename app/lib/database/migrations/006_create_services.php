<?php
declare(strict_types=1);

/**
 * Purpose: Create the services table for BUSINESS (service-based) pages.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates services table and business_id index if absent.
 * Security notes: Prices stored strictly as integer kobo; scoped by business_id.
 * Uses: app/lib/database/run_migrations.php, businesses and categories tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            category_id INTEGER NULL,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            description TEXT NULL,
            price_kobo INTEGER NULL CHECK (price_kobo IS NULL OR price_kobo >= 0),
            price_label TEXT NULL,
            duration_label TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            UNIQUE (business_id, slug),
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_services_business_id ON services (business_id)');
};
