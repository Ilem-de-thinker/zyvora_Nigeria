<?php
declare(strict_types=1);

/**
 * Purpose: Create or update a Business service at POST /dashboard/services/save.
 * Inputs: $_POST (id, name, price_naira, price_label, duration_label, description, is_featured, is_active), $_FILES['image'].
 * Outputs: Saves service scoped to business_id, uploads optional resized image, redirects to /dashboard/services.
 * Security notes: CSRF check, ownership check returning 404 on foreign id, plan limit check on create, integer kobo parsing.
 * Uses: require_merchant, verify_post_csrf, check_plan_limit, parse_naira_to_kobo, make_slug, resize_image.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $serviceId = (int) ($_POST['id'] ?? 0);
    $existingImage = null;

    if ($serviceId > 0) {
        $own = $pdo->prepare('SELECT id, image_path FROM services WHERE id = :id AND business_id = :bid LIMIT 1');
        $own->execute([':id' => $serviceId, ':bid' => $businessId]);
        $row = $own->fetch();
        if (!is_array($row)) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', [
                'appName' => (string) $settings['app_name'], 'pageTitle' => 'Service not found',
                'errorCode' => '404', 'errorHeading' => 'Service not found',
                'errorMessage' => 'That service could not be found in your account.',
            ]);
            return;
        }
        $existingImage = $row['image_path'] !== null ? (string) $row['image_path'] : null;
    } else {
        $limit = check_plan_limit($settings, $pdo, $businessId, 'services', 1);
        if (!$limit['ok']) {
            set_flash_message('warning', $limit['message']);
            redirect_to('/dashboard/services');
        }
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if (mb_strlen($name) < 2) {
        set_flash_message('error', 'Please enter a service name.');
        redirect_to('/dashboard/services');
    }

    $priceKobo = parse_naira_to_kobo((string) ($_POST['price_naira'] ?? ''));
    $priceLabel = mb_substr(trim((string) ($_POST['price_label'] ?? '')), 0, 80);
    if ($priceKobo === null && $priceLabel === '') {
        $priceLabel = 'Ask for a quote';
    }
    $duration = mb_substr(trim((string) ($_POST['duration_label'] ?? '')), 0, 80);
    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 2500);
    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
    $isActive = !empty($_POST['is_active']) ? 1 : 0;

    $imagePath = $existingImage;
    if (!empty($_FILES['image']['tmp_name']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $saved = resize_image(
            (string) $_FILES['image']['tmp_name'],
            (string) $settings['paths']['uploads'] . '/services',
            1200,
            (int) $settings['uploads']['max_bytes'],
            (array) $settings['uploads']['allowed_mimes']
        );
        if ($saved['ok'] && $saved['filename'] !== null) {
            $imagePath = '/uploads/services/' . $saved['filename'];
        }
    }

    $now = gmdate('c');
    if ($serviceId > 0) {
        $upd = $pdo->prepare(
            'UPDATE services
             SET name = :name, description = :desc, price_kobo = :price, price_label = :label,
                 duration_label = :dur, image_path = :img, is_featured = :feat, is_active = :active, updated_at = :now
             WHERE id = :id AND business_id = :bid'
        );
        $upd->execute([
            ':name' => $name, ':desc' => $description, ':price' => $priceKobo,
            ':label' => $priceLabel !== '' ? $priceLabel : null, ':dur' => $duration !== '' ? $duration : null,
            ':img' => $imagePath, ':feat' => $isFeatured, ':active' => $isActive,
            ':now' => $now, ':id' => $serviceId, ':bid' => $businessId,
        ]);
    } else {
        $baseSlug = make_slug($name) ?: 'service';
        $slug = $baseSlug;
        $chk = $pdo->prepare('SELECT 1 FROM services WHERE business_id = :bid AND slug = :slug LIMIT 1');
        for ($i = 2; $i <= 50; $i++) {
            $chk->execute([':bid' => $businessId, ':slug' => $slug]);
            if ($chk->fetchColumn() === false) {
                break;
            }
            $slug = $baseSlug . '-' . $i;
        }
        $ins = $pdo->prepare(
            'INSERT INTO services (business_id, name, slug, description, price_kobo, price_label, duration_label, image_path, is_featured, is_active, sort_order, created_at, updated_at)
             VALUES (:bid, :name, :slug, :desc, :price, :label, :dur, :img, :feat, :active, 0, :created_at, :updated_at)'
        );
        $ins->execute([
            ':bid' => $businessId, ':name' => $name, ':slug' => $slug, ':desc' => $description,
            ':price' => $priceKobo, ':label' => $priceLabel !== '' ? $priceLabel : null,
            ':dur' => $duration !== '' ? $duration : null, ':img' => $imagePath,
            ':feat' => $isFeatured, ':active' => $isActive, ':created_at' => $now, ':updated_at' => $now,
        ]);
    }

    set_flash_message('success', 'Service saved.');
    redirect_to('/dashboard/services');
};
