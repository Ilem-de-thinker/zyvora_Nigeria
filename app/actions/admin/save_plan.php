<?php
declare(strict_types=1);

/**
 * Purpose: Save edits to a subscription plan from modal at POST /admin/plans/save.
 * Inputs: $_POST (id, name, monthly_kobo, yearly_kobo, max_items, max_images, is_active, csrf_token).
 * Outputs: Updates plans row, records audit log, and redirects to /admin/plans.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); clamps numeric values to safe integer ranges.
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $planId = (int) ($_POST['id'] ?? 0);
    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 60);
    $monthlyRaw = trim((string) ($_POST['monthly_kobo'] ?? '0'));
    $yearlyRaw = trim((string) ($_POST['yearly_kobo'] ?? '0'));
    $maxItems = (int) ($_POST['max_items'] ?? 10);
    $maxImages = (int) ($_POST['max_images'] ?? 6);
    $isActive = !empty($_POST['is_active']) ? 1 : 0;

    if ($planId <= 0 || $name === '' || !ctype_digit($monthlyRaw) || !ctype_digit($yearlyRaw)) {
        set_flash_message('error', 'Enter a plan name and non-negative whole kobo prices.');
        redirect_to('/admin/plans');
    }

    $monthlyKobo = (int) $monthlyRaw;
    $yearlyKobo = (int) $yearlyRaw;
    $maxItems = max(1, min(10000, $maxItems));
    $maxImages = max(1, min(20, $maxImages));

    $stmt = $pdo->prepare('SELECT id, code FROM plans WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $planId]);
    $existing = $stmt->fetch();
    if (!is_array($existing)) {
        set_flash_message('error', 'Plan not found.');
        redirect_to('/admin/plans');
    }

    $pdo->prepare(
        'UPDATE plans
         SET name = :name, monthly_kobo = :monthly, yearly_kobo = :yearly,
             max_items = :max_items, max_images = :max_images, is_active = :active, updated_at = :now
         WHERE id = :id'
    )->execute([
        ':name' => $name,
        ':monthly' => $monthlyKobo,
        ':yearly' => $yearlyKobo,
        ':max_items' => $maxItems,
        ':max_images' => $maxImages,
        ':active' => $isActive,
        ':now' => gmdate('c'),
        ':id' => $planId,
    ]);

    write_audit_log($pdo, 'plan.updated', (int) $admin['id'], null, 'plan', $planId, [
        'code' => (string) $existing['code'],
        'name' => $name,
        'monthly_kobo' => $monthlyKobo,
        'yearly_kobo' => $yearlyKobo,
        'max_items' => $maxItems,
        'max_images' => $maxImages,
        'is_active' => $isActive,
    ]);

    set_flash_message('success', 'Plan updated.');
    redirect_to('/admin/plans');
};
