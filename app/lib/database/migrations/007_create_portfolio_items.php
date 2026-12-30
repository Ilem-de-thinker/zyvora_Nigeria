<?php
declare(strict_types=1);

/**
 * Purpose: Create the portfolio_items table showcasing completed work for BUSINESS pages.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates portfolio_items table and business_id index if absent.
 * Security notes: Image paths are random server-generated filenames; scoped by business_id.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS portfolio_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            description TEXT NULL,
            image_path TEXT NOT NULL,
            client_name TEXT NULL,
            completed_on TEXT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_portfolio_items_business_id ON portfolio_items (business_id)');
};
