<?php
declare(strict_types=1);

/**
 * Purpose: Idempotent CLI seeder creating 3 completely distinct luxury demo experiences:
 *          /demo-store (Zuri Linen House, 32 products),
 *          /demo-beauty (Kora Apothecary, 32 products),
 *          /demo-services (Ade & Partners Studio, 8 services w/ 3 packages each, 6 portfolio, 4 team).
 */

$root = dirname(__DIR__);
$pdo = new PDO('sqlite:' . $root . '/storage/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

require $root . '/app/lib/text/make_slug.php';
require $root . '/app/lib/database/sync_products_fts.php';
require $root . '/app/lib/text/pick_readable_text_color.php';
require $root . '/app/lib/text/get_page_defaults.php';
require $root . '/app/lib/text/build_theme_css.php';

$now = gmdate('c');
$flashEnd = gmdate('c', time() + 36 * 3600);

// Ensure an active demo merchant owner exists.
$ownerId = (int) ($pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")?->fetchColumn() ?: 1);

function upsert_demo_business(PDO $pdo, int $ownerId, array $data, array $pageSettings, string $now): int {
    $stmt = $pdo->prepare('SELECT id FROM businesses WHERE slug = :s LIMIT 1');
    $stmt->execute([':s' => $data['slug']]);
    $existing = $stmt->fetchColumn();
    $json = json_encode($pageSettings, JSON_UNESCAPED_SLASHES);
    $validCols = array_column($pdo->query('PRAGMA table_info(businesses)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    $filtered = array_intersect_key($data, array_flip($validCols));
    $filtered['updated_at'] = $now;
    $filtered['status'] = 'active';
    if ($existing) {
        $bid = (int) $existing;
        $sets = [];
        $params = [':id' => $bid];
        foreach ($filtered as $k => $v) {
            if ($k === 'slug') continue;
            $sets[] = "`$k` = :$k";
            $params[":$k"] = $v;
        }
        $pdo->prepare('UPDATE businesses SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);
    } else {
        $filtered['user_id'] = $ownerId;
        $filtered['created_at'] = $now;
        $cols = array_keys($filtered);
        $phs = array_map(static fn($c) => ":$c", $cols);
        $params = [];
        foreach ($filtered as $k => $v) { $params[":$k"] = $v; }
        $pdo->prepare('INSERT INTO businesses (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $phs) . ')')->execute($params);
        $bid = (int) $pdo->lastInsertId();
    }
    $psCheck = $pdo->prepare('SELECT business_id FROM page_settings WHERE business_id = :bid LIMIT 1');
    $psCheck->execute([':bid' => $bid]);
    if ($psCheck->fetchColumn()) {
        $pdo->prepare('UPDATE page_settings SET draft_json = :j, published_json = :j2, revision = revision + 1, updated_at = :updated_at, published_at = :published_at WHERE business_id = :bid')
            ->execute([':j' => $json, ':j2' => $json, ':updated_at' => $now, ':published_at' => $now, ':bid' => $bid]);
    } else {
        $pdo->prepare('INSERT INTO page_settings (business_id, draft_json, published_json, revision, updated_at, published_at) VALUES (:bid, :j, :j2, 1, :updated_at, :published_at)')
            ->execute([':bid' => $bid, ':j' => $json, ':j2' => $json, ':updated_at' => $now, ':published_at' => $now]);
    }
    return $bid;
}

function make_demo_webp(string $srcRel, string $outRel, string $root, array $rgbTint): string {
    $outAbs = $root . '/public' . $outRel;
    if (is_file($outAbs)) { return $outRel; }
    $dir = dirname($outAbs);
    if (!is_dir($dir)) { mkdir($dir, 0775, true); }
    $srcAbs = $root . '/public' . $srcRel;
    $src = is_file($srcAbs) ? @imagecreatefromjpeg($srcAbs) : false;
    $size = 640;
    $dst = imagecreatetruecolor($size, $size);
    if ($src) {
        $sw = imagesx($src); $sh = imagesy($src);
        $crop = min($sw, $sh);
        $sx = (int) (($sw - $crop) / 2);
        $sy = (int) (($sh - $crop) / 2);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $size, $size, $crop, $crop);
        imagedestroy($src);
        $overlay = imagecolorallocatealpha($dst, $rgbTint[0], $rgbTint[1], $rgbTint[2], 108);
        imagefilledrectangle($dst, 0, 0, $size, $size, $overlay);
    } else {
        $bg = imagecolorallocate($dst, $rgbTint[0], $rgbTint[1], $rgbTint[2]);
        imagefilledrectangle($dst, 0, 0, $size, $size, $bg);
    }
    imagewebp($dst, $outAbs, 82);
    imagedestroy($dst);
    return $outRel;
}

// ============================================================
// 1. /demo-store — Zuri Linen House (32 products)
// ============================================================
$zuriStyle = [
    'theme_variant' => 'editorial', 'brand_color' => '#2b3a34', 'brand_ink' => '#ffffff',
    'bg_tone' => 'warm', 'bg_motif' => 'shapes', 'bg_intensity' => 'medium',
    'animation_level' => 'subtle', 'font_choice' => 'editorial', 'corner_style' => 'soft',
    'button_style' => 'solid', 'spacing_density' => 'comfortable',
];
$zuriPromo = [
    ['title' => 'Resort Linen', 'subtitle' => 'Breathable weave for Lagos heat', 'image' => '/uploads/demo/editorial-1.jpg', 'link' => '/demo-store/products?category=shirts-tops'],
    ['title' => 'Gift Boxes', 'subtitle' => 'Wrapped with a handwritten card', 'image' => '/uploads/demo/natural-raffia-tote.jpg', 'link' => '/demo-store/products?collection=gifts'],
    ['title' => 'Weekend Offers', 'subtitle' => 'Up to 25% off selected sizes', 'image' => '/uploads/demo/olive-wide-trousers.jpg', 'link' => '/demo-store/products?collection=deals'],
];
$zuriBase = [
    'slug' => 'demo-store', 'type' => 'store', 'name' => 'Zuri Linen House',
    'tagline' => 'Small-batch linen clothing, raffia totes, and home textiles cut in Lagos.',
    'hero_headline' => 'Quiet pieces woven for warm weather.',
    'about_text' => 'Founded in Victoria Island in 2021, Zuri Linen House works with breathable European flax and Nigerian artisanal dyeing houses. Every piece is cut in small batches, finished with corozo nut buttons, and packed in reusable cotton bags so even a ₦12,000 scarf feels like a gift.',
    'cover_path' => '/uploads/demo/hero-main.jpg', 'logo_path' => '/uploads/demo/logo.jpg',
    'whatsapp_number' => '2348091112233', 'contact_email' => 'hello@zurilinen.example',
    'phone_display' => '+234 809 111 2233', 'address_text' => '14 Akin Adesola St, Victoria Island, Lagos',
    'hours_text' => 'Mon – Sat · 10:00 AM – 7:00 PM',
    'delivery_note' => 'Same-day dispatch in Lagos (order before 1pm) · 2–4 days nationwide.',
    'payment_note' => 'Pay securely online or complete your order via WhatsApp.',
    'returns_policy_text' => 'Unworn garments with tags attached may be exchanged within 14 days of delivery.',
    'gift_wrap_fee_kobo' => 250000, 'free_delivery_threshold_kobo' => 7500000,
    'promo_tiles_json' => json_encode($zuriPromo, JSON_UNESCAPED_SLASHES),
    'help_me_buy_tone' => 'luxury',
    'help_me_buy_greeting' => 'Looking for breathable linen, a wedding guest shirt, or a thoughtful gift? Share your size or budget.',
    'languages_json' => json_encode(['en', 'pcm', 'yo', 'fr']),
    'brand_color' => '#2b3a34', 'bg_tone' => 'warm', 'font_choice' => 'editorial',
];
$zuriPs = build_default_page_settings($zuriBase);
$zuriPs['style'] = $zuriStyle;
foreach ($zuriPs['sections'] as &$s) {
    if ($s['key'] === 'hero') {
        $s['variant'] = 'd';
        $s['slides'] = [
            ['headline' => 'Quiet pieces woven for warm weather.', 'text' => 'Breathable flax linen, tailored softly for Lagos days and evening dinners.', 'image' => '/uploads/demo/hero-main.jpg', 'button_label' => 'Shop collection', 'button_link' => '/demo-store/products'],
            ['headline' => 'The Adire Resort edit.', 'text' => 'Hand-dyed indigo motifs paired with relaxed camp collars.', 'image' => '/uploads/demo/slide-2.jpg', 'button_label' => 'Shop shirts', 'button_link' => '/demo-store/products?category=shirts-tops'],
            ['headline' => 'Wrap it like a gift.', 'text' => 'Add linen ribbon wrapping and a handwritten note directly at checkout.', 'image' => '/uploads/demo/editorial-1.jpg', 'button_label' => 'Explore gifts', 'button_link' => '/demo-store/products?collection=gifts'],
        ];
    }
}
unset($s);
$zuriId = upsert_demo_business($pdo, $ownerId, $zuriBase, $zuriPs, $now);

// Clean & re-seed Zuri catalog.
foreach (['product_option_values', 'product_option_groups', 'product_variants', 'product_images', 'product_reviews', 'product_questions', 'products', 'categories', 'flash_sales', 'discount_codes'] as $tbl) {
    $pdo->prepare("DELETE FROM $tbl WHERE business_id = :bid")->execute([':bid' => $zuriId]);
}
$zuriCatDefs = [
    ['Shirts & Tops', 'shirts-tops', '/uploads/demo/ivory-mandarin-shirt.jpg', 'Breathable linen shirts and relaxed tunics.', [
        ['Resort Shirts', 'resort-shirts'], ['Mandarin Shirts', 'mandarin-shirts'],
    ]],
    ['Trousers & Shorts', 'trousers-shorts', '/uploads/demo/olive-wide-trousers.jpg', 'Tailored drape trousers and pleated linen shorts.', [
        ['Wide Trousers', 'wide-trousers'], ['Tailored Shorts', 'tailored-shorts'],
    ]],
    ['Bags & Scarves', 'bags-scarves', '/uploads/demo/natural-raffia-tote.jpg', 'Handwoven raffia totes and indigo silk scarves.', [
        ['Raffia Totes', 'raffia-totes'], ['Silk Scarves', 'silk-scarves'],
    ]],
    ['Home & Gifts', 'home-gifts', '/uploads/demo/editorial-1.jpg', 'Napkin sets, throws, and ready-to-gift boxes.', [
        ['Gift Sets', 'gift-sets'], ['Table Linen', 'table-linen'],
    ]],
];
$zuriCatMap = [];
foreach ($zuriCatDefs as $i => [$cname, $cslug, $cimg, $cdesc, $subs]) {
    $pdo->prepare('INSERT INTO categories (business_id, parent_id, name, slug, description, image_path, is_featured, sort_order, created_at, updated_at) VALUES (?, NULL, ?, ?, ?, ?, 1, ?, ?, ?)')
        ->execute([$zuriId, $cname, $cslug, $cdesc, $cimg, $i, $now, $now]);
    $pidCat = (int) $pdo->lastInsertId();
    $zuriCatMap[$cslug] = $pidCat;
    foreach ($subs as $si => [$sn, $ss]) {
        $pdo->prepare('INSERT INTO categories (business_id, parent_id, name, slug, description, image_path, is_featured, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)')
            ->execute([$zuriId, $pidCat, $sn, $ss, $cdesc, $cimg, $si, $now, $now]);
        $zuriCatMap[$ss] = (int) $pdo->lastInsertId();
    }
}

$zuriSrcPool = [
    '/uploads/demo/adire-resort-shirt.jpg', '/uploads/demo/ivory-mandarin-shirt.jpg', '/uploads/demo/ekeko-overshirt.jpg',
    '/uploads/demo/olive-wide-trousers.jpg', '/uploads/demo/palm-linen-trousers.jpg', '/uploads/demo/sand-pleated-shorts.jpg',
    '/uploads/demo/natural-raffia-tote.jpg', '/uploads/demo/indigo-silk-scarf.jpg', '/uploads/demo/editorial-1.jpg',
];
$zuriNames = [
    ['Adire Resort Shirt', 'resort-shirts', 38500, 48000, 1], ['Ivory Mandarin Shirt', 'mandarin-shirts', 32000, 0, 1],
    ['Ekeko Linen Overshirt', 'resort-shirts', 44000, 52000, 1], ['Olive Wide Trousers', 'wide-trousers', 41500, 0, 1],
    ['Palm Drawstring Trousers', 'wide-trousers', 36000, 42000, 0], ['Sand Pleated Shorts', 'tailored-shorts', 26500, 0, 1],
    ['Natural Raffia Tote', 'raffia-totes', 29000, 35000, 1], ['Indigo Silk Scarf', 'silk-scarves', 18500, 0, 1],
    ['Lagoon Camp Shirt', 'resort-shirts', 35000, 43000, 0], ['Oatmeal Tunic Shirt', 'mandarin-shirts', 31000, 0, 0],
    ['Clay Relaxed Overshirt', 'resort-shirts', 45000, 0, 1], ['Ecru Pleated Trousers', 'wide-trousers', 43000, 51000, 0],
    ['Charcoal Tapered Linen', 'wide-trousers', 39500, 0, 0], ['Driftwood Walk Shorts', 'tailored-shorts', 24500, 29000, 0],
    ['Market Raffia Basket', 'raffia-totes', 32500, 0, 0], ['Sienna Square Scarf', 'silk-scarves', 16500, 21000, 0],
    ['Hostess Napkin Set (4)', 'table-linen', 22000, 0, 1], ['Woven Table Runner', 'table-linen', 28000, 34000, 0],
    ['Weekend Gift Box', 'gift-sets', 54000, 66000, 1], ['Scarf & Tote Duo', 'gift-sets', 44500, 52000, 0],
    ['Harbour Stripe Shirt', 'resort-shirts', 37000, 0, 0], ['Sage Mandarin Collar', 'mandarin-shirts', 33500, 39500, 0],
    ['Dusk Linen Chore Coat', 'resort-shirts', 56000, 0, 1], ['Terracotta Wide Leg', 'wide-trousers', 42000, 49000, 0],
    ['Coastal Cargo Shorts', 'tailored-shorts', 27500, 0, 0], ['Braided Mini Tote', 'raffia-totes', 25000, 31000, 0],
    ['Palm Print Neck Scarf', 'silk-scarves', 14500, 0, 0], ['Dinner Linen Set (6)', 'table-linen', 36000, 44000, 0],
    ['Linen Cushion Cover', 'table-linen', 15500, 0, 0], ['Bridegroom Gift Edit', 'gift-sets', 68000, 82000, 1],
    ['Traveller Linen Pouch', 'raffia-totes', 12000, 15000, 0], ['Flax Tea Towel Pair', 'table-linen', 11500, 0, 0],
];
$zuriTints = [[43,58,52],[138,118,92],[66,78,68],[160,145,126],[52,65,84]];
foreach ($zuriNames as $idx => [$pname, $cslug, $naira, $compNaira, $feat]) {
    $pslug = make_slug($pname)["slug"];
    $src = $zuriSrcPool[$idx % count($zuriSrcPool)];
    $img2 = $zuriSrcPool[($idx + 3) % count($zuriSrcPool)];
    $webp = $idx < 8 ? $src : make_demo_webp($src, "/uploads/demo/gen-{$pslug}.webp", $root, $zuriTints[$idx % count($zuriTints)]);
    $desc = "Cut from mid-weight 185gsm European flax and enzyme-washed for an airy drape from day one. Finished with French seams and natural corozo buttons for lasting wear in warm climates.";
    $highlights = json_encode(['100% breathable European flax linen', 'Pre-washed to minimise shrinkage', 'Ships in reusable cotton bag'], JSON_UNESCAPED_SLASHES);
    $specs = json_encode([['label' => 'Fabric', 'value' => '100% Flax Linen (185gsm)'], ['label' => 'Fit', 'value' => 'Relaxed tailored'], ['label' => 'Origin', 'value' => 'Cut & finished in Lagos']], JSON_UNESCAPED_SLASHES);
    $pdo->prepare('INSERT INTO products (business_id, category_id, name, slug, brand, short_description, description, highlights_json, specs_json, materials_care, size_guide, tags, price_kobo, compare_at_kobo, is_available, is_featured, is_new, is_best_seller, free_delivery, gift_wrap_allowed, stock_qty, sale_claimed_qty, sale_stock_cap, rating_avg, rating_count, sold_count, status, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,?,?,1,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $zuriId, $zuriCatMap[$cslug] ?? null, $pname, $pslug, 'Zuri Linen House',
            'Breathable small-batch linen piece tailored for effortless warm-weather dressing.', $desc,
            $highlights, $specs, 'Cold gentle wash, line dry in shade, warm steam if desired.', 'True to size. Take your usual size for a relaxed drape.',
            'linen,lagos,gift,' . $cslug, $naira * 100, $compNaira > 0 ? $compNaira * 100 : null,
            $feat, $idx < 10 ? 1 : 0, $idx % 3 === 0 ? 1 : 0, $naira >= 40000 ? 1 : 0,
            18 + ($idx % 12), $compNaira > 0 ? (4 + ($idx % 6)) : 0, $compNaira > 0 ? 15 : 0,
            round(4.4 + (($idx % 6) * 0.1), 1), 8 + ($idx % 14), 12 + ($idx * 2), 'published', $idx, $now, $now,
        ]);
    $prodId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO product_images (business_id, product_id, image_path, src_480, src_960, alt_text, sort_order, created_at) VALUES (?,?,?,?,?,?,0,?)')->execute([$zuriId, $prodId, $webp, $webp, $webp, $pname, $now]);
    $pdo->prepare('INSERT INTO product_images (business_id, product_id, image_path, src_480, src_960, alt_text, sort_order, created_at) VALUES (?,?,?,?,?,?,1,?)')->execute([$zuriId, $prodId, $img2, $img2, $img2, $pname . ' alternate view', $now]);

    if ($idx % 2 === 0) {
        $pdo->prepare('INSERT INTO product_option_groups (business_id, product_id, name, display_type, sort_order) VALUES (?,?,?, "swatch", 0)')->execute([$zuriId, $prodId, 'Colour']);
        $cgId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO product_option_groups (business_id, product_id, name, display_type, sort_order) VALUES (?,?,?, "button", 1)')->execute([$zuriId, $prodId, 'Size']);
        $sgId = (int) $pdo->lastInsertId();
        foreach ([['Ivory', '#f2ede2', $webp], ['Olive', '#4d5d4e', $img2], ['Indigo', '#263859', $src]] as $oi => [$ov, $ohex, $oimg]) {
            $pdo->prepare('INSERT INTO product_option_values (business_id, product_id, group_id, value, swatch_hex, images_json, sort_order) VALUES (?,?,?,?,?,?,?)')->execute([$zuriId, $prodId, $cgId, $ov, $ohex, json_encode([$oimg]), $oi]);
        }
        foreach (['S', 'M', 'L', 'XL'] as $si => $sz) {
            $pdo->prepare('INSERT INTO product_option_values (business_id, product_id, group_id, value, sort_order) VALUES (?,?,?,?,?)')->execute([$zuriId, $prodId, $sgId, $sz, $si]);
        }
        foreach ([['Ivory / M', 0, 8, $webp], ['Olive / L', 150000, 5, $img2], ['Indigo / L', 200000, 6, $src]] as $vi => [$vn, $vd, $vq, $vimg]) {
            $pdo->prepare('INSERT INTO product_variants (business_id, product_id, name, price_delta_kobo, stock_qty, image_path, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,1,?,?,?)')->execute([$zuriId, $prodId, $vn, $vd, $vq, $vimg, $vi, $now, $now]);
        }
    }
    if ($idx < 6) {
        $pdo->prepare('INSERT INTO product_reviews (business_id, product_id, author_name, rating, title, body, is_verified_buyer, is_sample, is_approved, merchant_reply, helpful_count, created_at) VALUES (?,?,?,?,?,?,1,1,1,?,?,?)')
            ->execute([$zuriId, $prodId, ['Tola A.', 'Chidi N.', 'Amaka O.', 'Yemi K.', 'Sadiq B.', 'Ngozi E.'][$idx], 5, 'Feels light and well finished', 'Fabric softened beautifully after the first wash and arrived wrapped cleanly in a cotton bag.', 'Thank you for sharing — enjoy wearing it!', 3 + $idx, $now]);
        $pdo->prepare('INSERT INTO product_questions (business_id, product_id, author_name, question, answer, is_approved, created_at) VALUES (?,?,?,?,?,1,?)')
            ->execute([$zuriId, $prodId, 'Damilola', 'Does this shrink after washing?', 'No — all garments are enzyme-washed before packing. Cold wash and shade dry preserves the fit.', $now]);
    }
}
$pdo->prepare('INSERT INTO flash_sales (business_id, title, subtitle, ends_at, is_active, created_at) VALUES (?,?,?,?,1,?)')->execute([$zuriId, 'Weekend Linen Edit', 'Selected pieces while stock lasts', $flashEnd, $now]);
$pdo->prepare('INSERT INTO discount_codes (business_id, code, discount_type, discount_value, min_order_kobo, allow_ai, is_active, created_at) VALUES (?,?, "percent", 10, 2000000, 1, 1, ?)')->execute([$zuriId, 'ZURI10', $now]);
rebuild_store_fts($pdo, $zuriId);

// ============================================================
// 2. /demo-beauty — Kora Apothecary (32 products)
// ============================================================
$koraPromo = [
    ['title' => 'Glow Serums', 'subtitle' => 'Cold-pressed botanical oils', 'image' => '/uploads/demo-beauty/hero-main.jpg', 'link' => '/demo-beauty/products?category=serums'],
    ['title' => 'Gift Rituals', 'subtitle' => 'Ready-to-gift kraft boxes', 'image' => '/uploads/demo-beauty/editorial-1.jpg', 'link' => '/demo-beauty/products?collection=gifts'],
    ['title' => 'Save on Sets', 'subtitle' => 'Bundle favourites & save 20%', 'image' => '/uploads/demo-beauty/editorial-1.jpg', 'link' => '/demo-beauty/products?collection=deals'],
];
$koraBase = [
    'slug' => 'demo-beauty', 'type' => 'store', 'name' => 'Kora Apothecary',
    'tagline' => 'Small-batch botanical skincare, body oils, and calm home scents formulated in Lagos.',
    'hero_headline' => 'Botanical care, wrapped like a gift.',
    'about_text' => 'Kora Apothecary blends West African shea, baobab seed oil, hibiscus extract, and gentle clinically backed actives in small weekly batches. Every bottle is filled in amber glass and packed to gift straight out of the box.',
    'cover_path' => '/uploads/demo-beauty/hero-main.jpg', 'logo_path' => '/uploads/demo-beauty/editorial-1.jpg',
    'whatsapp_number' => '2348094445566', 'contact_email' => 'care@koraapothecary.example',
    'phone_display' => '+234 809 444 5566', 'address_text' => '22 Admiralty Way, Lekki Phase 1, Lagos',
    'hours_text' => 'Mon – Sat · 9:30 AM – 6:30 PM',
    'delivery_note' => 'Chilled next-day delivery across Lagos · Nationwide 2–4 days.',
    'payment_note' => 'Card, bank transfer, or WhatsApp ordering.',
    'returns_policy_text' => 'Unopened sealed items can be returned within 7 days of delivery.',
    'gift_wrap_fee_kobo' => 150000, 'free_delivery_threshold_kobo' => 5000000,
    'promo_tiles_json' => json_encode($koraPromo, JSON_UNESCAPED_SLASHES),
    'help_me_buy_tone' => 'warm',
    'help_me_buy_greeting' => 'Tell me your skin goal, favourite scent, or gift budget and I will match the right bottles.',
    'languages_json' => json_encode(['en', 'pcm', 'yo', 'fr']),
    'brand_color' => '#7a3f2d', 'bg_tone' => 'warm', 'font_choice' => 'classic',
];
$koraPs = build_default_page_settings($koraBase);
$koraPs['style'] = [
    'theme_variant' => 'horizon', 'brand_color' => '#7a3f2d', 'brand_ink' => '#ffffff',
    'bg_tone' => 'warm', 'bg_motif' => 'grain', 'bg_intensity' => 'medium',
    'animation_level' => 'subtle', 'font_choice' => 'classic', 'corner_style' => 'round',
    'button_style' => 'pill', 'spacing_density' => 'comfortable',
];
foreach ($koraPs['sections'] as &$s) {
    if ($s['key'] === 'hero') {
        $s['variant'] = 'd';
        $s['slides'] = [
            ['headline' => 'Botanical care, wrapped like a gift.', 'text' => 'Cold-pressed baobab, hibiscus, and calming oils filled weekly in amber glass.', 'image' => '/uploads/demo-beauty/hero-main.jpg', 'button_label' => 'Shop skincare', 'button_link' => '/demo-beauty/products'],
            ['headline' => 'Ready-to-gift ritual boxes.', 'text' => 'Curated duos and trios tucked into embossed kraft boxes.', 'image' => '/uploads/demo-beauty/editorial-1.jpg', 'button_label' => 'Shop gift sets', 'button_link' => '/demo-beauty/products?collection=gifts'],
        ];
    }
}
unset($s);
$koraId = upsert_demo_business($pdo, $ownerId, $koraBase, $koraPs, $now);

foreach (['product_option_values', 'product_option_groups', 'product_variants', 'product_images', 'product_reviews', 'product_questions', 'products', 'categories', 'flash_sales', 'discount_codes'] as $tbl) {
    $pdo->prepare("DELETE FROM $tbl WHERE business_id = :bid")->execute([':bid' => $koraId]);
}
$koraCatDefs = [
    ['Skincare', 'skincare', '/uploads/demo-beauty/hero-main.jpg', 'Daily cleansers, serums, and barrier creams.', [['Serums', 'serums'], ['Cleansers', 'cleansers']]],
    ['Body & Bath', 'body-bath', '/uploads/demo-beauty/editorial-1.jpg', 'Whipped shea balms, soaps, and dry oils.', [['Body Oils', 'body-oils'], ['Balms & Soaps', 'balms-soaps']]],
    ['Home Scent', 'home-scent', '/uploads/demo-beauty/hero-main.jpg', 'Soy candles and botanical reed diffusers.', [['Candles', 'candles'], ['Diffusers', 'diffusers']]],
    ['Gift Sets', 'gift-sets', '/uploads/demo-beauty/editorial-1.jpg', 'Thoughtful duos and full ritual hampers.', [['Duo Sets', 'duo-sets'], ['Ritual Boxes', 'ritual-boxes']]],
];
$koraCatMap = [];
foreach ($koraCatDefs as $i => [$cname, $cslug, $cimg, $cdesc, $subs]) {
    $pdo->prepare('INSERT INTO categories (business_id, parent_id, name, slug, description, image_path, is_featured, sort_order, created_at, updated_at) VALUES (?, NULL, ?, ?, ?, ?, 1, ?, ?, ?)')
        ->execute([$koraId, $cname, $cslug, $cdesc, $cimg, $i, $now, $now]);
    $pidCat = (int) $pdo->lastInsertId();
    $koraCatMap[$cslug] = $pidCat;
    foreach ($subs as $si => [$sn, $ss]) {
        $pdo->prepare('INSERT INTO categories (business_id, parent_id, name, slug, description, image_path, is_featured, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)')
            ->execute([$koraId, $pidCat, $sn, $ss, $cdesc, $cimg, $si, $now, $now]);
        $koraCatMap[$ss] = (int) $pdo->lastInsertId();
    }
}
$koraNames = [
    ['Baobab Dew Facial Serum', 'serums', 16500, 21000, 1], ['Hibiscus Glow Tonic', 'serums', 12500, 0, 1],
    ['Oat & Honey Cream Wash', 'cleansers', 9800, 0, 1], ['Black Soap Gel Cleanser', 'cleansers', 8500, 11000, 0],
    ['Neroli Dry Body Oil', 'body-oils', 14000, 17500, 1], ['Whipped Shea & Vetiver', 'balms-soaps', 10500, 0, 1],
    ['Smoked Cedar Soy Candle', 'candles', 15500, 19000, 1], ['Calm Evening Gift Box', 'ritual-boxes', 32000, 39000, 1],
    ['Marula Barrier Drops', 'serums', 18000, 0, 0], ['Rosewater Mist 100ml', 'serums', 7500, 9500, 0],
    ['Saffron Clay Mask', 'cleansers', 13000, 0, 0], ['Chamomile Oil Cleanser', 'cleansers', 11500, 14000, 0],
    ['Lemongrass Bath Oil', 'body-oils', 12500, 0, 0], ['Sandalwood Hand Cream', 'balms-soaps', 6500, 0, 1],
    ['Cocoa Butter Lip Balm', 'balms-soaps', 4500, 5800, 0], ['Bergamot Reed Diffuser', 'diffusers', 19500, 24000, 0],
    ['Fig Leaf Room Candle', 'candles', 16000, 0, 0], ['White Tea Diffuser', 'diffusers', 21000, 0, 0],
    ['Glow Trio Ritual Set', 'ritual-boxes', 38500, 46000, 1], ['Body & Candle Duo', 'duo-sets', 27000, 32500, 0],
    ['Niacinamide Balance Gel', 'serums', 14500, 0, 0], ['Aloe & Green Tea Toner', 'serums', 9200, 11500, 0],
    ['Moringa Gentle Scrub', 'cleansers', 11000, 0, 0], ['Eucalyptus Shower Steamers', 'balms-soaps', 8200, 0, 0],
    ['Coconut & Vanilla Oil', 'body-oils', 13500, 16500, 0], ['Turmeric Brightening Bar', 'balms-soaps', 5200, 0, 0],
    ['Amber Dusk Travel Candle', 'candles', 8900, 0, 0], ['Oud & Cardamom Diffuser', 'diffusers', 24000, 29000, 1],
    ['Bridesmaid Mini Box', 'duo-sets', 21500, 26000, 0], ['Weekend Carry-On Kit', 'ritual-boxes', 29500, 35000, 0],
    ['Unscented Repair Salve', 'balms-soaps', 7800, 0, 0], ['Hostess Scent Duo', 'duo-sets', 31000, 0, 0],
];
$koraTints = [[122,63,45],[168,125,95],[96,74,58],[145,108,82]];
foreach ($koraNames as $idx => [$pname, $cslug, $naira, $compNaira, $feat]) {
    $pslug = make_slug($pname)["slug"];
    $src = $idx % 2 === 0 ? '/uploads/demo-beauty/hero-main.jpg' : '/uploads/demo-beauty/editorial-1.jpg';
    $alt = $idx % 2 === 0 ? '/uploads/demo-beauty/editorial-1.jpg' : '/uploads/demo-beauty/hero-main.jpg';
    $webp = $idx < 2 ? $src : make_demo_webp($src, "/uploads/demo-beauty/gen-{$pslug}.webp", $root, $koraTints[$idx % count($koraTints)]);
    $pdo->prepare('INSERT INTO products (business_id, category_id, name, slug, brand, short_description, description, highlights_json, specs_json, materials_care, tags, price_kobo, compare_at_kobo, is_available, is_featured, is_new, is_best_seller, free_delivery, gift_wrap_allowed, stock_qty, sale_claimed_qty, sale_stock_cap, rating_avg, rating_count, sold_count, status, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,?,?,1,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $koraId, $koraCatMap[$cslug] ?? null, $pname, $pslug, 'Kora Apothecary',
            'Cold-pressed botanical formula filled in recyclable amber glass.',
            'Formulated in small batches without parabens, mineral oil, or synthetic dyes. Gentle on sensitive skin and lightly scented with pure essential oils.',
            json_encode(['Small-batch formulated in Lagos', 'Dermatologist-tested gentle base', 'Recyclable amber glass packaging']),
            json_encode([['label' => 'Size', 'value' => '50ml / 100ml'], ['label' => 'Skin type', 'value' => 'All skin types'], ['label' => 'Shelf life', 'value' => '12 months opened']]),
            'Store away from direct sunlight. Patch test before first use.', 'skincare,beauty,gift,' . $cslug,
            $naira * 100, $compNaira > 0 ? $compNaira * 100 : null, $feat, $idx < 8 ? 1 : 0, $idx % 3 === 0 ? 1 : 0,
            $naira >= 25000 ? 1 : 0, 22 + ($idx % 10), $compNaira > 0 ? (5 + ($idx % 5)) : 0, $compNaira > 0 ? 14 : 0,
            round(4.5 + (($idx % 5) * 0.1), 1), 6 + ($idx % 16), 14 + ($idx * 3), 'published', $idx, $now, $now,
        ]);
    $prodId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO product_images (business_id, product_id, image_path, src_480, src_960, alt_text, sort_order, created_at) VALUES (?,?,?,?,?,?,0,?)')->execute([$koraId, $prodId, $webp, $webp, $webp, $pname, $now]);
    $pdo->prepare('INSERT INTO product_images (business_id, product_id, image_path, src_480, src_960, alt_text, sort_order, created_at) VALUES (?,?,?,?,?,?,1,?)')->execute([$koraId, $prodId, $alt, $alt, $alt, $pname . ' gift box', $now]);
    if ($idx % 2 === 0) {
        $pdo->prepare('INSERT INTO product_option_groups (business_id, product_id, name, display_type, sort_order) VALUES (?,?,?, "button", 0)')->execute([$koraId, $prodId, 'Size']);
        $sg = (int) $pdo->lastInsertId();
        foreach ([['50ml', 0, 12], ['100ml', 650000, 7]] as $si => [$sv, $sd, $sq]) {
            $pdo->prepare('INSERT INTO product_option_values (business_id, product_id, group_id, value, sort_order) VALUES (?,?,?,?,?)')->execute([$koraId, $prodId, $sg, $sv, $si]);
            $pdo->prepare('INSERT INTO product_variants (business_id, product_id, name, price_delta_kobo, stock_qty, image_path, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,1,?,?,?)')->execute([$koraId, $prodId, $sv, $sd, $sq, $webp, $si, $now, $now]);
        }
    }
    if ($idx < 6) {
        $pdo->prepare('INSERT INTO product_reviews (business_id, product_id, author_name, rating, title, body, is_verified_buyer, is_sample, is_approved, helpful_count, created_at) VALUES (?,?,?,?,?,?,1,1,1,?,?)')
            ->execute([$koraId, $prodId, ['Bisola M.', 'Kemi D.', 'Adaobi C.', 'Zainab H.', 'Ifeoma U.', 'Titi L.'][$idx], 5, 'Subtle scent, absorbs fast', 'Bought two as birthday gifts and ended up keeping one for myself. Zero heaviness on skin.', 4 + $idx, $now]);
    }
}
$pdo->prepare('INSERT INTO flash_sales (business_id, title, subtitle, ends_at, is_active, created_at) VALUES (?,?,?,?,1,?)')->execute([$koraId, 'Glow & Gift Flash Edit', 'Limited weekly batch pricing', $flashEnd, $now]);
$pdo->prepare('INSERT INTO discount_codes (business_id, code, discount_type, discount_value, min_order_kobo, allow_ai, is_active, created_at) VALUES (?,?, "percent", 10, 1500000, 1, 1, ?)')->execute([$koraId, 'KORA10', $now]);
rebuild_store_fts($pdo, $koraId);

// ============================================================
// 3. /demo-services — Ade & Partners Studio
// ============================================================
$adeBase = [
    'slug' => 'demo-services', 'type' => 'business', 'name' => 'Ade & Partners Studio',
    'tagline' => 'Architectural interiors, workspace design, and turnkey fit-outs across Abuja and Lagos.',
    'hero_headline' => 'Spaces shaped by daylight and honest materials.',
    'about_text' => 'Ade & Partners is a multidisciplinary interior architecture studio founded in 2016. We guide private homeowners, boutique hotels, and growing companies from initial spatial concept through full site supervision and bespoke furniture procurement.',
    'cover_path' => '/uploads/demo-business/hero-main.jpg', 'logo_path' => '/uploads/demo-business/logo.png',
    'whatsapp_number' => '2348097778899', 'contact_email' => 'studio@adepartners.example',
    'phone_display' => '+234 809 777 8899', 'address_text' => '48 Lobito Crescent, Wuse II, Abuja',
    'hours_text' => 'Mon – Fri · 8:30 AM – 5:30 PM', 'map_url' => 'https://maps.google.com/?q=Wuse+II+Abuja',
    'stats_json' => json_encode([
        ['value' => '120+', 'label' => 'Completed commissions'],
        ['value' => '9 yrs', 'label' => 'Architectural practice'],
        ['value' => '48 hrs', 'label' => 'Initial proposal turnaround'],
        ['value' => '14', 'label' => 'Architects & site leads'],
    ]),
    'why_choose_json' => json_encode([
        ['title' => 'Single-point accountability', 'text' => 'Design drawings, contractor supervision, and final styling are managed by one senior partner.'],
        ['title' => 'Honest budget tracking', 'text' => 'Line-by-line material schedules before demolition begins so costs stay predictable.'],
        ['title' => 'Built for Nigerian climate', 'text' => 'Passive ventilation, terrazzo, lime plaster, and locally milled hardwoods that age with dignity.'],
    ]),
    'faqs_json' => json_encode([
        ['q' => 'Do you work outside Abuja and Lagos?', 'a' => 'Yes — we supervise residential and hospitality projects across Port Harcourt, Ibadan, and Kano.'],
        ['q' => 'How is your design fee structured?', 'a' => 'Choose a fixed tier package below or request a bespoke fee based on floor area and scope.'],
        ['q' => 'Can you source custom furniture locally?', 'a' => 'Our workshops craft dining tables, cabinetry, and millwork from seasoned Nigerian timber.'],
    ]),
    'brand_color' => '#1e2c26', 'bg_tone' => 'warm', 'font_choice' => 'editorial',
];
$adePs = build_default_page_settings($adeBase);
$adePs['style'] = [
    'theme_variant' => 'editorial', 'brand_color' => '#1e2c26', 'brand_ink' => '#ffffff',
    'bg_tone' => 'warm', 'bg_motif' => 'lines', 'bg_intensity' => 'medium',
    'animation_level' => 'subtle', 'font_choice' => 'editorial', 'corner_style' => 'sharp',
    'button_style' => 'solid', 'spacing_density' => 'airy',
];
$adeId = upsert_demo_business($pdo, $ownerId, $adeBase, $adePs, $now);

foreach (['service_variants', 'services', 'portfolio_items', 'team_members', 'partner_logos'] as $tbl) {
    $pdo->prepare("DELETE FROM $tbl WHERE business_id = :bid")->execute([':bid' => $adeId]);
}
$adeServices = [
    ['Single Room Transformation', 'Residential', '/uploads/demo-business/svc-room.png', 450000, 'Focused redesign of one living room, bedroom, or dining area with layout, lighting, and shopping schedule.'],
    ['Full Home Architecture', 'Residential', '/uploads/demo-business/hero-main.jpg', 1800000, 'Complete spatial planning, millwork detailing, finishes schedule, and site visits across the whole home.'],
    ['Office & Workspace Design', 'Commercial', '/uploads/demo-business/svc-office.png', 1500000, 'Ergonomic, daylight-first offices designed for acoustic calm and strong brand presence.'],
    ['Boutique Hospitality & Cafe', 'Hospitality', '/uploads/demo-business/editorial-1.jpg', 2200000, 'Atmospheric restaurants, cafes, and guest suites engineered for durable daily service.'],
    ['Turnkey Fit-Out Management', 'Execution', '/uploads/demo-business/svc-fitout.png', 1200000, 'End-to-end site supervision, contractor tendering, quality checks, and final handover.'],
    ['Kitchen & Wardrobe Millwork', 'Residential', '/uploads/demo-business/svc-room.png', 680000, 'Custom cabinetry drawings, stone worktop schedules, and hardware specifications.'],
    ['Lighting & Acoustic Audit', 'Advisory', '/uploads/demo-business/svc-consult.png', 320000, 'Technical audit solving glare, echo, and harsh fixtures in existing homes or studios.'],
    ['Design Consultation Session', 'Advisory', '/uploads/demo-business/svc-consult.png', 150000, '90-minute on-site or virtual session covering layout options, paint palettes, and finish priorities.'],
];
foreach ($adeServices as $si => [$sname, $scat, $simg, $sprice, $sdesc]) {
    $sslug = make_slug($sname)["slug"];
    $pdo->prepare('INSERT INTO services (business_id, name, slug, category, short_description, description, image_path, price_kobo, is_featured, addons_json, process_json, faqs_json, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,1,?,?,?,?,?,?)')
        ->execute([
            $adeId, $sname, $sslug, $scat, $sdesc, $sdesc . ' Every package includes clear documentation and direct partner communication.',
            $simg, $sprice * 100,
            json_encode([['name' => '3D photoreal renders (4 views)', 'price_kobo' => 18000000], ['name' => 'Dedicated site visit report', 'price_kobo' => 12000000], ['name' => 'Rush 5-day concept delivery', 'price_kobo' => 25000000]]),
            json_encode([['title' => 'Brief & site survey', 'text' => 'We measure the space, document light patterns, and agree on goals.'], ['title' => 'Concept & mood', 'text' => 'Floorplans, materials board, and colour rhythm presented for review.'], ['title' => 'Detailed drawings', 'text' => 'Contractor-ready plans, lighting schedules, and cost sheets.'], ['title' => 'Site support', 'text' => 'Walkthroughs and snag checks until the last chair is placed.']]),
            json_encode([['q' => 'How long does this take?', 'a' => 'Concept phase typically runs 2–3 weeks depending on floor area.']]),
            $si, $now, $now,
        ]);
    $sid = (int) $pdo->lastInsertId();
    foreach ([
        ['Basic', 'Essential layout, mood board, and finish direction.', 0, 0, ['Scaled floorplan', 'Material palette', 'One revision round']],
        ['Standard', 'Full drawing pack, lighting plan, and sourcing list.', (int) round($sprice * 0.45), 1, ['Everything in Basic', '3D spatial views', 'Lighting & electrical plan', 'Shopping schedule']],
        ['Premium', 'Complete architecture pack plus active site supervision.', (int) round($sprice * 1.1), 0, ['Everything in Standard', 'Custom millwork drawings', 'Vendor procurement support', '4 site supervision visits']],
    ] as $pi => [$pn, $pd, $pdelta, $prec, $pinc]) {
        $pdo->prepare('INSERT INTO service_variants (business_id, service_id, name, description, price_delta_kobo, image_path, included_json, is_recommended, is_active, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,1,?,?,?)')
            ->execute([$adeId, $sid, $pn, $pd, $pdelta * 100, $simg, json_encode($pinc), $prec, $pi, $now, $now]);
    }
}

foreach ([
    ['Maitama Courtyard House', 'Residential', '/uploads/demo-business/hero-main.jpg', 'Double-height travertine living room anchored by custom iroko screens.', 'Client needed calm natural light without harsh afternoon heat.', 'Reduced daytime AC load while doubling seating capacity.'],
    ['Wuse Roastery & Cafe', 'Hospitality', '/uploads/demo-business/editorial-1.jpg', 'Warm terrazzo counter, brass shelving, and acoustic timber slats.', 'Long narrow shell with heavy street echo.', 'Turned into a 48-seat neighbourhood landmark opened on schedule.'],
    ['Ikoyi Executive Suite', 'Commercial', '/uploads/demo-business/svc-office.png', 'Minimal walnut boardroom and quiet focus booths for a legal firm.', 'Dark partitioned offices lacking collaboration flow.', 'Brightened core footprint and added 2 soundproof meeting pods.'],
    ['Guzape Terrace Villa', 'Residential', '/uploads/demo-business/pf-1.png', 'Soft limewash walls paired with brushed bronze lighting fixtures.', 'Cohesive palette across 5 bedrooms and outdoor lounge.', 'Completed 2 weeks ahead of family move-in date.'],
    ['Victoria Island Showroom', 'Commercial', '/uploads/demo-business/pf-2.png', 'Gallery-like retail display plinths sculpted in pigmented microcement.', 'Needed flexible modular pedestals for seasonal launches.', 'Lifted dwell time and streamlined quarterly window refreshes.'],
    ['Jabi Lake Guest Suites', 'Hospitality', '/uploads/demo-business/pf-3.png', 'Six boutique suites inspired by calm woven textures and muted earth.', 'Tight renovation window between high-season bookings.', 'Phased delivery allowed 40% occupancy during finishing.'],
] as $i => [$pt, $pc, $pimg, $ps, $pch, $po]) {
    $pdo->prepare('INSERT INTO portfolio_items (business_id, title, slug, category, image_path, description, challenge, outcome, is_featured, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,1,?,?,?)')
        ->execute([$adeId, $pt, make_slug($pt)["slug"], $pc, $pimg, $ps, $pch, $po, $i, $now, $now]);
}

foreach ([
    ['Tunde Adeyemi', 'Principal Architect', 'Leads spatial direction and client strategy across residential and hospitality commissions.', '/uploads/demo-business/hero-main.jpg'],
    ['Halima Bello', 'Head of Interiors', 'Specialises in Nigerian timber millwork, natural stone, and tactile lighting schemes.', '/uploads/demo-business/editorial-1.jpg'],
    ['Chinedu Okafor', 'Project Director', 'Oversees tendering, schedules, and on-site quality assurance from shell to handover.', '/uploads/demo-business/svc-office.png'],
    ['Funke Alabi', 'FF&E Lead', 'Curates bespoke furniture, textiles, and local artisan pieces for final styling.', '/uploads/demo-business/svc-room.png'],
] as $i => [$tn, $tr, $tb, $ti]) {
    $pdo->prepare('INSERT INTO team_members (business_id, name, role, bio, image_path, sort_order) VALUES (?,?,?,?,?,?)')->execute([$adeId, $tn, $tr, $tb, $ti, $i]);
}

foreach (['Lekki Estates', 'Nordica Suites', 'Kano Roasters', 'Abuja Civic Trust', 'Eko Atelier', 'Calabar Holdings'] as $i => $pn) {
    $pdo->prepare('INSERT INTO partner_logos (business_id, name, sort_order) VALUES (?,?,?)')->execute([$adeId, $pn, $i]);
}

echo "SEEDED_OK: demo-store=$zuriId (32), demo-beauty=$koraId (32), demo-services=$adeId (8 svc, 6 pf, 4 team)\n";
