<?php
declare(strict_types=1);

/**
 * Purpose: Create the password_resets table holding hashed one-time reset tokens.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates password_resets table and user_id/token indexes if absent.
 * Security notes: Store SHA-256 token hashes only, never raw reset tokens; expire promptly.
 * Uses: app/lib/database/run_migrations.php, users table.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS password_resets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL UNIQUE,
            expires_at TEXT NOT NULL,
            used_at TEXT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_password_resets_user_id ON password_resets (user_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_password_resets_expires_at ON password_resets (expires_at)');
};
