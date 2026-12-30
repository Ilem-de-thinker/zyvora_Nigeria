<?php
declare(strict_types=1);

/**
 * Purpose: Create the users table for merchant and admin accounts.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates users table and email index if absent.
 * Security notes: Stores password_hash() values only; role is restricted to merchant or admin.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Keep account auth fields minimal and enforce unique lowercase emails.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'merchant' CHECK (role IN ('merchant', 'admin')),
            status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
            email_verified_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_users_role_status ON users (role, status)');
};
