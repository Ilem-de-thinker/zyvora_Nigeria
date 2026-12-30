<?php
declare(strict_types=1);

/**
 * Purpose: Migration 026 adding privacy-friendly daily analytics tables, account deletion cooldown columns, and store hidden reason.
 * Inputs: $pdo (PDO) active SQLite connection.
 * Outputs: None; creates daily_analytics and product_daily_views tables and adds nullable columns idempotently.
 * Security notes: Stores only integer counters per business per UTC day; zero cookies, IPs, or visitor personal data.
 * Uses: run_migrations.php, businesses, products, users tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS daily_analytics (
            business_id INTEGER NOT NULL,
            stat_date TEXT NOT NULL,
            page_views INTEGER NOT NULL DEFAULT 0,
            product_views INTEGER NOT NULL DEFAULT 0,
            whatsapp_clicks INTEGER NOT NULL DEFAULT 0,
            checkout_starts INTEGER NOT NULL DEFAULT 0,
            paid_orders INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (business_id, stat_date),
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS product_daily_views (
            business_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            stat_date TEXT NOT NULL,
            views INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (business_id, product_id, stat_date),
            FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_product_daily_views_date ON product_daily_views (business_id, stat_date)');

    // Add deletion cooldown columns to users only when missing so re-runs remain safe.
    $userCols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll() ?: [], 'name');
    if (!in_array('deletion_requested_at', $userCols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN deletion_requested_at TEXT NULL');
    }
    if (!in_array('deletion_scheduled_at', $userCols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN deletion_scheduled_at TEXT NULL');
    }

    // Store optional admin moderation reason when a store is hidden pending review.
    $bizCols = array_column($pdo->query('PRAGMA table_info(businesses)')->fetchAll() ?: [], 'name');
    if (!in_array('hidden_reason', $bizCols, true)) {
        $pdo->exec('ALTER TABLE businesses ADD COLUMN hidden_reason TEXT NULL');
    }
};
