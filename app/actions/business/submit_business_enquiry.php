<?php
declare(strict_types=1);

/**
 * Purpose: Save a Business-page enquiry from either the modal (JSON POST /{slug}/enquire) or contact form (POST /{slug}/contact).
 * Inputs: $params (['slug' => string]), $_POST (customer_name, phone, message, service_name, page_url, website honeypot, csrf_token).
 * Outputs: Inserts into enquiries table; returns JSON with WhatsApp handoff URL for modal or redirects with flash for form POST.
 * Security notes: CSRF check, rate limiting, honeypot check rejecting bots silently, Respect\Validation, safe same-origin page URL check, prepared INSERT.
 * Uses: get_public_business, verify_csrf_token, check_rate_limit, validate_input, make_whatsapp_link, json_response, set_flash_message, redirect_to.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    $isJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'fetch'
        || str_ends_with((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''), '/enquire');

    $slugInput = (string) ($params['slug'] ?? '');
    $found = get_public_business($pdo, $slugInput);
    if ($found === null || $found['unavailable'] || (string) $found['business']['type'] !== 'business') {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Business page unavailable.'], 404);
        }
        redirect_to('/');
    }

    $business = $found['business'];
    $slug = (string) $business['slug'];
    $redirectTarget = (string) ($_POST['return_to'] ?? 'contact') === 'home' ? '/' . $slug . '#enquire' : '/' . $slug . '/contact';

    $csrfToken = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrfToken)) {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Security check expired. Please refresh and try again.'], 403);
        }
        set_flash_message('error', 'Security check expired. Please try again.');
        redirect_to($redirectTarget);
    }

    // Honeypot: real visitors leave this hidden field empty. Silently discard automated submissions.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Could not submit your enquiry.'], 400);
        }
        set_flash_message('success', 'Thank you — your enquiry has been received.');
        redirect_to($redirectTarget);
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'biz_enquiry_' . $business['id'], $ip, 6, 900)) {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Too many enquiries sent recently. Please try again shortly.'], 429);
        }
        set_flash_message('error', 'Too many enquiries sent recently. Please try again shortly.');
        redirect_to($redirectTarget);
    }

    $name = trim((string) ($_POST['customer_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $serviceName = mb_substr(trim((string) ($_POST['service_name'] ?? '')), 0, 120);

    $errors = validate_input(
        ['customer_name' => $name, 'phone' => $phone, 'message' => $message],
        [
            'customer_name' => ['rule' => v::stringType()->length(2, 100), 'message' => 'Please enter your name.'],
            'phone' => ['rule' => v::stringType()->length(7, 25), 'message' => 'Please enter a valid phone number.'],
            'message' => ['rule' => v::stringType()->length(5, 1500), 'message' => 'Please include a short message.'],
        ]
    );

    if ($errors !== []) {
        if ($isJson) {
            json_response(['ok' => false, 'errors' => $errors], 422);
        }
        $_SESSION['biz_errors'] = $errors;
        $_SESSION['biz_old'] = compact('name', 'phone', 'message');
        redirect_to($redirectTarget);
    }

    $storedMessage = $serviceName !== '' ? '[' . $serviceName . '] ' . $message : $message;
    $stmt = $pdo->prepare(
        'INSERT INTO enquiries (business_id, customer_name, phone, message, source, status, created_at)
         VALUES (:business_id, :customer_name, :phone, :message, :source, :status, :created_at)'
    );
    $stmt->execute([
        ':business_id' => (int) $business['id'],
        ':customer_name' => $name,
        ':phone' => $phone,
        ':message' => $storedMessage,
        ':source' => $isJson ? 'business_modal' : 'business_contact',
        ':status' => 'new',
        ':created_at' => gmdate('c'),
    ]);

    // Only include page_url in the WhatsApp handoff if it matches this merchant's own URL prefix.
    $appUrl = rtrim((string) $settings['app_url'], '/');
    $expectedPrefix = $appUrl . '/' . $slug;
    $postedUrl = trim((string) ($_POST['page_url'] ?? ''));
    $safePageUrl = str_starts_with($postedUrl, $expectedPrefix) ? $postedUrl : $expectedPrefix;

    $waLines = ['Hello ' . (string) $business['name'] . ', I just sent an enquiry'];
    if ($serviceName !== '') {
        $waLines[0] .= ' about ' . $serviceName;
    }
    $waLines[0] .= '.';
    $waLines[] = '';
    $waLines[] = 'Name: ' . $name;
    $waLines[] = 'Phone: ' . $phone;
    $waLines[] = 'Details: ' . $message;
    $waLines[] = 'Page: ' . $safePageUrl;
    $waUrl = make_whatsapp_link((string) $business['whatsapp_number'], implode("\n", $waLines));

    if ($isJson) {
        json_response([
            'ok' => true,
            'message' => 'Enquiry saved. Continue the conversation on WhatsApp whenever you are ready.',
            'whatsapp_url' => $waUrl,
        ]);
    }

    $_SESSION['biz_wa_url'] = $waUrl;
    set_flash_message('success', 'Your enquiry has been sent to ' . (string) $business['name'] . '.');
    redirect_to($redirectTarget);
};
