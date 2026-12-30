<?php
declare(strict_types=1);

/**
 * Purpose: Calm, spacious merchant dashboard layout using platform.css only (never storefront.css).
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $csrfToken, $flashes, section('content').
 * Outputs: Full HTML5 document with desktop sidebar, top bar, mobile bottom tab bar + offcanvas, and shared delete confirm modal.
 * Security notes: Escapes all dynamic text; logout uses POST + CSRF token.
 * Uses: platform.css, bootstrap.bundle.min.js, modals.js, image_resize.js, dashboard.js, partials/dashboard_modal.php.
 */

$isStore = (string) ($business['type'] ?? 'store') === 'store';
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'My Business');
$active = (string) ($activeSection ?? 'overview');
$navItems = [
    ['key' => 'overview', 'label' => 'Overview', 'href' => '/dashboard', 'icon' => 'bi-grid'],
    $isStore
        ? ['key' => 'products', 'label' => 'Products', 'href' => '/dashboard/products', 'icon' => 'bi-box-seam']
        : ['key' => 'services', 'label' => 'Services', 'href' => '/dashboard/services', 'icon' => 'bi-briefcase'],
    ['key' => 'categories', 'label' => 'Categories', 'href' => '/dashboard/categories', 'icon' => 'bi-tags'],
];
if (!$isStore) {
    $navItems[] = ['key' => 'portfolio', 'label' => 'Portfolio', 'href' => '/dashboard/portfolio', 'icon' => 'bi-images'];
}
if ($isStore) {
    $navItems[] = ['key' => 'orders', 'label' => 'Orders', 'href' => '/dashboard/orders', 'icon' => 'bi-bag-check'];
    $navItems[] = ['key' => 'delivery', 'label' => 'Delivery & policies', 'href' => '/dashboard/delivery', 'icon' => 'bi-truck'];
    $navItems[] = ['key' => 'payouts', 'label' => 'Payouts', 'href' => '/dashboard/payouts', 'icon' => 'bi-bank'];
}
$navItems[] = ['key' => 'enquiries', 'label' => 'Enquiries', 'href' => '/dashboard/enquiries', 'icon' => 'bi-envelope'];
$navItems[] = ['key' => 'customer-support', 'label' => 'Customer support', 'href' => '/dashboard/customer-support', 'icon' => 'bi-chat-dots'];
$navItems[] = ['key' => 'page-editor', 'label' => 'Page editor', 'href' => '/dashboard/page', 'icon' => 'bi-palette'];
$navItems[] = ['key' => 'content', 'label' => 'Content', 'href' => '/dashboard/content', 'icon' => 'bi-journal-text'];
$navItems[] = ['key' => 'wording', 'label' => 'Store wording', 'href' => '/dashboard/wording', 'icon' => 'bi-chat-square-text'];
$navItems[] = ['key' => 'verification', 'label' => 'Verification', 'href' => '/dashboard/verification', 'icon' => 'bi-shield-check'];
$navItems[] = ['key' => 'billing', 'label' => 'Billing', 'href' => '/dashboard/billing', 'icon' => 'bi-credit-card'];
$navItems[] = ['key' => 'support', 'label' => 'Help & support', 'href' => '/dashboard/support', 'icon' => 'bi-life-preserver'];
$navItems[] = ['key' => 'settings', 'label' => 'Settings', 'href' => '/dashboard/settings', 'icon' => 'bi-gear'];
$itemsHref = $isStore ? '/dashboard/products' : '/dashboard/services';
$itemsLabel = $isStore ? 'Products' : 'Services';
$itemsKey = $isStore ? 'products' : 'services';
$itemsIcon = $isStore ? 'bi-box-seam' : 'bi-briefcase';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc((string) ($pageTitle ?? 'Dashboard — Zyvora NG')) ?></title>
    <meta name="theme-color" content="#1b3d33">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= $this->esc((string) ($appName ?? 'Zyvora NG')) ?>">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/platform.css">
