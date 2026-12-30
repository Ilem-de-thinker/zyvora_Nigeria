<?php
declare(strict_types=1);

/**
 * Purpose: Add max_images column to plans plus legal_pages and paystack_events tables.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Safely alters plans and creates legal_pages and paystack_events tables if absent.
 * Security notes: Schema only; paystack_events enforces unique references for webhook idempotency.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Check plans columns before ALTER TABLE so repeated runs remain safe.
    $cols = $pdo->query('PRAGMA table_info(plans)')->fetchAll() ?: [];
    $hasMaxImages = false;
    foreach ($cols as $col) {
        if ((string) ($col['name'] ?? '') === 'max_images') {
            $hasMaxImages = true;
            break;
        }
    }
    if (!$hasMaxImages) {
        $pdo->exec('ALTER TABLE plans ADD COLUMN max_images INTEGER NOT NULL DEFAULT 6');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS legal_pages (
            slug TEXT PRIMARY KEY,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            updated_by INTEGER NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS paystack_events (
            reference TEXT PRIMARY KEY,
            event_type TEXT NOT NULL,
            status TEXT NOT NULL,
            processed_at TEXT NOT NULL
        )"
    );
};
