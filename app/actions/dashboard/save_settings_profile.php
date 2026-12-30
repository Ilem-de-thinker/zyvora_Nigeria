<?php
declare(strict_types=1);

/**
 * Purpose: Update business details, WhatsApp number, contact details, and social links at POST /dashboard/settings/profile.
 * Inputs: $_POST fields + csrf_token.
 * Outputs: Updates businesses row scoped to business_id and redirects to /dashboard/settings.
 * Security notes: CSRF check, Nigerian phone normalisation, URL scheme allowlist (http/https only).
 * Uses: require_merchant, verify_post_csrf, normalize_ng_phone, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
    $category = mb_substr(trim((string) ($_POST['category'] ?? '')), 0, 80);
    $rawWa = trim((string) ($_POST['whatsapp_number'] ?? ''));
    $phone = '';
    if ($rawWa !== '') {
        $norm = normalize_ng_phone($rawWa);
        if ($norm === null) {
            set_flash_message('error', 'Please enter a valid Nigerian WhatsApp number, or leave it blank.');
            redirect_to('/dashboard/settings');
        }
        $phone = $norm;
    }
    if (mb_strlen($name) < 2) {
        set_flash_message('error', 'Please enter a valid business name.');
        redirect_to('/dashboard/settings');
    }

    $cleanUrl = static function (string $raw): ?string {
        $val = trim($raw);
        if ($val === '') {
            return null;
        }
        $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) && filter_var($val, FILTER_VALIDATE_URL) !== false
            ? mb_substr($val, 0, 240)
            : null;
    };

    $isOnlineOnly = ((string) ($_POST['is_online_only'] ?? '0')) === '1' ? 1 : 0;
    $locations = [];
    if (array_key_exists('locations_json', $_POST)) {
        $rawLocs = json_decode((string) $_POST['locations_json'], true);
        if (is_array($rawLocs)) {
            foreach (array_slice($rawLocs, 0, 20) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $label = mb_substr(trim((string) ($row['label'] ?? '')), 0, 80);
                $address = mb_substr(trim((string) ($row['address'] ?? '')), 0, 260);
                $hours = mb_substr(trim((string) ($row['hours'] ?? '')), 0, 120);
                $locPhone = mb_substr(trim((string) ($row['phone'] ?? '')), 0, 60);
                $mapUrl = $cleanUrl((string) ($row['map_url'] ?? '')) ?? '';
                if ($label === '' && $address === '') {
                    continue;
                }
                $locations[] = [
                    'label' => $label,
                    'address' => $address,
                    'hours' => $hours,
                    'phone' => $locPhone,
                    'map_url' => $mapUrl,
                ];
            }
        }
    } elseif (array_key_exists('address_text', $_POST)) {
        $fallbackAddr = mb_substr(trim((string) $_POST['address_text']), 0, 260);
        if ($fallbackAddr !== '') {
            $locations[] = ['label' => '', 'address' => $fallbackAddr, 'hours' => '', 'phone' => '', 'map_url' => ''];
        }
    }

    $serviceAreasText = mb_substr(trim((string) ($_POST['service_areas_text'] ?? '')), 0, 600);
    $primaryAddress = ($isOnlineOnly === 1 || $locations === [])
        ? null
        : (trim((string) ($locations[0]['address'] ?? '')) !== '' ? mb_substr(trim((string) $locations[0]['address']), 0, 220) : null);

    $email = trim((string) ($_POST['contact_email'] ?? ''));
    $safeEmail = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) ? strtolower($email) : null;

    $pdo->prepare(
        'UPDATE businesses
         SET name = :name, category = :cat, whatsapp_number = :wa, contact_email = :email,
             is_online_only = :online, locations_json = :locs, service_areas_text = :areas,
             address_text = :addr, instagram_url = :ig, tiktok_url = :tt, facebook_url = :fb,
             updated_at = :now
         WHERE id = :bid'
    )->execute([
        ':name' => $name, ':cat' => $category !== '' ? $category : null, ':wa' => $phone,
        ':email' => $safeEmail,
        ':online' => $isOnlineOnly,
        ':locs' => (string) json_encode($locations, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ':areas' => $serviceAreasText,
        ':addr' => $primaryAddress,
        ':ig' => $cleanUrl((string) ($_POST['instagram_url'] ?? '')),
        ':tt' => $cleanUrl((string) ($_POST['tiktok_url'] ?? '')),
        ':fb' => $cleanUrl((string) ($_POST['facebook_url'] ?? '')),
        ':now' => gmdate('c'), ':bid' => (int) $business['id'],
    ]);

    set_flash_message('success', 'Business settings updated.');
    redirect_to('/dashboard/settings');
};
