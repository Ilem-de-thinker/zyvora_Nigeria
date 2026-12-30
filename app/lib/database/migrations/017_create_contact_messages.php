<?php
declare(strict_types=1);

/**
 * Purpose: Create the contact_messages table for public Contact form submissions.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates contact_messages table if absent.
 * Security notes: Submissions are CSRF-protected, rate-limited, validated, and escaped on display.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            phone TEXT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'read', 'archived')),
            ip_address TEXT NULL,
            created_at TEXT NOT NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_contact_messages_status ON contact_messages (status)');
};
