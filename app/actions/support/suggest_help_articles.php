<?php
declare(strict_types=1);

/**
 * Purpose: Return up to 5 matching published Help Centre articles while a merchant types a ticket subject.
 * Inputs: $_GET['q'] search string.
 * Outputs: JSON {articles: [{slug, title, summary}]}.
 * Security notes: Parameterized LIKE query; only published articles returned.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) {
        json_response(['articles' => []]);
    }

    $stmt = $pdo->prepare(
        'SELECT slug, title, summary FROM help_articles
         WHERE is_published = 1 AND (LOWER(title) LIKE :q OR LOWER(summary) LIKE :q2)
         LIMIT 5'
    );
    $stmt->execute([':q' => '%' . mb_strtolower($q) . '%', ':q2' => '%' . mb_strtolower($q) . '%']);
    json_response(['articles' => $stmt->fetchAll()]);
};
