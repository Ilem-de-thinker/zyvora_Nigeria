<?php
declare(strict_types=1);

/**
 * Purpose: Add editable Business-type page fields, section toggles, service images, and portfolio categories.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Adds columns to businesses, services, and portfolio_items tables.
 * Security notes: Schema-only migration; stores merchant text, JSON config arrays, and server-side image paths.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Merchant-editable Business-page headline, 3-step process, testimonials, and section on/off toggles.
    $businessColumns = [
        'ALTER TABLE businesses ADD COLUMN hero_headline TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN how_i_work_json TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN testimonials_json TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN sections_json TEXT NULL',
    ];
    foreach ($businessColumns as $sql) {
        $pdo->exec($sql);
    }

    // Service cover image and featured flag for the Business home overview.
    $pdo->exec('ALTER TABLE services ADD COLUMN image_path TEXT NULL');
    $pdo->exec('ALTER TABLE services ADD COLUMN is_featured INTEGER NOT NULL DEFAULT 0');

    // Portfolio category label (for gallery filter chips) and featured flag for home grid.
    $pdo->exec('ALTER TABLE portfolio_items ADD COLUMN category TEXT NULL');
    $pdo->exec('ALTER TABLE portfolio_items ADD COLUMN is_featured INTEGER NOT NULL DEFAULT 0');
};
