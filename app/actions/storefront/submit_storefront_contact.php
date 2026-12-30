<?php
declare(strict_types=1);

/**
 * Purpose: Handle storefront contact enquiry form submission at POST /{slug}/contact.
 * Inputs: $params (['slug' => string]), $_POST (customer_name, phone, message, csrf_token).
 * Outputs: Inserts enquiry scoped to business_id and redirects back with confirmation.
 * Security notes: CSRF check, rate limiting, Respect\Validation, prepared INSERT.
 * Uses: get_storefront_business, verify_post_csrf, check_rate_limit, validate_input, set_flash_message, redirect_to.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $public = get_public_business($pdo, $slug);
    if ($public !== null && (string) $public['business']['type'] === 'business') {
        $handler = require (string) $settings['paths']['root'] . '/app/actions/business/submit_business_enquiry.php';
        $handler($settings, $pdo, $params);
        return;
    }

    verify_post_csrf($settings);
    $found = get_storefront_business($pdo, $slug);
    if ($found === null || $found['unavailable']) {
        redirect_to('/');
    }
    $business = $found['business'];
    $slug = (string) $business['slug'];

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'sf_enquiry_' . $business['id'], $ip, 5, 900)) {
        set_flash_message('error', 'Too many messages sent recently. Please try again shortly.');
        redirect_to('/' . $slug . '/contact');
    }

    $name = trim((string) ($_POST['customer_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    $errors = validate_input(
        ['customer_name' => $name, 'phone' => $phone, 'message' => $message],
        [
            'customer_name' => ['rule' => v::stringType()->length(2, 100), 'message' => 'Please enter your name.'],
            'phone' => ['rule' => v::stringType()->length(7, 25), 'message' => 'Please enter a valid phone number.'],
            'message' => ['rule' => v::stringType()->length(5, 1500), 'message' => 'Please include a short message.'],
        ]
    );

    if ($errors !== []) {
        $_SESSION['sf_errors'] = $errors;
        $_SESSION['sf_old'] = compact('name', 'phone', 'message');
        redirect_to('/' . $slug . '/contact');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO enquiries (business_id, customer_name, phone, message, source, status, created_at)
         VALUES (:business_id, :customer_name, :phone, :message, :source, :status, :created_at)'
    );
    $stmt->execute([
        ':business_id' => (int) $business['id'],
        ':customer_name' => $name,
        ':phone' => $phone,
        ':message' => $message,
        ':source' => 'storefront_contact',
        ':status' => 'new',
        ':created_at' => gmdate('c'),
    ]);

    set_flash_message('success', 'Your message has been sent to ' . (string) $business['name'] . '.');
    redirect_to('/' . $slug . '/contact');
};
