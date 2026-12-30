<?php
declare(strict_types=1);

/**
 * Purpose: Render the admin overview dashboard at GET /admin.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Displays merchants count, active subscriptions, monthly revenue in Naira, new signups, pending KYC, and unread messages.
 * Security notes: Protected by require_admin(); read-only aggregate SQL queries.
 * Uses: require_admin, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $totalMerchants = (int) $pdo->query('SELECT COUNT(*) FROM businesses')->fetchColumn();
    $activeMerchants = (int) $pdo->query("SELECT COUNT(*) FROM businesses WHERE status = 'active'")->fetchColumn();
    $activeSubsStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND (ends_at IS NULL OR ends_at >= :now)"
    );
    $now = gmdate('c');
    $activeSubsStmt->execute([':now' => $now]);
    $activeSubscriptions = (int) $activeSubsStmt->fetchColumn();

    // Estimate monthly recurring revenue strictly in integer kobo (yearly / 12 using intdiv).
    $revStmt = $pdo->prepare(
        "SELECT billing_cycle, amount_kobo FROM subscriptions
         WHERE status = 'active' AND (ends_at IS NULL OR ends_at >= :now)"
    );
    $revStmt->execute([':now' => $now]);
    $monthlyRevenueKobo = 0;
    foreach ($revStmt->fetchAll() ?: [] as $row) {
        $amount = (int) $row['amount_kobo'];
        $monthlyRevenueKobo += (string) $row['billing_cycle'] === 'yearly' ? intdiv($amount, 12) : $amount;
    }

    $since30 = gmdate('c', time() - 30 * 86400);
    $signupStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'merchant' AND created_at >= :since");
    $signupStmt->execute([':since' => $since30]);
    $newSignups = (int) $signupStmt->fetchColumn();

    $pendingKyc = (int) $pdo->query("SELECT COUNT(*) FROM kyc_submissions WHERE status = 'pending'")->fetchColumn();
    $unreadMessages = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();

    $recentMerchants = $pdo->query(
        'SELECT b.id, b.name, b.slug, b.type, b.status, b.created_at, u.email
         FROM businesses b
         INNER JOIN users u ON u.id = b.user_id
         ORDER BY b.id DESC
         LIMIT 6'
    )->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/overview', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Admin overview — Zyvora NG',
        'activeSection' => 'overview',
        'admin' => $admin,
        'totalMerchants' => $totalMerchants,
        'activeMerchants' => $activeMerchants,
        'activeSubscriptions' => $activeSubscriptions,
        'monthlyRevenueDisplay' => $monthlyRevenueKobo === 0 ? '₦0' : format_naira($monthlyRevenueKobo),
        'newSignups' => $newSignups,
        'pendingKyc' => $pendingKyc,
        'unreadMessages' => $unreadMessages,
        'recentMerchants' => $recentMerchants,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
