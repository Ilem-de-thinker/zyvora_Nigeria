<?php
declare(strict_types=1);

/**
 * Purpose: Add footer_note to businesses, id_number to kyc_submissions, and update enquiries.status CHECK to new/contacted/closed.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Migrates businesses, kyc_submissions, and enquiries tables safely without dropping existing enquiry rows.
 * Security notes: Schema-only migration; uses transaction-safe table swap for SQLite CHECK constraint update.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Merchant-editable footer note displayed on Store and Business pages.
    $pdo->exec('ALTER TABLE businesses ADD COLUMN footer_note TEXT NULL');

    // Optional government ID number saved alongside merchant KYC photo uploads.
    $pdo->exec('ALTER TABLE kyc_submissions ADD COLUMN id_number TEXT NULL');

    // Rebuild enquiries table to enforce the dashboard inbox statuses: new, contacted, closed.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    try {
        $pdo->exec(
            "CREATE TABLE enquiries_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                business_id INTEGER NOT NULL,
                customer_name TEXT NOT NULL,
                phone TEXT NOT NULL,
                message TEXT NOT NULL,
                source TEXT NOT NULL DEFAULT 'page',
                status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'contacted', 'closed')),
                created_at TEXT NOT NULL,
                FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
            )"
        );

        $pdo->exec(
            "INSERT INTO enquiries_new (id, business_id, customer_name, phone, message, source, status, created_at)
             SELECT id, business_id, customer_name, phone, message, source,
                    CASE status
                        WHEN 'read' THEN 'contacted'
                        WHEN 'archived' THEN 'closed'
                        WHEN 'contacted' THEN 'contacted'
                        WHEN 'closed' THEN 'closed'
                        ELSE 'new'
                    END,
                    created_at
             FROM enquiries"
        );

        $pdo->exec('DROP TABLE enquiries');
        $pdo->exec('ALTER TABLE enquiries_new RENAME TO enquiries');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_enquiries_business_id ON enquiries (business_id)');
    } finally {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
};
