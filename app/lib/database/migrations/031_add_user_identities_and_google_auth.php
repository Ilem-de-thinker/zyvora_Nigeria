<?php
declare(strict_types=1);

/**
 * Purpose: Migration 031 — Create user_identities table for Google OAuth 2.0 and add users.has_password flag.
 * Inputs: $pdo (PDO) SQLite database connection.
 * Outputs: Creates user_identities with UNIQUE(provider, provider_sub) and users.has_password column.
 * Security notes: Safe inside outer migration transactions; enforces strict uniqueness on external provider identity IDs.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_identities (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            provider TEXT NOT NULL,
            provider_sub TEXT NOT NULL,
            email TEXT NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE (provider, provider_sub)
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_user_identities_user ON user_identities(user_id)');

    $cols = [];
    foreach ($pdo->query('PRAGMA table_info(users)') as $row) {
        $cols[(string) $row['name']] = true;
    }
    if (!isset($cols['has_password'])) {
        $pdo->exec('ALTER TABLE users ADD COLUMN has_password INTEGER NOT NULL DEFAULT 1');
    }
};
