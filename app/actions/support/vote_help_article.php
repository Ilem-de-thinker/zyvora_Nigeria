<?php
declare(strict_types=1);

/**
 * Purpose: Record "Was this helpful?" vote for a Help Centre article at POST /help/vote.
 * Inputs: $_POST (csrf_token, article_id, helpful=1|0).
 * Outputs: JSON or redirect back to article with updated vote count.
 * Security notes: CSRF check, rate-limited, deduplicates vote per session/IP key via UNIQUE(article_id, voter_key).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'help_vote', $ip, 30, 3600)) {
        set_flash_message('error', 'Too many votes submitted right now.');
        redirect_to('/help');
    }

    $articleId = (int) ($_POST['article_id'] ?? 0);
    $isHelpful = (int) ($_POST['helpful'] ?? 1) === 1 ? 1 : 0;
    $voterKey = hash('sha256', (session_id() ?: $ip) . '|help-vote');

    $aStmt = $pdo->prepare('SELECT slug FROM help_articles WHERE id = :id AND is_published = 1 LIMIT 1');
    $aStmt->execute([':id' => $articleId]);
    $slug = (string) $aStmt->fetchColumn();
    if ($slug === '') {
        redirect_to('/help');
    }

    $ins = $pdo->prepare(db_insert_ignore_keyword($pdo) . ' INTO help_article_votes (article_id, voter_key, is_helpful, created_at) VALUES (:aid, :vk, :h, :now)');
    $ins->execute([':aid' => $articleId, ':vk' => $voterKey, ':h' => $isHelpful, ':now' => gmdate('c')]);
    if ($ins->rowCount() > 0) {
        $col = $isHelpful === 1 ? 'helpful_yes' : 'helpful_no';
        $pdo->prepare("UPDATE help_articles SET {$col} = {$col} + 1 WHERE id = :id")->execute([':id' => $articleId]);
    }

    set_flash_message('success', 'Thanks for the feedback.');
    redirect_to('/help?article=' . rawurlencode($slug));
};
