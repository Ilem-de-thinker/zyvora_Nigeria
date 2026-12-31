<?php
declare(strict_types=1);

/**
 * Purpose: Standalone idempotent seed script creating the /demo-services Business page with GD-generated imagery.
 * Inputs: Run from CLI: php app/lib/database/seed_demo_business.php (safe to delete anytime).
 * Outputs: Seeds demo user, Ade & Partners Studio business, 5 services, 6 portfolio items, and public/uploads/demo-business/*.png.
 * Security notes: CLI-only guard; uses random password hash for demo owner (never intended for login); prepared statements only.
 * Uses: load_helpers, load_env, connect_database, run_migrations.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$basePath = dirname(__DIR__, 3);
require_once $basePath . '/vendor/autoload.php';
require_once $basePath . '/app/lib/http/load_helpers.php';
load_helpers($basePath);
load_env($basePath);

require_once $basePath . '/app/config/app_settings.php';
$settings = load_app_settings($basePath);
$pdo = connect_database((string) $settings['paths']['database']);
run_migrations($pdo, (string) $settings['paths']['migrations']);

$imgDir = $basePath . '/public/uploads/demo-business';
if (!is_dir($imgDir)) {
    mkdir($imgDir, 0755, true);
}

/**
 * Generate a minimalist architectural studio panel image using GD.
 *
 * @param string $path Absolute output PNG file path.
 * @param int $w Width in pixels.
 * @param int $h Height in pixels.
 * @param array{0:int,1:int,2:int} $bg Background RGB.
 * @param array{0:int,1:int,2:int} $accent Accent shape RGB.
 * @param array{0:int,1:int,2:int} $ink Secondary line RGB.
 * @param string $label Short subtle caption label.
 * @return void
 */
function demo_biz_image(string $path, int $w, int $h, array $bg, array $accent, array $ink, string $label): void
{
    if (file_exists($path)) {
        return;
    }
    $im = imagecreatetruecolor($w, $h);
    $bgCol = imagecolorallocate($im, $bg[0], $bg[1], $bg[2]);
    $accCol = imagecolorallocate($im, $accent[0], $accent[1], $accent[2]);
    $inkCol = imagecolorallocate($im, $ink[0], $ink[1], $ink[2]);
    $lightCol = imagecolorallocate($im, 250, 248, 244);

    imagefill($im, 0, 0, $bgCol);
    // Clean geometric architectural composition (no noisy text overlay).
    imagefilledrectangle($im, (int) ($w * 0.08), (int) ($h * 0.14), (int) ($w * 0.56), (int) ($h * 0.86), $accCol);
    imagefilledellipse($im, (int) ($w * 0.68), (int) ($h * 0.44), (int) ($w * 0.34), (int) ($w * 0.34), $lightCol);
    imageline($im, (int) ($w * 0.08), (int) ($h * 0.72), (int) ($w * 0.92), (int) ($h * 0.72), $inkCol);
    imagerectangle($im, (int) ($w * 0.58), (int) ($h * 0.58), (int) ($w * 0.90), (int) ($h * 0.86), $inkCol);
    imagestring($im, 4, (int) ($w * 0.11), (int) ($h * 0.76), $label, $lightCol);

    imagepng($im, $path, 6);
    imagedestroy($im);
}

$now = gmdate('c');

