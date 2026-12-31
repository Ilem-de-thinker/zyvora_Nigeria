<?php
declare(strict_types=1);

/**
 * Purpose: Standalone, deletable seed script creating /demo-store with 3 categories and 8 products.
 * Inputs: Run from CLI: php app/lib/database/seed_demo_store.php
 * Outputs: Inserts demo merchant, categories, 8 products, and local GD-generated editorial images in public/uploads/demo/.
 * Security notes: Safe to delete this file and public/uploads/demo/ before going live in production.
 * Uses: app/lib/database/connect_database.php, app/lib/database/run_migrations.php.
 */

$basePath = dirname(__DIR__, 3);
require_once $basePath . '/app/config/app_settings.php';
require_once $basePath . '/app/lib/database/connect_database.php';
require_once $basePath . '/app/lib/database/run_migrations.php';

$settings = load_app_settings($basePath);
$pdo = connect_database((string) $settings['paths']['database']);
run_migrations($pdo, (string) $settings['paths']['migrations']);

// Look up existing demo-store so variants and carousel settings can also be refreshed idempotently.
$check = $pdo->prepare('SELECT * FROM businesses WHERE slug = :slug LIMIT 1');
$check->execute([':slug' => 'demo-store']);
$existingBiz = $check->fetch();

$imgDir = $basePath . '/public/uploads/demo';
if (!is_dir($imgDir) && !mkdir($imgDir, 0755, true) && !is_dir($imgDir)) {
    throw new RuntimeException('Could not create public/uploads/demo directory.');
}

/**
 * Generate a clean, tasteful editorial JPEG gradient/shape card locally with GD when no artwork exists yet.
 *
 * @param string $path Destination file path.
 * @param int $width Width in pixels.
 * @param int $height Height in pixels.
 * @param array{0:int,1:int,2:int} $c1 Top RGB colour.
 * @param array{0:int,1:int,2:int} $c2 Bottom RGB colour.
 * @param array{0:int,1:int,2:int} $accent Subtle geometric accent RGB colour.
 * @return void
 */
function make_demo_art(string $path, int $width, int $height, array $c1, array $c2, array $accent): void
{
    // Respect curated editorial photography already saved on disk.
    if (file_exists($path)) {
        return;
    }
    $img = imagecreatetruecolor($width, $height);
    for ($y = 0; $y < $height; $y++) {
        $ratio = $y / max(1, $height - 1);
        $r = (int) round($c1[0] + ($c2[0] - $c1[0]) * $ratio);
        $g = (int) round($c1[1] + ($c2[1] - $c1[1]) * $ratio);
        $b = (int) round($c1[2] + ($c2[2] - $c1[2]) * $ratio);
        $col = imagecolorallocate($img, $r, $g, $b);
        imageline($img, 0, $y, $width, $y, $col);
    }
    $shapeCol = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 70);
    imagefilledellipse($img, (int) ($width * 0.5), (int) ($height * 0.48), (int) ($width * 0.55), (int) ($width * 0.55), $shapeCol);
    $lineCol = imagecolorallocatealpha($img, 255, 255, 255, 95);
    imagerectangle($img, (int) ($width * 0.1), (int) ($height * 0.1), (int) ($width * 0.9), (int) ($height * 0.9), $lineCol);
    imagejpeg($img, $path, 86);
    imagedestroy($img);
}

$now = gmdate('c');
make_demo_art($imgDir . '/cover.jpg', 1200, 900, [224, 217, 204], [186, 175, 158], [27, 61, 51]);
make_demo_art($imgDir . '/logo.jpg', 320, 320, [27, 61, 51], [18, 42, 35], [231, 238, 233]);

