<?php
declare(strict_types=1);

/**
 * Purpose: Discard a pending AI draft and remove unattached temp image files at POST /dashboard/ai/drafts/discard.
 * Inputs: $_POST (id, csrf_token).
 * Outputs: Marks draft discarded (scoped by business_id) and redirects to /dashboard/ai/drafts.
 * Security notes: Guarded by require_merchant, CSRF, ownership check (404), basename confinement inside ai_tmp/.
 * Uses: require_merchant, verify_post_csrf, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $businessId = (int) $business['id'];
    $draftId = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT id, images_json FROM ai_drafts WHERE id = :id AND business_id = :bid AND status = 'pending' LIMIT 1");
    $stmt->execute([':id' => $draftId, ':bid' => $businessId]);
    $draft = $stmt->fetch();

    if (!is_array($draft)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Draft not found']);
        return;
    }

    $tmpDir = realpath((string) $settings['paths']['uploads'] . '/ai_tmp');
    $imgs = json_decode((string) $draft['images_json'], true);
    if ($tmpDir !== false && is_array($imgs)) {
        foreach ($imgs as $rel) {
            $path = realpath($tmpDir . DIRECTORY_SEPARATOR . basename((string) $rel));
            if ($path !== false && str_starts_with($path, $tmpDir . DIRECTORY_SEPARATOR) && is_file($path)) {
                @unlink($path);
            }
        }
    }

    $pdo->prepare("UPDATE ai_drafts SET status = 'discarded', updated_at = :now WHERE id = :id AND business_id = :bid")
        ->execute([':now' => gmdate('c'), ':id' => $draftId, ':bid' => $businessId]);

    set_flash_message('success', 'Draft discarded.');
    redirect_to('/dashboard/ai/drafts');
};
