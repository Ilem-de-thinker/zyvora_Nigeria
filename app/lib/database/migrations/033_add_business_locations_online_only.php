<?php
declare(strict_types=1);

/**
 * Purpose: Migration 033 — Add non-destructive merchant location list, online-only toggle,
 *          and service areas columns to businesses without altering any existing merchant data.
 * Inputs: $pdo (PDO) SQLite connection.
 * Outputs: Adds is_online_only, locations_json, and service_areas_text columns if missing.
 * Security notes: Uses idempotent PRAGMA table_info checks; preserves all existing rows untouched.
 * Uses: Called automatically by run_migrations().
 */

return static function (PDO $pdo): void {
    $cols = $pdo->query('PRAGMA table_info("businesses")')?->fetchAll() ?: [];
    $existing = [];
    foreach ($cols as $row) {
        if (isset($row['name'])) {
            $existing[(string) $row['name']] = true;
        }
    }

    if (!isset($existing['is_online_only'])) {
        $pdo->exec('ALTER TABLE "businesses" ADD COLUMN "is_online_only" INTEGER NOT NULL DEFAULT 0');
    }
    if (!isset($existing['locations_json'])) {
        $pdo->exec('ALTER TABLE "businesses" ADD COLUMN "locations_json" TEXT NOT NULL DEFAULT \'[]\'');
    }
    if (!isset($existing['service_areas_text'])) {
        $pdo->exec('ALTER TABLE "businesses" ADD COLUMN "service_areas_text" TEXT NOT NULL DEFAULT \'\'');
    }
};