if (is_array($existingBiz)) {
    $businessId = (int) $existingBiz['id'];
} else {
    $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $userStmt->execute([':email' => 'demo@zyvora.com.ng']);
    $userId = $userStmt->fetchColumn();
    if ($userId === false) {
        $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, status, email_verified_at, created_at, updated_at)
             VALUES (:name, :email, :hash, :role, :status, :email_verified_at, :created_at, :updated_at)'
        )->execute([
            ':name' => 'Zuri Demo Merchant',
            ':email' => 'demo@zyvora.com.ng',
            ':hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
            ':role' => 'merchant',
            ':status' => 'active',
            ':email_verified_at' => $now,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        $userId = (int) $pdo->lastInsertId();
    } else {
        $userId = (int) $userId;
    }

    $pdo->prepare(
        "INSERT INTO businesses (
            user_id, type, slug, name, category, whatsapp_number, brand_color, font_choice, bg_tone,
            logo_path, cover_path, about_text, announcement_text, tagline, delivery_note, payment_note,
            contact_email, address_text, instagram_url, tiktok_url, status, created_at, updated_at
        ) VALUES (
            :user_id, 'store', 'demo-store', 'Zuri Linen House', 'Fashion & Apparel', '2348030001122',
            '#1b3d33', 'editorial', 'warm', '/uploads/demo/logo.jpg', '/uploads/demo/cover.jpg',
            :about, 'Free Lagos Island delivery on orders above ₦75,000.',
            'Relaxed linen silhouettes and woven accessories crafted for warm weather.',
            'Same-day dispatch across Lagos. 2–4 working days nationwide.',
            'Pay via bank transfer after we confirm stock on WhatsApp.',
            'hello@zurilinen.ng', '14 Adeola Odeku Street, Victoria Island, Lagos',
            'https://instagram.com/zurilinenhouse', 'https://tiktok.com/@zurilinenhouse', 'active', :created_at, :updated_at
        )"
    )->execute([
        ':user_id' => $userId,
        ':about' => "Zuri Linen House creates breathable everyday clothing cut from natural linen and hand-dyed Nigerian cotton.\n\nEach piece is produced in small batches in Lagos and shipped directly to your door.",
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $businessId = (int) $pdo->lastInsertId();

    $catStmt = $pdo->prepare('INSERT INTO categories (business_id, name, slug, sort_order, created_at, updated_at) VALUES (:bid, :name, :slug, :sort, :created_at, :updated_at)');
    $catIds = [];
    foreach ([['Shirts', 'shirts', 1], ['Trousers', 'trousers', 2], ['Accessories', 'accessories', 3]] as [$cName, $cSlug, $sort]) {
        $catStmt->execute([':bid' => $businessId, ':name' => $cName, ':slug' => $cSlug, ':sort' => $sort, ':created_at' => $now, ':updated_at' => $now]);
        $catIds[$cSlug] = (int) $pdo->lastInsertId();
    }

    $products = [
        ['adire-resort-shirt', 'Adire Resort Shirt', 'shirts', 2850000, 3200000, 1, 1, 'S, M, L, XL', 'Relaxed camp-collar shirt finished with subtle hand-dyed adire detailing.', [216, 206, 190], [176, 160, 138]],
        ['palm-linen-trousers', 'Palm Linen Trousers', 'trousers', 3400000, null, 1, 1, '30, 32, 34, 36', 'Straight-leg linen trousers with a soft drawstring waist and deep pockets.', [202, 214, 205], [148, 170, 155]],
        ['ekeko-overshirt', 'Ekeko Utility Overshirt', 'shirts', 4200000, null, 1, 1, 'M, L, XL', 'Mid-weight cotton-linen overshirt tailored for breezy Lagos evenings.', [194, 186, 174], [128, 118, 102]],
        ['natural-raffia-tote', 'Natural Raffia Tote', 'accessories', 1950000, 2400000, 1, 1, 'One size', 'Hand-woven raffia market tote reinforced with stitched leather handles.', [226, 210, 186], [168, 136, 98]],
        ['ivory-mandarin-shirt', 'Ivory Mandarin Shirt', 'shirts', 2650000, null, 1, 0, 'S, M, L', 'Crisp collarless linen shirt designed for smart-casual dressing.', [235, 232, 224], [198, 192, 178]],
        ['sand-pleated-shorts', 'Sand Pleated Shorts', 'trousers', 2100000, null, 1, 0, 'S, M, L, XL', 'Tailored resort shorts with front pleats in breathable washed linen.', [222, 208, 188], [170, 150, 124]],
        ['indigo-silk-scarf', 'Indigo Cotton Scarf', 'accessories', 1250000, null, 0, 0, 'One size', 'Lightweight wrap dyed in deep indigo. Currently awaiting restock.', [182, 192, 206], [70, 88, 112]],
        ['olive-wide-trousers', 'Olive Wide Trousers', 'trousers', 3650000, null, 1, 0, '30, 32, 34', 'Wide-cut trousers in muted heritage olive with corozo buttons.', [196, 204, 188], [116, 128, 104]],
    ];

    $prodStmt = $pdo->prepare(
        'INSERT INTO products (business_id, category_id, name, slug, description, price_kobo, compare_at_kobo, is_available, is_featured, variants_text, seo_description, sort_order, created_at, updated_at)
         VALUES (:bid, :cid, :name, :slug, :desc, :price, :compare, :avail, :feat, :variants, :seo, :sort, :created_at, :updated_at)'
    );
    $imgStmt = $pdo->prepare('INSERT INTO product_images (business_id, product_id, image_path, alt_text, sort_order, created_at) VALUES (:bid, :pid, :path, :alt, :sort, :now)');

    foreach ($products as $i => [$pSlug, $pName, $catSlug, $price, $compare, $avail, $feat, $variants, $desc, $c1, $c2]) {
        $prodStmt->execute([
            ':bid' => $businessId, ':cid' => $catIds[$catSlug], ':name' => $pName, ':slug' => $pSlug,
            ':desc' => $desc, ':price' => $price, ':compare' => $compare, ':avail' => $avail, ':feat' => $feat,
            ':variants' => $variants, ':seo' => $desc, ':sort' => $i + 1, ':created_at' => $now, ':updated_at' => $now,
        ]);
        $productId = (int) $pdo->lastInsertId();
        $file = $pSlug . '.jpg';
        make_demo_art($imgDir . '/' . $file, 800, 1000, $c1, $c2, [255, 255, 255]);
        $imgStmt->execute([':bid' => $businessId, ':pid' => $productId, ':path' => '/uploads/demo/' . $file, ':alt' => $pName, ':sort' => 1, ':now' => $now]);

        // Give the lead product a second angle so thumbnail gallery switching is visible out of the box.
        if ($i === 0) {
            $file2 = $pSlug . '-detail.jpg';
            make_demo_art($imgDir . '/' . $file2, 800, 1000, $c2, $c1, [27, 61, 51]);
            $imgStmt->execute([':bid' => $businessId, ':pid' => $productId, ':path' => '/uploads/demo/' . $file2, ':alt' => $pName . ' detail', ':sort' => 2, ':now' => $now]);
        }
    }
}

// Idempotently seed structured product_variants on flagship demo products.
$variantTemplates = [
    'adire-resort-shirt' => [
        ['Small (S)', 0, 6],
        ['Medium (M)', 0, 10],
        ['Large (L) — Tailored', 150000, 8],
        ['Extra Large (XL)', 150000, 4],
    ],
    'palm-linen-trousers' => [
        ['Waist 30', 0, 5],
        ['Waist 32', 0, 9],
        ['Waist 34', 0, 7],
        ['Waist 36 — Relaxed', 200000, 4],
    ],
    'ekeko-overshirt' => [
        ['Medium (M)', 0, 6],
        ['Large (L)', 0, 8],
        ['Extra Large (XL)', 200000, 3],
    ],
    'ivory-mandarin-shirt' => [
        ['Small (S)', 0, 5],
        ['Medium (M)', 0, 9],
        ['Large (L)', 0, 6],
    ],
    'sand-pleated-shorts' => [
        ['Small (S)', 0, 7],
        ['Medium (M)', 0, 11],
        ['Large (L)', 0, 8],
        ['Extra Large (XL)', 100000, 4],
    ],
    'olive-wide-trousers' => [
        ['Waist 30', 0, 4],
        ['Waist 32', 0, 8],
        ['Waist 34', 0, 5],
    ],
];
$pLookup = $pdo->prepare('SELECT id FROM products WHERE business_id = :bid AND slug = :slug LIMIT 1');
$vCount = $pdo->prepare('SELECT COUNT(*) FROM product_variants WHERE business_id = :bid AND product_id = :pid');
$vIns = $pdo->prepare(
    'INSERT INTO product_variants (business_id, product_id, name, price_delta_kobo, stock_qty, is_active, sort_order, created_at, updated_at)
         VALUES (:bid, :pid, :name, :delta, :stock, 1, :sort, :created_at, :updated_at)'
);
foreach ($variantTemplates as $pSlug => $rows) {
    $pLookup->execute([':bid' => $businessId, ':slug' => $pSlug]);
    $pid = $pLookup->fetchColumn();
    if ($pid === false) {
        continue;
    }
    $vCount->execute([':bid' => $businessId, ':pid' => (int) $pid]);
    if ((int) $vCount->fetchColumn() > 0) {
        continue;
    }
    foreach ($rows as $idx => [$vName, $delta, $stock]) {
        $vIns->execute([
            ':bid' => $businessId, ':pid' => (int) $pid, ':name' => $vName,
            ':delta' => $delta, ':stock' => $stock, ':sort' => $idx + 1, ':created_at' => $now, ':updated_at' => $now,
        ]);
    }
}

echo "Seeded /demo-store (business_id={$businessId}) with variants and editorial assets.\n";
