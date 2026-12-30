<?php
declare(strict_types=1);

/**
 * Purpose: Keep the SQLite FTS5 products_fts search index synchronized for one product or an entire store.
 * Inputs: $pdo (PDO), $businessId (int), optional $productId (int).
 * Outputs: Void. Safe no-op when FTS5 is unavailable.
 * Security notes: Prepared statements only, scoped strictly by business_id.
 * Uses: products, products_fts tables.
 */

/**
 * Refresh the FTS5 index row for a single product (or remove it when deleted/hidden).
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning store ID.
 * @param int $productId Product ID.
 * @return void
 */
function sync_product_fts(PDO $pdo, int $businessId, int $productId): void
{
    if (db_is_mysql($pdo)) {
        return;
    }
    try {
        $pdo->prepare('DELETE FROM products_fts WHERE business_id = :bid AND product_id = :pid')
            ->execute([':bid' => $businessId, ':pid' => $productId]);

        $stmt = $pdo->prepare(
            'SELECT id, business_id, name, COALESCE(brand, "") AS brand, COALESCE(tags, "") AS tags, COALESCE(description, "") AS description
             FROM products
             WHERE id = :pid AND business_id = :bid AND COALESCE(status, "published") != "draft"
             LIMIT 1'
        );
        $stmt->execute([':pid' => $productId, ':bid' => $businessId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return;
        }
        $pdo->prepare('INSERT INTO products_fts (product_id, business_id, name, brand, tags, description) VALUES (:pid, :bid, :name, :brand, :tags, :desc)')
            ->execute([
                ':pid' => (int) $row['id'],
                ':bid' => (int) $row['business_id'],
                ':name' => (string) $row['name'],
                ':brand' => (string) $row['brand'],
                ':tags' => (string) $row['tags'],
                ':desc' => (string) $row['description'],
            ]);
    } catch (Throwable) {
        // Gracefully ignore when FTS5 virtual table is absent.
    }
}

/**
 * Rebuild all FTS5 rows for a single store.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store ID.
 * @return void
 */
function rebuild_store_fts(PDO $pdo, int $businessId): void
{
    if (db_is_mysql($pdo)) {
        return;
    }
    try {
        $pdo->prepare('DELETE FROM products_fts WHERE business_id = :bid')->execute([':bid' => $businessId]);
        $stmt = $pdo->prepare(
            'SELECT id, name, COALESCE(brand, "") AS brand, COALESCE(tags, "") AS tags, COALESCE(description, "") AS description
             FROM products WHERE business_id = :bid AND COALESCE(status, "published") != "draft"'
        );
        $stmt->execute([':bid' => $businessId]);
        $ins = $pdo->prepare('INSERT INTO products_fts (product_id, business_id, name, brand, tags, description) VALUES (:pid, :bid, :name, :brand, :tags, :desc)');
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $ins->execute([
                ':pid' => (int) $row['id'],
                ':bid' => $businessId,
                ':name' => (string) $row['name'],
                ':brand' => (string) $row['brand'],
                ':tags' => (string) $row['tags'],
                ':desc' => (string) $row['description'],
            ]);
        }
    } catch (Throwable) {
        // Gracefully skip if FTS5 disabled.
    }
}
