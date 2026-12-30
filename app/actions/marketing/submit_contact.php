<?php
declare(strict_types=1);

/**
 * Purpose: Validate, rate-limit, and save public Contact form messages at POST /contact.
 * Inputs: $_POST (name, email, phone, subject, message, csrf_token).
 * Outputs: Saves row to contact_messages table and redirects back to /contact with flash message.
 * Security notes: Enforces CSRF check, IP rate limiting, Respect\Validation, and prepared INSERT.
 * Uses: verify_post_csrf, check_rate_limit, validate_input, set_flash_message, redirect_to.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'contact_form', $ip, 5, 900)) {
        set_flash_message('error', 'Too many messages sent recently. Please try again in a few minutes.');
        redirect_to('/contact');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    $errors = validate_input(
        ['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message],
        [
            'name' => ['rule' => v::stringType()->length(2, 100), 'message' => 'Please enter your name.'],
            'email' => ['rule' => v::email()->length(5, 160), 'message' => 'Please enter a valid email address.'],
            'subject' => ['rule' => v::stringType()->length(3, 120), 'message' => 'Please add a short subject line.'],
            'message' => ['rule' => v::stringType()->length(10, 2000), 'message' => 'Please write at least 10 characters.'],
        ]
    );

    if ($errors !== []) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = compact('name', 'email', 'phone', 'subject', 'message');
        redirect_to('/contact');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, phone, subject, message, status, ip_address, created_at)
         VALUES (:name, :email, :phone, :subject, :message, :status, :ip, :created_at)'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone !== '' ? substr($phone, 0, 30) : null,
        ':subject' => $subject,
        ':message' => $message,
        ':status' => 'new',
        ':ip' => $ip,
        ':created_at' => gmdate('c'),
    ]);

    set_flash_message('success', 'Thank you—we received your message and will respond shortly.');
    redirect_to('/contact');
};
