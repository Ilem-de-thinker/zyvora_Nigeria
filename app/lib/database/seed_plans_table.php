<?php
declare(strict_types=1);

/**
 * Purpose: Seed the plans table from app/config/plans.php when empty on first run.
 * Inputs: $pdo (PDO), $basePath (string).
 * Outputs: None; inserts default Starter, Pro, and Growth plan rows if plans table has 0 rows.
 * Security notes: Uses prepared statements and integer kobo amounts from static config only.
 * Uses: plans table, app/config/plans.php.
 */

/**
 * Ensure default subscription plans exist in SQLite so admin editing and Paystack checkout use DB rows.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $basePath Absolute path to the project root directory.
 * @return void
 */
function seed_plans_table(PDO $pdo, string $basePath): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $plans = require rtrim($basePath, '/') . '/app/config/plans.php';
    $now = gmdate('c');

    $stmt = $pdo->prepare(
        db_insert_ignore_keyword($pdo) . ' INTO plans (code, name, monthly_kobo, yearly_kobo, max_items, max_images, allow_custom_color, allow_ai_tools, is_active, created_at, updated_at)
         VALUES (:code, :name, :monthly, :yearly, :max_items, :max_images, :color, :ai, :active, :created_at, :updated_at)'
    );

    foreach ($plans as $plan) {
        $stmt->execute([
            ':code' => (string) $plan['code'],
            ':name' => (string) $plan['name'],
            ':monthly' => (int) ($plan['monthly_kobo'] ?? 0),
            ':yearly' => (int) ($plan['yearly_kobo'] ?? 0),
            ':max_items' => (int) ($plan['max_items'] ?? 10),
            ':max_images' => (int) ($plan['max_images'] ?? 6),
            ':color' => !empty($plan['allow_custom_color']) ? 1 : 0,
            ':ai' => !empty($plan['allow_ai_tools']) ? 1 : 0,
            ':active' => (int) ($plan['is_active'] ?? 1),
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }
}
