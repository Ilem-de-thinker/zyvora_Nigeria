<?php
declare(strict_types=1);

/**
 * Purpose: Add schema support for delivery options, product variants, store policies, trust reports, email verification, and admin TOTP 2FA.
 * Inputs: $pdo (PDO) SQLite connection passed by run_migrations().
 * Outputs: Creates/alters tables idempotently without losing existing merchant data.
 * Security notes: Schema-only migration; stores SHA-256 token hashes and integer kobo amounts.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    $hasCol = static function (string $table, string $col) use ($pdo): bool {
        $rows = $pdo->query("PRAGMA table_info({$table})")?->fetchAll() ?: [];
        foreach ($rows as $row) {
            if (($row['name'] ?? '') === $col) {
                return true;
            }
        }
        return false;
    };

    $bizCols = [
        'pickup_enabled' => "INTEGER NOT NULL DEFAULT 1",
        'delivery_mode' => "TEXT NOT NULL DEFAULT 'flat'",
        'delivery_flat_fee_kobo' => "INTEGER NOT NULL DEFAULT 0",
        'delivery_areas_json' => "TEXT NULL",
        'refund_note' => "TEXT NULL",
    ];
    foreach ($bizCols as $name => $def) {
        if (!$hasCol('businesses', $name)) {
            $pdo->exec("ALTER TABLE businesses ADD COLUMN {$name} {$def}");
        }
    }

    $orderCols = [
        'delivery_method' => "TEXT NOT NULL DEFAULT 'delivery'",
        'delivery_area' => "TEXT NULL",
        'delivery_fee_kobo' => "INTEGER NOT NULL DEFAULT 0",
    ];
    foreach ($orderCols as $name => $def) {
        if (!$hasCol('orders', $name)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN {$name} {$def}");
        }
    }

    if (!$hasCol('order_items', 'variant_id')) {
        $pdo->exec('ALTER TABLE order_items ADD COLUMN variant_id INTEGER NULL');
    }

    $firstUserUpgrade = !$hasCol('users', 'totp_enabled');
    $userCols = [
        'terms_accepted_at' => 'TEXT NULL',
        'totp_secret' => 'TEXT NULL',
        'totp_enabled' => 'INTEGER NOT NULL DEFAULT 0',
    ];
    foreach ($userCols as $name => $def) {
        if (!$hasCol('users', $name)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN {$name} {$def}");
        }
    }
    if ($firstUserUpgrade) {
        $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_variants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            price_delta_kobo INTEGER NOT NULL DEFAULT 0,
            stock_qty INTEGER NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_product_variants_prod ON product_variants (business_id, product_id, sort_order)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS subscription_reminders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subscription_id INTEGER NOT NULL,
            reminder_type TEXT NOT NULL CHECK (reminder_type IN ('7d', '1d')),
            sent_at TEXT NOT NULL,
            UNIQUE (subscription_id, reminder_type),
            FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE CASCADE
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS store_reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            reporter_name TEXT NOT NULL,
            reporter_email TEXT NULL,
            reason TEXT NOT NULL,
            details TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'reviewed', 'dismissed')),
            admin_note TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_store_reports_status ON store_reports (status, id DESC)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS email_verifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL UNIQUE,
            expires_at TEXT NOT NULL,
            used_at TEXT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_verif_user ON email_verifications (user_id, id DESC)');
};
