<?php
declare(strict_types=1);

/**
 * Purpose: Create the businesses table for STORE and BUSINESS public pages.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates businesses table and indexes if absent.
 * Security notes: Slug is unique and validated against reserved_slugs.php; every merchant record links to user_id.
 * Uses: app/lib/database/run_migrations.php, users table.
 */

return static function (PDO $pdo): void {
    // One row represents either a product-based store or a service-based business.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS businesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL CHECK (type IN ('store', 'business')),
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            whatsapp_number TEXT NOT NULL,
            brand_color TEXT NOT NULL DEFAULT '#1f2933',
            font_choice TEXT NOT NULL DEFAULT 'editorial',
            logo_path TEXT NULL,
            cover_path TEXT NULL,
            about_text TEXT NULL,
            status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('draft', 'active', 'suspended')),
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_businesses_user_id ON businesses (user_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_businesses_type_status ON businesses (type, status)');
};
