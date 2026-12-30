<?php
declare(strict_types=1);

/**
 * Purpose: Add store online payments, payout subaccount fields, product stock_qty, platform_settings, orders, and order_items tables.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Safely alters businesses and products and creates platform_settings, orders, and order_items tables.
 * Security notes: Stores only masked payout_account_last4 and Paystack subaccount code (never full account numbers or card data); money is integer kobo.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Helper to add a column only when absent so migrations stay idempotent.
    $addColumn = static function (PDO $pdo, string $table, string $column, string $definition): void {
        $cols = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() ?: [];
        foreach ($cols as $col) {
            if ((string) ($col['name'] ?? '') === $column) {
                return;
            }
        }
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    };

    $addColumn($pdo, 'businesses', 'online_payments_enabled', 'INTEGER NOT NULL DEFAULT 0');
    $addColumn($pdo, 'businesses', 'admin_payments_disabled', 'INTEGER NOT NULL DEFAULT 0');
    $addColumn($pdo, 'businesses', 'paystack_subaccount_code', 'TEXT NULL');
    $addColumn($pdo, 'businesses', 'payout_bank_code', 'TEXT NULL');
    $addColumn($pdo, 'businesses', 'payout_bank_name', 'TEXT NULL');
    $addColumn($pdo, 'businesses', 'payout_account_last4', 'TEXT NULL');
    $addColumn($pdo, 'businesses', 'payout_account_name', 'TEXT NULL');

    // Nullable stock quantity: NULL means unlimited while is_available = 1.
    $addColumn($pdo, 'products', 'stock_qty', 'INTEGER NULL');

    // Central platform configuration table (fee basis points and optional flat kobo fee).
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS platform_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_by INTEGER NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
        )"
    );

    $now = gmdate('c');
    $seed = $pdo->prepare(
        'INSERT OR IGNORE INTO platform_settings (setting_key, setting_value, updated_by, updated_at)
         VALUES (:key, :val, NULL, :now)'
    );
    $seed->execute([':key' => 'platform_fee_bps', ':val' => '250', ':now' => $now]);
    $seed->execute([':key' => 'platform_fee_flat_kobo', ':val' => '0', ':now' => $now]);

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            order_number TEXT NOT NULL UNIQUE,
            status_token TEXT NOT NULL UNIQUE,
            paystack_reference TEXT NOT NULL UNIQUE,
            buyer_name TEXT NOT NULL,
            buyer_phone TEXT NOT NULL,
            buyer_email TEXT NOT NULL,
            delivery_address TEXT NOT NULL,
            delivery_city TEXT NOT NULL,
            delivery_state TEXT NOT NULL,
            delivery_note TEXT NULL,
            subtotal_kobo INTEGER NOT NULL CHECK (subtotal_kobo >= 0),
            platform_fee_kobo INTEGER NOT NULL CHECK (platform_fee_kobo >= 0),
            merchant_share_kobo INTEGER NOT NULL CHECK (merchant_share_kobo >= 0),
            total_kobo INTEGER NOT NULL CHECK (total_kobo >= 0),
            fee_bps_applied INTEGER NOT NULL DEFAULT 0 CHECK (fee_bps_applied >= 0),
            subaccount_code TEXT NULL,
            status TEXT NOT NULL DEFAULT 'pending'
                CHECK (status IN ('pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded')),
            paid_at TEXT NULL,
            stock_reduced INTEGER NOT NULL DEFAULT 0,
            dispute_note TEXT NULL,
            refund_note TEXT NULL,
            admin_note TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_business_id ON orders (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_status ON orders (status)');
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_orders_status_token ON orders (status_token)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            business_id INTEGER NOT NULL,
            product_id INTEGER NULL,
            product_name TEXT NOT NULL,
            variant_text TEXT NULL,
            unit_price_kobo INTEGER NOT NULL CHECK (unit_price_kobo >= 0),
            quantity INTEGER NOT NULL CHECK (quantity > 0),
            line_total_kobo INTEGER NOT NULL CHECK (line_total_kobo >= 0),
            FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_items_order_id ON order_items (order_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_items_business_id ON order_items (business_id)');
};
