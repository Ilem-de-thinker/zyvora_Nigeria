<?php
declare(strict_types=1);

/**
 * Purpose: Add optional storefront text, tone, social, click-count, and product variant fields.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Adds storefront columns to businesses and products tables.
 * Security notes: Schema-only migration; stores only merchant copy, URLs, integer click count, and plain text variants.
 * Uses: app/lib/database/run_migrations.php.
 */

return static function (PDO $pdo): void {
    // Merchant storefront settings: text, background tone, and anonymous WhatsApp click counter only.
    $businessColumns = [
        "ALTER TABLE businesses ADD COLUMN bg_tone TEXT NOT NULL DEFAULT 'warm'",
        'ALTER TABLE businesses ADD COLUMN announcement_text TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN tagline TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN delivery_note TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN payment_note TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN contact_email TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN address_text TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN instagram_url TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN tiktok_url TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN facebook_url TEXT NULL',
        'ALTER TABLE businesses ADD COLUMN whatsapp_clicks INTEGER NOT NULL DEFAULT 0',
    ];

    foreach ($businessColumns as $sql) {
        $pdo->exec($sql);
    }

    // Simple text-based variant options (e.g. "S, M, L, XL") and optional SEO description per product.
    $pdo->exec('ALTER TABLE products ADD COLUMN variants_text TEXT NULL');
    $pdo->exec('ALTER TABLE products ADD COLUMN seo_description TEXT NULL');
};
