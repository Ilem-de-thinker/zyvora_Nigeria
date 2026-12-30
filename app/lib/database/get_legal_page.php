<?php
declare(strict_types=1);

/**
 * Purpose: Fetch an editable legal page record (terms, privacy, refund) from SQLite.
 * Inputs: $pdo (PDO), $slug (string).
 * Outputs: Associative array ['slug', 'title', 'content', 'updated_at'] or null if not yet edited.
 * Security notes: Uses prepared statements; views must escape content when rendering.
 * Uses: legal_pages table.
 */

/**
 * Return a database-backed legal page row or null so the view can fall back to default copy.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $slug Legal page slug ('terms', 'privacy', or 'refund').
 * @return array{slug: string, title: string, content: string, updated_at: string}|null
 */
function get_legal_page(PDO $pdo, string $slug): ?array
{
    $allowed = ['terms', 'privacy', 'refund'];
    if (!in_array($slug, $allowed, true)) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT slug, title, content, updated_at FROM legal_pages WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'slug' => (string) $row['slug'],
        'title' => (string) $row['title'],
        'content' => (string) $row['content'],
        'updated_at' => (string) $row['updated_at'],
    ];
}
