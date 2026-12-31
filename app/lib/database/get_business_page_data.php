<?php
declare(strict_types=1);

/**
 * Purpose: Query services, portfolio items, editable copy JSON, and section toggles for Business pages.
 * Inputs: $pdo (PDO), $businessId (int), $business (array), optional filters/limits.
 * Outputs: Plain arrays for services, portfolio items, distinct categories, steps, testimonials, and toggles.
 * Security notes: Prepared statements scoped strictly by business_id; JSON decoded safely with strict shape checks.
 * Uses: services and portfolio_items tables.
 */

/**
 * Decode merchant section on/off toggles with all sections enabled by default.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<string, bool>
 */
function get_business_sections(array $business): array
{
    $defaults = [
        'services' => true,
        'portfolio' => true,
        'how_i_work' => true,
        'testimonials' => true,
        'about' => true,
        'enquiry' => true,
    ];
    $raw = (string) ($business['sections_json'] ?? '');
    if ($raw === '') {
        return $defaults;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }
    foreach (array_keys($defaults) as $key) {
        if (array_key_exists($key, $decoded)) {
            $defaults[$key] = (bool) $decoded[$key];
        }
    }
    return $defaults;
}

/**
 * Decode the 3-step "How I work" list from merchant JSON.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<int, array{title: string, note: string}>
 */
function get_business_steps(array $business): array
{
    $raw = (string) ($business['how_i_work_json'] ?? '');
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $steps = [];
    foreach (array_slice($decoded, 0, 3) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = trim((string) ($item['title'] ?? ''));
        $note = trim((string) ($item['note'] ?? ''));
        if ($title !== '') {
            $steps[] = ['title' => $title, 'note' => $note];
        }
    }
    return $steps;
}

/**
 * Decode merchant testimonials safely from JSON.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<int, array{quote: string, name: string, role: string}>
 */
function get_business_testimonials(array $business): array
{
    $raw = (string) ($business['testimonials_json'] ?? '');
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $out = [];
    foreach (array_slice($decoded, 0, 6) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $quote = trim((string) ($item['quote'] ?? ''));
        $name = trim((string) ($item['name'] ?? ''));
        $role = trim((string) ($item['role'] ?? ''));
        if ($quote !== '' && $name !== '') {
            $out[] = ['quote' => $quote, 'name' => $name, 'role' => $role];
        }
    }
    return $out;
}

/**
 * Fetch active services for a Business merchant, optionally filtered to featured items.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param bool $featuredOnly Limit to featured services when true.
 * @param int $limit Maximum rows to return.
 * @return array<int, array<string, mixed>>
 */
function get_business_services(PDO $pdo, int $businessId, bool $featuredOnly = false, int $limit = 50): array
{
    $sql = 'SELECT *
            FROM services
            WHERE business_id = :business_id AND is_active = 1 AND COALESCE(hidden_by_plan, 0) = 0';
    if ($featuredOnly) {
        $sql .= ' AND is_featured = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC LIMIT :limit';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':business_id', $businessId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Fetch a single active service by slug for one Business merchant.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param string $serviceSlug Service URL slug.
 * @return array<string, mixed>|null
 */
function get_business_service(PDO $pdo, int $businessId, string $serviceSlug): ?array
{
    $clean = strtolower(trim($serviceSlug));
    if ($clean === '' || $clean === 'array') {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT *
         FROM services
         WHERE business_id = :business_id AND (slug = :slug OR LOWER(slug) = LOWER(:slug2) OR (CAST(:id AS INTEGER) > 0 AND id = CAST(:id2 AS INTEGER))) AND is_active = 1 AND COALESCE(hidden_by_plan, 0) = 0
         LIMIT 1'
    );
    $stmt->execute([
        ':business_id' => $businessId,
        ':slug' => $clean,
        ':slug2' => $clean,
        ':id' => ctype_digit($clean) ? (int) $clean : 0,
        ':id2' => ctype_digit($clean) ? (int) $clean : 0,
    ]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

/**
 * Fetch portfolio items for a Business merchant with optional category filter and featured limit.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param string $category Optional exact category filter.
 * @param bool $featuredOnly Limit to featured items when true.
 * @param int $limit Maximum rows to return.
 * @return array<int, array<string, mixed>>
 */
function get_business_portfolio(PDO $pdo, int $businessId, string $category = '', bool $featuredOnly = false, int $limit = 60): array
{
    $sql = 'SELECT id, title, description, image_path, client_name, completed_on, category, is_featured
            FROM portfolio_items
            WHERE business_id = :business_id';
    $params = [':business_id' => $businessId];
    if ($featuredOnly) {
        $sql .= ' AND is_featured = 1';
    }
    if ($category !== '') {
        $sql .= ' AND category = :category';
        $params[':category'] = $category;
    }
    $sql .= ' ORDER BY sort_order ASC, id DESC LIMIT :limit';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Return distinct non-empty portfolio category labels for filter chips.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @return array<int, string>
 */
function get_portfolio_categories(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT category FROM portfolio_items
         WHERE business_id = :business_id AND category IS NOT NULL AND TRIM(category) != ''
         ORDER BY category ASC"
    );
    $stmt->execute([':business_id' => $businessId]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return is_array($rows) ? array_map('strval', $rows) : [];
}

/**
 * Format a service price using integer kobo or a polite quote label fallback.
 *
 * @param array<string, mixed> $service Service row.
 * @return string
 */
function format_service_price(array $service): string
{
    if ($service['price_kobo'] !== null && (int) $service['price_kobo'] > 0) {
        return 'From ' . format_naira((int) $service['price_kobo']);
    }
    $label = trim((string) ($service['price_label'] ?? ''));
    return $label !== '' ? $label : 'Ask for a quote';
}
