<?php
declare(strict_types=1);

/**
 * Purpose: Render the shared storefront/business header navigation section (variant a) with clean 3-zone balance.
 * Inputs: $business, $categories, $activePage, $canonicalUrl, $pageSettings, $isPreview.
 * Outputs: Sticky header HTML with brand mark, links, Search toggle, Help me buy trigger, and WhatsApp/Basket CTA.
 * Security notes: All text and URLs escaped via $this->esc() and make_whatsapp_link().
 * Uses: public/assets/css/storefront.css, storefront.js.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Page');
$isBiz = (string) ($business['type'] ?? 'store') === 'business';
$waNumber = (string) ($business['whatsapp_number'] ?? '');
$ps = is_array($pageSettings['settings'] ?? null) ? $pageSettings['settings'] : [];
$waTpl = trim((string) ($ps['whatsapp_template'] ?? ''));
$waHeaderLink = make_whatsapp_link($waNumber, $waTpl !== '' ? $waTpl : 'Hello ' . $name . ', I have a quick question.');
$cats = is_array($categories ?? null) ? array_slice($categories, 0, 4) : [];
$showHelp = array_key_exists('show_help_me_buy', $ps) ? !empty($ps['show_help_me_buy']) : true;
$showSearch = !$isBiz && (array_key_exists('show_header_search', $ps) ? !empty($ps['show_header_search']) : true);
?>
<header class="sf-header" data-mp-section="header">
    <div class="sf-container sf-nav">
        <a class="sf-brand" href="/<?= $this->esc($slug) ?>">
            <?php if (!empty($business['logo_path'])): ?>
                <img class="sf-logo" src="<?= $this->esc((string) $business['logo_path']) ?>" alt="<?= $this->esc($name) ?>">
            <?php endif; ?>
            <span class="sf-store-name"><?= $this->esc($name) ?></span>
            <?php if (!empty($business['is_kyc_verified'])): ?>
                <span class="sf-verified-mark" title="KYC verified merchant"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><span class="sf-hide-mobile">Verified</span></span>
            <?php endif; ?>
        </a>

        <nav class="sf-nav-links" aria-label="Page navigation">
            <?php if ($isBiz): ?>
                <a class="sf-nav-link<?= ($activePage ?? '') === 'services' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/services">Services</a>
                <a class="sf-nav-link<?= ($activePage ?? '') === 'portfolio' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/portfolio">Portfolio</a>
            <?php else: ?>
                <a class="sf-nav-link<?= ($activePage ?? '') === 'products' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/products">All products</a>
                <?php foreach ($cats as $cat): ?>
                    <a class="sf-nav-link" href="/<?= $this->esc($slug) ?>/products?category=<?= $this->esc((string) $cat['slug']) ?>"><?= $this->esc((string) $cat['name']) ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
            <a class="sf-nav-link<?= ($activePage ?? '') === 'about' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/about">About</a>
            <a class="sf-nav-link<?= ($activePage ?? '') === 'contact' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/contact">Contact</a>
        </nav>

        <div class="sf-nav-actions">
            <?php if ($showSearch): ?>
                <button type="button" class="sf-btn sf-btn-sm sf-icon-btn js-sf-toggle-search" aria-expanded="false" aria-label="Search catalog">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            <?php endif; ?>
            <?php if ($showHelp): ?>
                <button type="button" class="sf-btn sf-btn-sm js-sf-help-open">
                    <i class="bi bi-stars" aria-hidden="true"></i>
                    <span class="sf-hide-mobile">Help me buy</span>
                </button>
            <?php endif; ?>
            <?php if ($waHeaderLink !== ''): ?>
                <a class="sf-btn sf-btn-sm sf-hide-mobile js-sf-wa-track" href="<?= $this->esc($waHeaderLink) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i><?= $isBiz ? 'WhatsApp' : 'Chat' ?></a>
            <?php endif; ?>
            <?php if (!$isBiz): ?>
                <button type="button" class="sf-btn sf-btn-brand sf-btn-sm sf-icon-btn js-sf-open-basket" aria-label="Open order basket">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span class="sf-hide-mobile">Basket</span>
                    <span class="sf-basket-count sf-hidden js-sf-basket-count">0</span>
                </button>
            <?php elseif ($waHeaderLink === ''): ?>
                <button type="button" class="sf-btn sf-btn-brand sf-btn-sm js-sf-enquire-open" data-service-name="" data-service-url="<?= $this->esc((string) ($canonicalUrl ?? '')) ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i>Enquire</button>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($showSearch): ?>
        <div id="sf-header-search-bar" class="sf-search-strip sf-hidden">
            <div class="sf-container">
                <form class="sf-search-strip-form" method="get" action="/<?= $this->esc($slug) ?>/products">
                    <input class="sf-input" type="search" name="q" placeholder="Search <?= $this->esc($name) ?>..." aria-label="Search products">
                    <button type="submit" class="sf-btn sf-btn-brand sf-btn-sm">Search</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</header>