// Ensure dedicated demo owner user exists.
$ownerEmail = 'demo-services@zyvora.com.ng';
$uStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$uStmt->execute([':email' => $ownerEmail]);
$userId = $uStmt->fetchColumn();
if ($userId === false) {
    $ins = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, status, created_at, updated_at)
         VALUES (:name, :email, :hash, :role, :status, :created_at, :updated_at)'
    );
    $ins->execute([
        ':name' => 'Adeola Balogun',
        ':email' => $ownerEmail,
        ':hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
        ':role' => 'merchant',
        ':status' => 'active',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $userId = (int) $pdo->lastInsertId();
} else {
    $userId = (int) $userId;
}

// Generate clean GD artwork once (never overwrite curated campaign assets).
demo_biz_image($imgDir . '/logo.png', 240, 240, [44, 74, 62], [218, 210, 194], [250, 248, 244], 'A&P');
demo_biz_image($imgDir . '/cover.png', 960, 720, [231, 226, 216], [44, 74, 62], [116, 108, 95], 'ABUJA STUDIO');
$bizCoverPath = file_exists($imgDir . '/cover.jpg') ? '/uploads/demo-business/cover.jpg' : '/uploads/demo-business/cover.png';

$stepsJson = json_encode([
    ['title' => 'Discovery call', 'note' => 'Tell us about your space, timeline, and budget on WhatsApp or via a brief walkthrough.'],
    ['title' => 'Concept & layout', 'note' => 'We share mood boards, material palettes, and a clear naira quote with no hidden surprises.'],
    ['title' => 'Build & handover', 'note' => 'Our artisans and site managers oversee every detail until you step into the finished space.'],
], JSON_UNESCAPED_UNICODE);

$testimonialsJson = json_encode([
    ['quote' => 'Ade and his team turned our Maitama living room into the calmest part of our home, on schedule and on budget.', 'name' => 'Ngozi Okafor', 'role' => 'Homeowner, Maitama'],
    ['quote' => 'From lighting to custom carpentry, guests constantly ask who designed our cafe in Wuse II.', 'name' => 'Ibrahim Bello', 'role' => 'Founder, Kofi House'],
    ['quote' => 'Clear communication every week on WhatsApp. Easily the most organised studio we have worked with.', 'name' => 'Tunde Adebayo', 'role' => 'Director, Northbridge Legal'],
], JSON_UNESCAPED_UNICODE);

$sectionsJson = json_encode([
    'services' => true,
    'portfolio' => true,
    'how_i_work' => true,
    'testimonials' => true,
    'about' => true,
    'enquiry' => true,
], JSON_UNESCAPED_UNICODE);

// Upsert the demo-services Business merchant idempotently.
$bStmt = $pdo->prepare('SELECT id FROM businesses WHERE slug = :slug LIMIT 1');
$bStmt->execute([':slug' => 'demo-services']);
$bizId = $bStmt->fetchColumn();

if ($bizId === false) {
    $ins = $pdo->prepare(
        "INSERT INTO businesses (
            user_id, type, slug, name, category, whatsapp_number, brand_color, font_choice, bg_tone,
            logo_path, cover_path, announcement_text, hero_headline, tagline, about_text,
            contact_email, address_text, instagram_url, status,
            how_i_work_json, testimonials_json, sections_json, created_at, updated_at
        ) VALUES (
            :user_id, 'business', 'demo-services', :name, :category, :wa, :brand, :font, 'warm',
            :logo, :cover, :announcement, :headline, :tagline, :about,
            :email, :address, :ig, 'active',
            :steps, :testimonials, :sections, :created_at, :updated_at
        )"
    );
    $ins->execute([
        ':user_id' => $userId,
        ':name' => 'Ade & Partners Studio',
        ':category' => 'Interior Architecture',
        ':wa' => '2348091234567',
        ':brand' => '#2c4a3e',
        ':font' => 'classic',
        ':logo' => '/uploads/demo-business/logo.png',
        ':cover' => $bizCoverPath,
        ':announcement' => 'Now booking Q2 residential & hospitality consultations in Abuja and Lagos.',
        ':headline' => 'Calm, enduring spaces built for everyday Nigerian living.',
        ':tagline' => 'Residential interiors, boutique hospitality, and thoughtful workspaces — managed end to end from Abuja.',
        ':about' => "Ade & Partners Studio is an independent interior architecture practice founded in Abuja. We pair warm local timber, natural stone, and honest craftsmanship with clean contemporary planning so every room feels effortless to live and work in.\n\nWhether you are refreshing one room or commissioning a full hospitality fit-out, you work directly with our lead architect from first sketch to final styling.",
        ':email' => 'studio@adepartners.ng',
        ':address' => '18 Aminu Kano Crescent, Wuse II, Abuja',
        ':ig' => 'https://instagram.com/adepartners.ng',
        ':steps' => $stepsJson,
        ':testimonials' => $testimonialsJson,
        ':sections' => $sectionsJson,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
    $bizId = (int) $pdo->lastInsertId();
} else {
    $bizId = (int) $bizId;
    $upd = $pdo->prepare(
        "UPDATE businesses
         SET font_choice = 'classic', cover_path = :cover, hero_headline = :headline, how_i_work_json = :steps,
             testimonials_json = :testimonials, sections_json = :sections, status = 'active', updated_at = :now
         WHERE id = :id"
    );
    $upd->execute([
        ':cover' => $bizCoverPath,
        ':headline' => 'Calm, enduring spaces built for everyday Nigerian living.',
        ':steps' => $stepsJson,
        ':testimonials' => $testimonialsJson,
        ':sections' => $sectionsJson,
        ':now' => $now,
        ':id' => $bizId,
    ]);
}

$services = [
    ['name' => 'Design Consultation', 'slug' => 'design-consultation', 'desc' => 'A focused walkthrough of your space with practical layout advice, lighting recommendations, and a prioritised renovation plan.', 'kobo' => 15000000, 'label' => null, 'duration' => '2 hours', 'featured' => 1, 'img' => 'svc-consult.png', 'bg' => [234, 229, 219], 'acc' => [44, 74, 62]],
    ['name' => 'Full Room Styling', 'slug' => 'full-room-styling', 'desc' => 'Furniture sourcing, custom upholstery, rugs, curtains, and art curation for a living room, bedroom, or dining area.', 'kobo' => 45000000, 'label' => null, 'duration' => '3–4 weeks', 'featured' => 1, 'img' => 'svc-room.png', 'bg' => [226, 220, 208], 'acc' => [98, 78, 56]],
    ['name' => 'Residential Fit-Out', 'slug' => 'residential-fit-out', 'desc' => 'Complete interior architecture covering spatial layout, joinery, kitchens, bathrooms, and site supervision.', 'kobo' => null, 'label' => 'Ask for a quote', 'duration' => '8–14 weeks', 'featured' => 1, 'img' => 'svc-fitout.png', 'bg' => [219, 223, 218], 'acc' => [54, 76, 68]],
    ['name' => 'Hospitality & Retail Spaces', 'slug' => 'hospitality-retail-spaces', 'desc' => 'Cafes, boutiques, and guest suites designed to feel welcoming, durable, and distinctly memorable for your customers.', 'kobo' => null, 'label' => 'Ask for a quote', 'duration' => '10–16 weeks', 'featured' => 0, 'img' => 'svc-hosp.png', 'bg' => [229, 220, 214], 'acc' => [114, 74, 58]],
    ['name' => 'Office & Studio Planning', 'slug' => 'office-studio-planning', 'desc' => 'Ergonomic workstations, acoustic meeting rooms, and calm reception areas tailored to growing Nigerian teams.', 'kobo' => 85000000, 'label' => null, 'duration' => '5–8 weeks', 'featured' => 0, 'img' => 'svc-office.png', 'bg' => [222, 224, 226], 'acc' => [56, 68, 78]],
];

$svcStmt = $pdo->prepare(
    db_insert_ignore_keyword($pdo) . ' INTO services (business_id, name, slug, description, price_kobo, price_label, duration_label, image_path, is_featured, is_active, sort_order, created_at, updated_at)
         VALUES (:bid, :name, :slug, :desc, :kobo, :label, :duration, :img, :featured, 1, :sort, :created_at, :updated_at)'
);
foreach ($services as $idx => $s) {
    demo_biz_image($imgDir . '/' . $s['img'], 800, 500, $s['bg'], $s['acc'], [60, 58, 52], strtoupper($s['slug']));
    $svcStmt->execute([
        ':bid' => $bizId,
        ':name' => $s['name'],
        ':slug' => $s['slug'],
        ':desc' => $s['desc'],
        ':kobo' => $s['kobo'],
        ':label' => $s['label'],
        ':duration' => $s['duration'],
        ':img' => '/uploads/demo-business/' . $s['img'],
        ':featured' => $s['featured'],
        ':sort' => $idx + 1,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);
}

// Seed structured service_variants idempotently on flagship consultation & styling services.
$svcVariantTemplates = [
    'design-consultation' => [
        ['Single Room Walkthrough', 0, '2 hours'],
        ['Full Home Consultation', 10000000, '4 hours'],
        ['Commercial Space Audit', 20000000, '1 day'],
    ],
    'full-room-styling' => [
        ['Living Room Refresh', 0, '3 weeks'],
        ['Master Suite Package', 15000000, '4 weeks'],
    ],
];
$sLookup = $pdo->prepare('SELECT id FROM services WHERE business_id = :bid AND slug = :slug LIMIT 1');
$svCount = $pdo->prepare('SELECT COUNT(*) FROM service_variants WHERE business_id = :bid AND service_id = :sid');
$svIns = $pdo->prepare(
    'INSERT INTO service_variants (business_id, service_id, name, price_delta_kobo, duration_label, is_active, sort_order, created_at, updated_at)
         VALUES (:bid, :sid, :name, :delta, :dur, 1, :sort, :created_at, :updated_at)'
);
foreach ($svcVariantTemplates as $sSlug => $rows) {
    $sLookup->execute([':bid' => $bizId, ':slug' => $sSlug]);
    $sid = $sLookup->fetchColumn();
    if ($sid === false) {
        continue;
    }
    $svCount->execute([':bid' => $bizId, ':sid' => (int) $sid]);
    if ((int) $svCount->fetchColumn() > 0) {
        continue;
    }
    foreach ($rows as $idx => [$vName, $delta, $dur]) {
        $svIns->execute([
            ':bid' => $bizId, ':sid' => (int) $sid, ':name' => $vName,
            ':delta' => $delta, ':dur' => $dur, ':sort' => $idx + 1, ':created_at' => $now, ':updated_at' => $now,
        ]);
    }
}

// Seed portfolio items idempotently by checking existing count.
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM portfolio_items WHERE business_id = :bid');
$countStmt->execute([':bid' => $bizId]);
$existingPort = (int) $countStmt->fetchColumn();
if ($existingPort === 0) {
    $portfolio = [
        ['title' => 'Maitama Courtyard House', 'cat' => 'Residential', 'client' => 'Private Client', 'date' => '2026', 'note' => 'Warm iroko joinery, lime-washed walls, and generous daylighting across three living zones.', 'feat' => 1, 'img' => 'pf-1.png', 'bg' => [232, 225, 214], 'acc' => [44, 74, 62]],
        ['title' => 'Kofi House Roastery', 'cat' => 'Hospitality', 'client' => 'Kofi House, Wuse II', 'date' => '2026', 'note' => 'Terrazzo espresso bar and quiet banquette seating built for slow mornings.', 'feat' => 1, 'img' => 'pf-2.png', 'bg' => [228, 218, 210], 'acc' => [118, 72, 52]],
        ['title' => 'Northbridge Legal Suite', 'cat' => 'Workspace', 'client' => 'Northbridge LLP', 'date' => '2025', 'note' => 'Walnut-lined boardroom and calm acoustic focus booths on Victoria Island.', 'feat' => 1, 'img' => 'pf-3.png', 'bg' => [220, 224, 226], 'acc' => [46, 62, 74]],
        ['title' => 'Asokoro Terrace Penthouse', 'cat' => 'Residential', 'client' => 'Private Client', 'date' => '2025', 'note' => 'Open-plan dining terrace softened with linen drapery and sculpted plaster niches.', 'feat' => 0, 'img' => 'pf-4.png', 'bg' => [236, 232, 224], 'acc' => [102, 86, 68]],
        ['title' => 'Sable Boutique Salon', 'cat' => 'Hospitality', 'client' => 'Sable Beauty, Lekki', 'date' => '2025', 'note' => 'Arched mirrors, travertine basins, and warm indirect lighting.', 'feat' => 0, 'img' => 'pf-5.png', 'bg' => [230, 222, 220], 'acc' => [108, 78, 74]],
        ['title' => 'Gwarinpa Architects Office', 'cat' => 'Workspace', 'client' => 'Form & Line', 'date' => '2024', 'note' => 'Collaborative studio table and modular shelving for a twelve-person design team.', 'feat' => 0, 'img' => 'pf-6.png', 'bg' => [222, 226, 220], 'acc' => [62, 82, 68]],
    ];
    $pStmt = $pdo->prepare(
        'INSERT INTO portfolio_items (business_id, title, description, image_path, client_name, completed_on, category, is_featured, sort_order, created_at, updated_at)
         VALUES (:bid, :title, :desc, :img, :client, :date, :cat, :feat, :sort, :created_at, :updated_at)'
    );
    foreach ($portfolio as $idx => $p) {
        demo_biz_image($imgDir . '/' . $p['img'], 800, 600, $p['bg'], $p['acc'], [50, 48, 44], strtoupper($p['cat']));
        $pStmt->execute([
            ':bid' => $bizId,
            ':title' => $p['title'],
            ':desc' => $p['note'],
            ':img' => '/uploads/demo-business/' . $p['img'],
            ':client' => $p['client'],
            ':date' => $p['date'],
            ':cat' => $p['cat'],
            ':feat' => $p['feat'],
            ':sort' => $idx + 1,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }
}

echo "Seeded /demo-services (business_id={$bizId}) with 5 services, variants, and 6 portfolio items.\n";
