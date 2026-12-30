<?php
declare(strict_types=1);

/**
 * Purpose: Create the plans table storing merchant subscription tiers.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates plans table if absent.
 * Security notes: Prices are integer kobo only; billing logic must read prices server-side.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS plans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            monthly_kobo INTEGER NOT NULL DEFAULT 0 CHECK (monthly_kobo >= 0),
            yearly_kobo INTEGER NOT NULL DEFAULT 0 CHECK (yearly_kobo >= 0),
            max_items INTEGER NOT NULL DEFAULT 10,
            allow_custom_color INTEGER NOT NULL DEFAULT 0,
            allow_ai_tools INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )"
    );
};
