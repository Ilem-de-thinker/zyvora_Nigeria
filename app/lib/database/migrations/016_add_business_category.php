<?php
declare(strict_types=1);

/**
 * Purpose: Add the category column to the businesses table for onboarding step 2.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Adds nullable TEXT column category to businesses.
 * Security notes: Schema-only migration; user input is stored via prepared statements.
 * Uses: app/lib/database/run_migrations.php, businesses table.
 */

return static function (PDO $pdo): void {
    // Store the merchant's selected business category directly on the business profile.
    $pdo->exec('ALTER TABLE businesses ADD COLUMN category TEXT NULL');
};