</head>
<body class="mp-body" data-csrf-token="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
<div class="mp-dash-shell">
    <aside class="mp-dash-sidebar" aria-label="Dashboard navigation">
        <a href="/dashboard" class="mp-brand text-decoration-none d-inline-flex align-items-center px-2 mb-3">
            <img
                src="/assets/img/zyvora-nigeria-logo-light.png"
                alt="<?= $this->esc((string) ($appName ?? 'Zyvora Nigeria')) ?>"
                class="mp-brand-logo mp-brand-logo-sidebar"
                width="142"
                height="38"
                referrerpolicy="no-referrer"
            >
        </a>
        <div class="px-2 mb-3">
            <span class="mp-badge"><?= $isStore ? 'Store' : 'Business' ?></span>
        </div>
        <nav class="d-flex flex-column gap-1 flex-grow-1">
            <?php foreach ($navItems as $item): ?>
                <a class="mp-dash-nav-item<?= $active === $item['key'] ? ' is-active' : '' ?>" href="<?= $this->esc($item['href']) ?>">
                    <i class="bi <?= $this->esc($item['icon']) ?> me-2" aria-hidden="true"></i><span><?= $this->esc($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <button type="button" class="mp-dash-nav-item w-100 border-0 bg-transparent text-start mt-2" data-pwa-install hidden><i class="bi bi-download me-2" aria-hidden="true"></i>Install app</button>
        <form method="post" action="/logout" class="pt-3 border-top mt-3">
            <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
            <button type="submit" class="mp-dash-nav-item w-100 border-0 bg-transparent text-start"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out</button>
        </form>
    </aside>

    <div class="mp-dash-main">
        <header class="mp-dash-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="fw-semibold text-truncate"><?= $this->esc($bizName) ?></span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a class="btn mp-btn-outline btn-sm" href="/<?= $this->esc($slug) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>View live store</a>
                <div class="dropdown">
                    <button class="btn mp-btn-outline btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Account
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-muted"><?= $this->esc((string) ($user['email'] ?? '')) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/dashboard/settings"><i class="bi bi-gear me-2" aria-hidden="true"></i>Settings</a></li>
                        <li><a class="dropdown-item" href="/dashboard/billing"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Billing</a></li>
                        <li>
                            <form method="post" action="/logout">
                                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <?php $showAiUi = !empty($aiEnabled) || trim((string) ($_ENV['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?: '')) !== ''; ?>
        <?php if ($showAiUi): ?>
            <div id="mp-ai-status-bar" class="d-none border-bottom px-3 px-md-4 py-2" style="background:var(--mp-accent-soft);" aria-live="polite"></div>
        <?php endif; ?>

        <main class="mp-dash-content">
            <?php if (isset($user['email_verified_at']) && $user['email_verified_at'] === null && (string) ($user['role'] ?? '') === 'merchant'): ?>
                <div class="alert alert-info d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4" role="status">
                    <div>
                        <i class="bi bi-envelope-check me-1" aria-hidden="true"></i><strong>Confirm your email address.</strong> Your store is live, and verifying <strong><?= $this->esc((string) ($user['email'] ?? '')) ?></strong> keeps your account and order alerts protected.
                    </div>
                    <form method="post" action="/dashboard/verify-email/resend" class="flex-shrink-0">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
                        <button type="submit" class="btn btn-sm btn-dark">Resend link</button>
                    </form>
                </div>
            <?php endif; ?>
            <?php
            $subInfo = is_array($business['_subscription'] ?? null) ? $business['_subscription'] : null;
            if ($subInfo !== null && !empty($subInfo['show_renewal_banner'])):
                $isGrace = ($subInfo['status'] ?? '') === 'grace';
                $graceDate = !empty($subInfo['grace_ends_at']) ? substr((string) $subInfo['grace_ends_at'], 0, 10) : '';
            ?>
                <div class="alert alert-warning d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4" role="status">
                    <div>
                        <?php if ($isGrace): ?>
                            <strong>Plan renewal due.</strong> Your page stays live during your grace period<?= $graceDate !== '' ? ' until ' . $this->esc($graceDate) : '' ?>.
                        <?php else: ?>
                            <strong>Moved to Starter plan.</strong> Your page is still live! Extra products or features above Starter limits are safely hidden until you renew.
                        <?php endif; ?>
                    </div>
                    <a href="/dashboard/billing" class="btn btn-sm btn-dark flex-shrink-0">Renew plan</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashes) && is_array($flashes)): ?>
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $alertClass = match ((string) ($flash['type'] ?? 'info')) {
                        'success' => 'alert-success',
                        'error' => 'alert-danger',
                        'warning' => 'alert-warning',
                        default => 'alert-info',
                    };
                    ?>
                    <div class="alert <?= $alertClass ?> alert-dismissible fade show mb-4" role="alert">
                        <?= $this->esc((string) ($flash['message'] ?? '')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?= $this->section('content') ?>
        </main>
    </div>
</div>

<!-- Mobile Bottom Tab Bar -->
<nav class="mp-dash-bottom" aria-label="Mobile dashboard tabs">
    <a class="mp-dash-tab<?= $active === 'overview' ? ' is-active' : '' ?>" href="/dashboard"><i class="bi bi-house d-block" aria-hidden="true"></i>Home</a>
    <a class="mp-dash-tab<?= $active === $itemsKey ? ' is-active' : '' ?>" href="<?= $this->esc($itemsHref) ?>"><i class="bi <?= $this->esc($itemsIcon) ?> d-block" aria-hidden="true"></i><?= $this->esc($itemsLabel) ?></a>
    <a class="mp-dash-tab<?= $active === 'enquiries' ? ' is-active' : '' ?>" href="/dashboard/enquiries"><i class="bi bi-envelope d-block" aria-hidden="true"></i>Inbox</a>
    <a class="mp-dash-tab<?= $active === 'page-editor' ? ' is-active' : '' ?>" href="/dashboard/page"><i class="bi bi-palette d-block" aria-hidden="true"></i>Page editor</a>
    <button type="button" class="mp-dash-tab" data-bs-toggle="offcanvas" data-bs-target="#mpDashMenu" aria-controls="mpDashMenu"><i class="bi bi-list d-block" aria-hidden="true"></i>Menu</button>
</nav>

<!-- Mobile Offcanvas Drawer -->
<div class="offcanvas offcanvas-end mp-offcanvas" tabindex="-1" id="mpDashMenu" aria-labelledby="mpDashMenuLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="h5 mb-0" id="mpDashMenuLabel"><?= $this->esc($bizName) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-1">
        <?php foreach ($navItems as $item): ?>
            <a class="mp-dash-nav-item<?= $active === $item['key'] ? ' is-active' : '' ?>" href="<?= $this->esc($item['href']) ?>"><i class="bi <?= $this->esc($item['icon']) ?> me-2" aria-hidden="true"></i><?= $this->esc($item['label']) ?></a>
        <?php endforeach; ?>
        <button type="button" class="mp-dash-nav-item w-100 border-0 bg-transparent text-start mt-2" data-pwa-install hidden><i class="bi bi-download me-2" aria-hidden="true"></i>Install app</button>
        <form method="post" action="/logout" class="mt-auto pt-3 border-top">
            <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
            <button type="submit" class="mp-dash-nav-item w-100 border-0 bg-transparent text-start text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out</button>
        </form>
    </div>
</div>

<!-- Shared Stacked Delete Confirmation Modal -->
<?php
ob_start();
?>
<form id="mp-confirm-delete-form" method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
    <input type="hidden" name="id" id="mp-confirm-delete-id" value="">
    <p id="mp-confirm-delete-msg" class="text-muted mb-4">This item will be permanently removed.</p>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn btn-danger btn-sm px-3">Delete</button>
    </div>
</form>
<?php
$confirmBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-confirm-delete',
    'title' => 'Confirm delete',
    'size' => 'sm',
    'bodyHtml' => $confirmBody,
]);
?>

<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="/assets/js/modals.js"></script>
<script src="/assets/js/image_resize.js"></script>
<script src="/assets/js/dashboard.js"></script>
<script src="/assets/js/support.js"></script>
<?php if ($showAiUi): ?>
    <script src="/assets/js/ai_jobs.js"></script>
<?php endif; ?>
<script src="/assets/js/pwa.js" defer></script>
</body>
</html>
