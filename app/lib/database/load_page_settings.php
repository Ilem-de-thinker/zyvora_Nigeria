<?php
declare(strict_types=1);

/**
 * Purpose: Load draft or published page_settings for a business, migrating legacy businesses columns losslessly on first read.
 * Inputs: $pdo (PDO), $business (array), $mode ('published'|'draft').
 * Outputs: Array with 'data', 'revision', 'updated_at', 'published_at'.
 * Security notes: Prepared statements scoped strictly by business_id; validates decoded JSON against allowlists.
 * Uses: page_settings table, build_default_page_settings, validate_page_settings.
 */

/**
 * Load a merchant's page_settings row, auto-creating it from existing businesses columns if absent.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param array<string, mixed> $business Owning businesses table row.
 * @param string $mode 'published' for public pages, 'draft' for editor/preview.
 * @return array{data: array<string, mixed>, revision: int, updated_at: string, published_at: string}
 */
function load_page_settings(PDO $pdo, array $business, string $mode = 'published'): array
{
    $businessId = (int) ($business['id'] ?? 0);
    $type = (string) ($business['type'] ?? 'store') === 'business' ? 'business' : 'store';

    $stmt = $pdo->prepare(
        'SELECT draft_json, published_json, revision, updated_at, published_at
         FROM page_settings
         WHERE business_id = :business_id
         LIMIT 1'
    );
    $stmt->execute([':business_id' => $businessId]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        $initial = build_default_page_settings($business);
        $json = (string) json_encode($initial, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $ins = $pdo->prepare(
            db_insert_ignore_keyword($pdo) . ' INTO page_settings (business_id, draft_json, published_json, revision, updated_at, published_at)
             VALUES (:business_id, :draft_json, :published_json, 1, :updated_at, :published_at)'
        );
        $ins->execute([
            ':business_id' => $businessId,
            ':draft_json' => $json,
            ':published_json' => $json,
            ':updated_at' => $now,
            ':published_at' => $now,
        ]);

        return ['data' => $initial, 'revision' => 1, 'updated_at' => $now, 'published_at' => $now];
    }

    $rawJson = $mode === 'draft' ? (string) $row['draft_json'] : (string) $row['published_json'];
    $decoded = json_decode($rawJson, true);
    $validated = validate_page_settings($decoded, $type, $business);

    return [
        'data' => $validated['data'],
        'revision' => max(1, (int) $row['revision']),
        'updated_at' => (string) $row['updated_at'],
        'published_at' => (string) $row['published_at'],
    ];
}

/**
 * Find one section entry by key from normalized page settings.
 *
 * @param array<string, mixed> $pageSettings Normalized page settings array.
 * @param string $sectionKey Section identifier.
 * @return array<string, mixed>|null
 */
function find_page_section(array $pageSettings, string $sectionKey): ?array
{
    $sections = is_array($pageSettings['sections'] ?? null) ? $pageSettings['sections'] : [];
    foreach ($sections as $section) {
        if (is_array($section) && ($section['key'] ?? '') === $sectionKey) {
            return $section;
        }
    }
    return null;
}
