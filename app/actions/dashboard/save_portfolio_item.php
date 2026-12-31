<?php
declare(strict_types=1);

/**
 * Purpose: Create or update a portfolio item with image upload at POST /dashboard/portfolio/save.
 * Inputs: $_POST (id, title, category, client_name, completed_on, description, is_featured), $_FILES['image'].
 * Outputs: Saves record scoped to business_id and redirects to /dashboard/portfolio.
 * Security notes: CSRF check, strict ownership check returning 404 on foreign id, finfo MIME resize.
 * Uses: require_merchant, verify_post_csrf, resize_image, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $itemId = (int) ($_POST['id'] ?? 0);
    $imagePath = '';

    if ($itemId > 0) {
        $own = $pdo->prepare('SELECT image_path FROM portfolio_items WHERE id = :id AND business_id = :bid LIMIT 1');
        $own->execute([':id' => $itemId, ':bid' => $businessId]);
        $row = $own->fetch();
        if (!is_array($row)) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', [
                'appName' => (string) $settings['app_name'], 'pageTitle' => 'Item not found',
                'errorCode' => '404', 'errorHeading' => 'Portfolio item not found',
                'errorMessage' => 'That portfolio item could not be found in your account.',
            ]);
            return;
        }
        $imagePath = (string) $row['image_path'];
    }

    $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 120);
    if (mb_strlen($title) < 2) {
        set_flash_message('error', 'Please enter a project title.');
        redirect_to('/dashboard/portfolio');
    }

    if (!empty($_FILES['image']['tmp_name']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $saved = resize_image(
            (string) $_FILES['image']['tmp_name'],
            (string) $settings['paths']['uploads'] . '/portfolio',
            1200,
            (int) $settings['uploads']['max_bytes'],
            (array) $settings['uploads']['allowed_mimes']
        );
        if (!$saved['ok'] || $saved['filename'] === null) {
            set_flash_message('error', (string) ($saved['error'] ?? 'Could not save image.'));
            redirect_to('/dashboard/portfolio');
        }
        $imagePath = '/uploads/portfolio/' . $saved['filename'];
    }

    if ($imagePath === '') {
        set_flash_message('error', 'Please upload an image for this portfolio item.');
        redirect_to('/dashboard/portfolio');
    }

    $category = mb_substr(trim((string) ($_POST['category'] ?? '')), 0, 60);
    $client = mb_substr(trim((string) ($_POST['client_name'] ?? '')), 0, 100);
    $completed = mb_substr(trim((string) ($_POST['completed_on'] ?? '')), 0, 40);
    $desc = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 1000);
    $featured = !empty($_POST['is_featured']) ? 1 : 0;
    $now = gmdate('c');

    if ($itemId > 0) {
        $pdo->prepare(
            'UPDATE portfolio_items
             SET title = :title, description = :desc, image_path = :img, client_name = :client,
                 completed_on = :date, category = :cat, is_featured = :feat, updated_at = :now
             WHERE id = :id AND business_id = :bid'
        )->execute([
            ':title' => $title, ':desc' => $desc !== '' ? $desc : null, ':img' => $imagePath,
            ':client' => $client !== '' ? $client : null, ':date' => $completed !== '' ? $completed : null,
            ':cat' => $category !== '' ? $category : null, ':feat' => $featured,
            ':now' => $now, ':id' => $itemId, ':bid' => $businessId,
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO portfolio_items (business_id, title, description, image_path, client_name, completed_on, category, is_featured, sort_order, created_at, updated_at)
             VALUES (:bid, :title, :desc, :img, :client, :date, :cat, :feat, 0, :created_at, :updated_at)'
        )->execute([
            ':bid' => $businessId, ':title' => $title, ':desc' => $desc !== '' ? $desc : null, ':img' => $imagePath,
            ':client' => $client !== '' ? $client : null, ':date' => $completed !== '' ? $completed : null,
            ':cat' => $category !== '' ? $category : null, ':feat' => $featured, ':created_at' => $now, ':updated_at' => $now,
        ]);
    }

    set_flash_message('success', 'Portfolio item saved.');
    redirect_to('/dashboard/portfolio');
};
