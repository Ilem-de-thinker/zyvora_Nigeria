<?php
declare(strict_types=1);

/**
 * Purpose: Calm, spacious Admin panel layout using platform.css only (never storefront.css).
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $csrfToken, $flashes, section('content').
 * Outputs: Full HTML5 document with desktop sidebar, top bar, mobile bottom tab bar + offcanvas, and modal scripts.
 * Security notes: Escapes all dynamic text; logout uses POST + CSRF token.
 * Uses: platform.css, bootstrap.bundle.min.js, modals.js, admin.js.
 */

$active = (string) ($activeSection ?? 'overview');
$navItems = [
    ['key' => 'overview', 'label' => 'Overview', 'href' => '/admin', 'icon' => 'bi-speedometer2'],
    ['key' => 'merchants', 'label' => 'Merchants', 'href' => '/admin/merchants', 'icon' => 'bi-shop'],
    ['key' => 'transactions', 'label' => 'Transactions', 'href' => '/admin/transactions', 'icon' => 'bi-receipt'],
    ['key' => 'fees', 'label' => 'Payment fees', 'href' => '/admin/fees', 'icon' => 'bi-percent'],
    ['key' => 'kyc', 'label' => 'KYC review', 'href' => '/admin/kyc', 'icon' => 'bi-patch-check'],
    ['key' => 'support', 'label' => 'Support hub', 'href' => '/admin/support', 'icon' => 'bi-life-preserver'],
    ['key' => 'reports', 'label' => 'Store reports', 'href' => '/admin/reports', 'icon' => 'bi-flag'],
    ['key' => 'plans', 'label' => 'Plans', 'href' => '/admin/plans', 'icon' => 'bi-layers'],
    ['key' => 'messages', 'label' => 'Messages', 'href' => '/admin/messages', 'icon' => 'bi-envelope'],
    ['key' => 'legal', 'label' => 'Legal pages', 'href' => '/admin/legal', 'icon' => 'bi-file-text'],
    ['key' => 'security', 'label' => 'Security (2FA)', 'href' => '/admin/security', 'icon' => 'bi-shield-lock'],
    ['key' => 'health', 'label' => 'Platform health', 'href' => '/admin/health', 'icon' => 'bi-activity'],
    ['key' => 'audit', 'label' => 'Audit log', 'href' => '/admin/audit-log', 'icon' => 'bi-clock-history'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc((string) ($pageTitle ?? 'Admin — Zyvora NG')) ?></title>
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
    <aside class="mp-dash-sidebar" aria-label="Admin navigation">
        <a href="/admin" class="mp-brand text-decoration-none d-inline-flex align-items-center px-2 mb-3">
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
            <span class="mp-badge">Admin</span>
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
                <span class="fw-semibold text-truncate">Platform administration</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a class="btn mp-btn-outline btn-sm" href="/explore" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>View directory</a>
                <div class="dropdown">
                    <button class="btn mp-btn-outline btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i><?= $this->esc((string) ($admin['name'] ?? 'Admin')) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-muted"><?= $this->esc((string) ($admin['email'] ?? '')) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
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

        <main class="mp-dash-content">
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
<nav class="mp-dash-bottom" aria-label="Mobile admin tabs">
    <a class="mp-dash-tab<?= $active === 'overview' ? ' is-active' : '' ?>" href="/admin"><i class="bi bi-speedometer2 d-block" aria-hidden="true"></i>Home</a>
    <a class="mp-dash-tab<?= $active === 'merchants' ? ' is-active' : '' ?>" href="/admin/merchants"><i class="bi bi-shop d-block" aria-hidden="true"></i>Merchants</a>
    <a class="mp-dash-tab<?= $active === 'kyc' ? ' is-active' : '' ?>" href="/admin/kyc"><i class="bi bi-patch-check d-block" aria-hidden="true"></i>KYC</a>
    <a class="mp-dash-tab<?= $active === 'messages' ? ' is-active' : '' ?>" href="/admin/messages"><i class="bi bi-envelope d-block" aria-hidden="true"></i>Inbox</a>
    <button type="button" class="mp-dash-tab" data-bs-toggle="offcanvas" data-bs-target="#mpAdminMenu" aria-controls="mpAdminMenu"><i class="bi bi-list d-block" aria-hidden="true"></i>Menu</button>
</nav>

<!-- Mobile Offcanvas Drawer -->
<div class="offcanvas offcanvas-end mp-offcanvas" tabindex="-1" id="mpAdminMenu" aria-labelledby="mpAdminMenuLabel">
    <div class="offcanvas-header border-bottom">
        <h2 class="h5 mb-0" id="mpAdminMenuLabel">Admin menu</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-1">
        <?php foreach ($navItems as $item): ?>
            <a class="mp-dash-nav-item<?= $active === $item['key'] ? ' is-active' : '' ?>" href="<?= $this->esc($item['href']) ?>"><i class="bi <?= $this->esc($item['icon']) ?> me-2" aria-hidden="true"></i><?= $this->esc($item['label']) ?></a>
        <?php endforeach; ?>
        <form method="post" action="/logout" class="mt-auto pt-3 border-top">
            <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
            <button type="submit" class="mp-dash-nav-item w-100 border-0 bg-transparent text-start text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out</button>
        </form>
    </div>
</div>

<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="/assets/js/modals.js"></script>
<script src="/assets/js/admin.js"></script>
<script src="/assets/js/pwa.js" defer></script>
</body>
</html>
