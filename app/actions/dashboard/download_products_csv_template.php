<?php
declare(strict_types=1);

/**
 * Purpose: Download a sample products CSV template at GET /dashboard/products/import-template.
 * Inputs: Authenticated merchant request.
 * Outputs: text/csv attachment with required headers and two example rows.
 * Security notes: Guarded by require_merchant(); outputs static safe strings only.
 * Uses: require_merchant.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    require_merchant($pdo);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="products-import-template.csv"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'wb');
    if ($out === false) {
        return;
    }
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['name', 'price_naira', 'compare_at_naira', 'category', 'stock_qty', 'variants', 'description', 'is_available', 'is_featured'], ',', '"', '\\');
    fputcsv($out, ['Linen Shirt', '18500', '22000', 'Clothing', '12', 'S, M, L', 'Breathable everyday linen shirt.', '1', '1'], ',', '"', '\\');
    fputcsv($out, ['Shea Body Butter', '6500', '', 'Skincare', '', '200g, 400g', 'Whipped raw shea butter for dry skin.', '1', '0'], ',', '"', '\\');
    fclose($out);
};
