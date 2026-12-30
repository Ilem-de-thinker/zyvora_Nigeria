<?php
declare(strict_types=1);

/**
 * Purpose: Migration 028 — mega storefront, 2-level categories, rich variants with images, reviews, Q&A,
 *          flash sales, discount codes, service packages/add-ons, team, partners, gift orders, and FTS5 search.
 * Inputs: $pdo (PDO) SQLite connection.
 * Outputs: Applies idempotent schema additions, new tables, indexes, and FTS5 virtual table.
 * Security notes: Safe idempotent PRAGMA table_info guards prevent duplicate-column errors on repeat runs.
 * Uses: Called automatically by run_migrations().
 */

return static function (PDO $pdo): void {
    /**
     * Add a column only when absent so re-running remains safe.
     */
    $addCol = static function (string $table, string $col, string $def) use ($pdo): void {
        $cols = $pdo->query('PRAGMA table_info("' . $table . '")')?->fetchAll() ?: [];
        foreach ($cols as $row) {
            if (($row['name'] ?? '') === $col) {
                return;
            }
        }
        $pdo->exec('ALTER TABLE "' . $table . '" ADD COLUMN "' . $col . '" ' . $def);
    };

    // Categories: 2-level hierarchy + media + description.
    $addCol('categories', 'parent_id', 'INTEGER NULL');
    $addCol('categories', 'description', 'TEXT NULL');
    $addCol('categories', 'image_path', 'TEXT NULL');
    $addCol('categories', 'banner_path', 'TEXT NULL');
    $addCol('categories', 'is_featured', 'INTEGER NOT NULL DEFAULT 0');

    // Businesses: extra store & service company metadata.
    $addCol('businesses', 'hours_text', 'TEXT NULL');
    $addCol('businesses', 'map_url', 'TEXT NULL');
    $addCol('businesses', 'phone_display', 'TEXT NULL');
    $addCol('businesses', 'stats_json', 'TEXT NULL');
    $addCol('businesses', 'faqs_json', 'TEXT NULL');
    $addCol('businesses', 'why_choose_json', 'TEXT NULL');
    $addCol('businesses', 'values_json', 'TEXT NULL');
    $addCol('businesses', 'timeline_json', 'TEXT NULL');
    $addCol('businesses', 'languages_json', 'TEXT NULL');
    $addCol('businesses', 'help_me_buy_tone', "TEXT NULL DEFAULT 'warm'");
    $addCol('businesses', 'help_me_buy_greeting', 'TEXT NULL');
    $addCol('businesses', 'gift_wrap_fee_kobo', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('businesses', 'free_delivery_threshold_kobo', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('businesses', 'promo_tiles_json', 'TEXT NULL');
    $addCol('businesses', 'returns_policy_text', 'TEXT NULL');

    // Products: full Jumia-grade + luxury editorial fields.
    $addCol('products', 'brand', 'TEXT NULL');
    $addCol('products', 'short_description', 'TEXT NULL');
    $addCol('products', 'highlights_json', 'TEXT NULL');
    $addCol('products', 'specs_json', 'TEXT NULL');
    $addCol('products', 'materials_care', 'TEXT NULL');
    $addCol('products', 'size_guide', 'TEXT NULL');
    $addCol('products', 'tags', 'TEXT NULL');
    $addCol('products', 'video_url', 'TEXT NULL');
    $addCol('products', 'weight_grams', 'INTEGER NULL');
    $addCol('products', 'delivery_note', 'TEXT NULL');
    $addCol('products', 'free_delivery', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'gift_wrap_allowed', 'INTEGER NOT NULL DEFAULT 1');
    $addCol('products', 'cost_kobo', 'INTEGER NULL');
    $addCol('products', 'sku', 'TEXT NULL');
    $addCol('products', 'low_stock_alert', 'INTEGER NOT NULL DEFAULT 3');
    $addCol('products', 'status', "TEXT NOT NULL DEFAULT 'published'");
    $addCol('products', 'is_new', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'is_best_seller', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'sale_starts_at', 'TEXT NULL');
    $addCol('products', 'sale_ends_at', 'TEXT NULL');
    $addCol('products', 'sale_claimed_qty', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'sale_stock_cap', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'rating_avg', 'REAL NOT NULL DEFAULT 0');
    $addCol('products', 'rating_count', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('products', 'seo_title', 'TEXT NULL');
    $addCol('products', 'sold_count', 'INTEGER NOT NULL DEFAULT 0');

    // Product images: responsive WebP sizes, blur placeholder, focal point, variant grouping.
    $addCol('product_images', 'src_480', 'TEXT NULL');
    $addCol('product_images', 'src_960', 'TEXT NULL');
    $addCol('product_images', 'src_1600', 'TEXT NULL');
    $addCol('product_images', 'blur_data', 'TEXT NULL');
    $addCol('product_images', 'focal_x', 'INTEGER NOT NULL DEFAULT 50');
    $addCol('product_images', 'focal_y', 'INTEGER NOT NULL DEFAULT 50');
    $addCol('product_images', 'variant_value', 'TEXT NULL');

    // Product variants: SKU, compare-at, image override, default flag, options JSON.
    $addCol('product_variants', 'sku', 'TEXT NULL');
    $addCol('product_variants', 'compare_at_kobo', 'INTEGER NULL');
    $addCol('product_variants', 'image_path', 'TEXT NULL');
    $addCol('product_variants', 'src_480', 'TEXT NULL');
    $addCol('product_variants', 'src_960', 'TEXT NULL');
    $addCol('product_variants', 'blur_data', 'TEXT NULL');
    $addCol('product_variants', 'is_default', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('product_variants', 'option_values_json', 'TEXT NULL');
    $addCol('product_variants', 'swatch_hex', 'TEXT NULL');

    // Orders: gift wrap/note/other recipient + discount code support.
    $addCol('orders', 'discount_code', 'TEXT NULL');
    $addCol('orders', 'discount_kobo', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('orders', 'is_gift', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('orders', 'gift_wrap_fee_kobo', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('orders', 'gift_note', 'TEXT NULL');
    $addCol('orders', 'gift_recipient_name', 'TEXT NULL');
    $addCol('orders', 'gift_recipient_phone', 'TEXT NULL');
    $addCol('orders', 'gift_recipient_address', 'TEXT NULL');

    // Services: rich editorial fields, add-ons, process, FAQs, booking rules, SEO.
    $addCol('services', 'category', 'TEXT NULL');
    $addCol('services', 'short_description', 'TEXT NULL');
    $addCol('services', 'gallery_json', 'TEXT NULL');
    $addCol('services', 'addons_json', 'TEXT NULL');
    $addCol('services', 'included_json', 'TEXT NULL');
    $addCol('services', 'process_json', 'TEXT NULL');
    $addCol('services', 'faqs_json', 'TEXT NULL');
    $addCol('services', 'booking_deposit_kobo', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('services', 'booking_note', 'TEXT NULL');
    $addCol('services', 'seo_title', 'TEXT NULL');
    $addCol('services', 'seo_description', 'TEXT NULL');

    // Service variants (packages): image, included list, recommended flag.
    $addCol('service_variants', 'image_path', 'TEXT NULL');
    $addCol('service_variants', 'description', 'TEXT NULL');
    $addCol('service_variants', 'included_json', 'TEXT NULL');
    $addCol('service_variants', 'is_recommended', 'INTEGER NOT NULL DEFAULT 0');

    // Portfolio items: case-study slug & detail fields.
    $addCol('portfolio_items', 'slug', 'TEXT NULL');
    $addCol('portfolio_items', 'challenge', 'TEXT NULL');
    $addCol('portfolio_items', 'outcome', 'TEXT NULL');
    $addCol('portfolio_items', 'gallery_json', 'TEXT NULL');

    // New supporting tables.
    $pdo->exec('CREATE TABLE IF NOT EXISTS product_option_groups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        display_type TEXT NOT NULL DEFAULT "button",
        sort_order INTEGER NOT NULL DEFAULT 0
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS product_option_values (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        group_id INTEGER NOT NULL,
        value TEXT NOT NULL,
        swatch_hex TEXT NULL,
        swatch_image TEXT NULL,
        images_json TEXT NULL,
        sort_order INTEGER NOT NULL DEFAULT 0
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS product_reviews (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        product_id INTEGER NULL,
        service_id INTEGER NULL,
        author_name TEXT NOT NULL,
        rating INTEGER NOT NULL,
        title TEXT NULL,
        body TEXT NOT NULL,
        photo_path TEXT NULL,
        is_verified_buyer INTEGER NOT NULL DEFAULT 0,
        is_sample INTEGER NOT NULL DEFAULT 0,
        is_approved INTEGER NOT NULL DEFAULT 0,
        merchant_reply TEXT NULL,
        helpful_count INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS product_questions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        author_name TEXT NOT NULL,
        question TEXT NOT NULL,
        answer TEXT NULL,
        is_approved INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS stock_alerts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        variant_id INTEGER NULL,
        contact_value TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS discount_codes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        code TEXT NOT NULL,
        discount_type TEXT NOT NULL DEFAULT "percent",
        discount_value INTEGER NOT NULL DEFAULT 10,
        min_order_kobo INTEGER NOT NULL DEFAULT 0,
        max_uses INTEGER NULL,
        uses_count INTEGER NOT NULL DEFAULT 0,
        allow_ai INTEGER NOT NULL DEFAULT 0,
        is_active INTEGER NOT NULL DEFAULT 1,
        ends_at TEXT NULL,
        created_at TEXT NOT NULL,
        UNIQUE(business_id, code)
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS flash_sales (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        subtitle TEXT NULL,
        starts_at TEXT NULL,
        ends_at TEXT NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS team_members (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        role TEXT NOT NULL,
        bio TEXT NULL,
        image_path TEXT NULL,
        sort_order INTEGER NOT NULL DEFAULT 0
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS partner_logos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        business_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        url TEXT NULL,
        sort_order INTEGER NOT NULL DEFAULT 0
    )');

    // Indexes for fast filtering, sorting, and multi-tenant scoping.
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_biz_cat_price ON products(business_id, category_id, price_kobo)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_biz_avail_feat ON products(business_id, is_available, is_featured)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_biz_slug ON products(business_id, slug)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_categories_biz_parent ON categories(business_id, parent_id, sort_order)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_biz_prod ON product_reviews(business_id, product_id, is_approved)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_questions_biz_prod ON product_questions(business_id, product_id, is_approved)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_opt_groups_prod ON product_option_groups(business_id, product_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_opt_vals_group ON product_option_values(business_id, group_id)');

    // FTS5 virtual table for instant search suggestions (optional fallback handled in query helper).
    try {
        $pdo->exec('CREATE VIRTUAL TABLE IF NOT EXISTS products_fts USING fts5(
            product_id UNINDEXED,
            business_id UNINDEXED,
            name,
            brand,
            tags,
            description
        )');
    } catch (Throwable) {
        // Older SQLite builds without FTS5 fall back to LIKE automatically.
    }
};
