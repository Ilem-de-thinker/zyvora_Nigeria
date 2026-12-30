<?php
declare(strict_types=1);

/**
 * Purpose: Create the product_images table holding resized image paths per product.
 * Inputs: PDO SQLite connection passed by run_migrations().
 * Outputs: Creates product_images table and business_id/product_id indexes if absent.
 * Security notes: Stores server-generated random filenames only; includes business_id for direct ownership checks.
 * Uses: app/lib/database/run_migrations.php, businesses and products tables.
 */

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_images (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            image_path TEXT NOT NULL,
            alt_text TEXT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL,
            FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        )"
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_product_images_business_id ON product_images (business_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_product_images_product_id ON product_images (product_id)');
};
