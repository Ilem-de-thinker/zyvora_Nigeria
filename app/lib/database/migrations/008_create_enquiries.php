<?php
declare(strict_types=1);

/**
 * Purpose: Create the enquiries table storing customer enquiries submitted on merchant pages.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates enquiries table and business_id index if absent.
 * Security notes: Scoped by business_id; form submissions must be CSRF-protected and rate-limited.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS enquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            customer_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            message TEXT NOT NULL,
            source TEXT NOT NULL DEFAULT 'page',
            status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'read', 'archived')),
            created_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_enquiries_business_id ON enquiries (business_id)');
};
