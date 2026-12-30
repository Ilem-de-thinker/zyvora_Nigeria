<?php
declare(strict_types=1);

/**
 * Purpose: Fetch the authenticated merchant's full business record by user_id.
 * Inputs: $pdo (PDO), $userId (int).
 * Outputs: Associative business row or null if onboarding has not finished yet.
 * Security notes: Uses a prepared statement scoped strictly to the logged-in user_id.
 * Uses: businesses table.
 */

/**
 * Return the first business owned by the specified user ID, or null if none exists.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $userId Authenticated user ID.
 * @return array<string, mixed>|null
 */
function get_user_business(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, user_id, type, slug, name, category, whatsapp_number, brand_color,
                font_choice, bg_tone, logo_path, cover_path, announcement_text,
                hero_headline, tagline, about_text, delivery_note, payment_note,
                contact_email, address_text, instagram_url, tiktok_url, facebook_url,
                whatsapp_clicks, how_i_work_json, testimonials_json, sections_json,
                footer_note, status, created_at, updated_at
         FROM businesses
         WHERE user_id = :user_id
         ORDER BY id ASC
         LIMIT 1'
    );
    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}
