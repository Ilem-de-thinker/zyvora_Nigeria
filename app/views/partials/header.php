<?php
declare(strict_types=1);

/**
 * Purpose: Reusable platform header navbar with desktop links and mobile Bootstrap Offcanvas drawer.
 * Inputs: $appName (string), $isSignedIn (bool), $layoutCsrf (string), optional $activeNav (string).
 * Outputs: Sticky top navigation bar and offcanvas menu HTML.
 * Security notes: Escapes all labels with $this->esc(); sign-out uses POST + CSRF token.
 * Uses: public/assets/css/platform.css, Bootstrap Offcanvas JS.
 */

$navItems = [
    ['path' => '/explore', 'label' => 'Explore', 'key' => 'explore'],
    ['path' => '/features', 'label' => 'Features', 'key' => 'features'],
    ['path' => '/how-it-works', 'label' => 'How it works', 'key' => 'how'],
    ['path' => '/examples', 'label' => 'Examples', 'key' => 'examples'],
    ['path' => '/pricing', 'label' => 'Pricing', 'key' => 'pricing'],
    ['path' => '/about', 'label' => 'About', 'key' => 'about'],
];
$currentNav = (string) ($activeNav ?? '');
?>
<header class="mp-navbar border-bottom">
    <nav class="navbar navbar-expand-lg py-2" aria-label="Primary navigation">
        <div class="container">
            <a class="navbar-brand mp-brand d-inline-flex align-items-center me-4" href="/">
                <img
                    src="/assets/img/zyvora-nigeria-logo-light.png"
                    alt="<?= $this->esc($appName ?? 'Zyvora Nigeria') ?>"
                    class="mp-brand-logo"
                    width="135"
                    height="36"
                    referrerpolicy="no-referrer"
                >
            </a>

            <button
                class="navbar-toggler border-0 shadow-none"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#mpMobileMenu"
                aria-controls="mpMobileMenu"
                aria-label="Open menu"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse d-none d-lg-flex">
                <ul class="navbar-nav me-auto gap-lg-3">
                    <?php foreach ($navItems as $item): ?>
                        <li class="nav-item">
                            <a
                                class="nav-link mp-nav-link px-0<?= $currentNav === $item['key'] ? ' is-active' : '' ?>"
                                href="<?= $this->esc($item['path']) ?>"
                            ><?= $this->esc($item['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn mp-btn-outline btn-sm px-2 py-2" data-pwa-install hidden>
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Install app
                    </button>
                    <?php if (!empty($isSignedIn)): ?>
                        <a class="mp-nav-link" href="/dashboard">Dashboard</a>
                        <form method="post" action="/logout" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= $this->esc($layoutCsrf ?? '') ?>">
                            <button type="submit" class="btn btn-link mp-nav-link p-0 border-0 align-baseline">Sign out</button>
                        </form>
                    <?php else: ?>
                        <a class="mp-nav-link" href="/login">Sign in</a>
                        <a class="btn mp-btn-primary btn-sm px-3 py-2" href="/register">Create your page</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>

<div class="offcanvas offcanvas-end mp-offcanvas" tabindex="-1" id="mpMobileMenu" aria-labelledby="mpMobileMenuLabel">
    <div class="offcanvas-header border-bottom">
        <span class="mp-brand d-inline-flex align-items-center" id="mpMobileMenuLabel">
            <img
                src="/assets/img/zyvora-nigeria-logo-light.png"
                alt="<?= $this->esc($appName ?? 'Zyvora Nigeria') ?>"
                class="mp-brand-logo mp-brand-logo-sm"
                width="120"
                height="32"
                referrerpolicy="no-referrer"
            >
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between py-4">
        <ul class="navbar-nav gap-2">
            <?php foreach ($navItems as $item): ?>
                <li class="nav-item">
                    <a class="nav-link fs-5 mp-nav-link<?= $currentNav === $item['key'] ? ' is-active' : '' ?>" href="<?= $this->esc($item['path']) ?>">
                        <?= $this->esc($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <li class="nav-item"><a class="nav-link fs-5 mp-nav-link" href="/faq">FAQ</a></li>
            <li class="nav-item"><a class="nav-link fs-5 mp-nav-link" href="/contact">Contact</a></li>
        </ul>
        <div class="d-grid gap-2 pt-4 border-top">
            <button type="button" class="btn mp-btn-outline w-100" data-pwa-install hidden>
                <i class="bi bi-download me-1" aria-hidden="true"></i>Install Zyvora app
            </button>
            <?php if (!empty($isSignedIn)): ?>
                <a class="btn mp-btn-primary" href="/dashboard">Go to Dashboard</a>
                <form method="post" action="/logout">
                    <input type="hidden" name="csrf_token" value="<?= $this->esc($layoutCsrf ?? '') ?>">
                    <button type="submit" class="btn mp-btn-outline w-100">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn mp-btn-primary" href="/register">Create your page</a>
                <a class="btn mp-btn-outline" href="/login">Sign in</a>
            <?php endif; ?>
        </div>
    </div>
</div>
