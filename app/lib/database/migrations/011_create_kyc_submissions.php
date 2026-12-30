<?php
declare(strict_types=1);

/**
 * Purpose: Create the kyc_submissions table for optional merchant verification records.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates kyc_submissions table and business_id index if absent.
 * Security notes: Scoped by business_id; document paths must point to non-executable private storage.
 * Uses: app/lib/database/run_migrations.php, businesses and users tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS kyc_submissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            document_type TEXT NOT NULL,
            document_path TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
            reviewer_note TEXT NULL,
            reviewed_by INTEGER NULL,
            reviewed_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_kyc_submissions_business_id ON kyc_submissions (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_kyc_submissions_status ON kyc_submissions (status)');
};
