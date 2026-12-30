<?php
declare(strict_types=1);

/**
 * Purpose: Create the products table for STORE businesses.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates products table and business_id index if absent.
 * Security notes: Prices stored strictly as integer kobo; scoped by business_id.
 * Uses: app/lib/database/run_migrations.php, businesses and categories tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            category_id INTEGER NULL,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            description TEXT NULL,
            price_kobo INTEGER NOT NULL DEFAULT 0 CHECK (price_kobo >= 0),
            compare_at_kobo INTEGER NULL CHECK (compare_at_kobo IS NULL OR compare_at_kobo >= 0),
            is_available INTEGER NOT NULL DEFAULT 1,
            is_featured INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            UNIQUE (business_id, slug),
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_business_id ON products (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_category_id ON products (category_id)');
};
