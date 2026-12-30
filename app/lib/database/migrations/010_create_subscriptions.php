<?php
declare(strict_types=1);

/**
 * Purpose: Create the subscriptions table tracking Paystack merchant subscriptions.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates subscriptions table and business_id index if absent.
 * Security notes: Stores amount_kobo as integer and unique Paystack references for idempotent webhooks.
 * Uses: app/lib/database/run_migrations.php, businesses and plans tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS subscriptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            plan_id INTEGER NOT NULL,
            billing_cycle TEXT NOT NULL CHECK (billing_cycle IN ('monthly', 'yearly')),
            amount_kobo INTEGER NOT NULL CHECK (amount_kobo >= 0),
            status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'active', 'past_due', 'cancelled', 'expired')),
            paystack_reference TEXT NULL UNIQUE,
            paystack_subscription_code TEXT NULL,
            starts_at TEXT NULL,
            ends_at TEXT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_subscriptions_business_id ON subscriptions (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_subscriptions_status ON subscriptions (status)');
};
