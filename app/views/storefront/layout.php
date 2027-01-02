<?php
declare(strict_types=1);
/**
 * Purpose: Isolated global shell for Product Storefronts (utility bar, sticky mega header, 2-level mega-menu,
 *          mobile off-canvas + bottom nav + search, basket drawer, Quick View, Help me buy chat, mega footer).
 * Security notes: Zero platform CSS/Bootstrap; all output escaped; merchant CSS tokens only.
 */
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$ps = is_array($pageSettings['settings'] ?? null) ? $pageSettings['settings'] : [];
$style = is_array($pageSettings['style'] ?? null) ? $pageSettings['style'] : [];
$themeVariant = (string) ($theme['theme_variant'] ?? $style['theme_variant'] ?? 'editorial');
$colorMode = (string) ($theme['color_mode'] ?? $style['color_mode'] ?? 'light');
$bgMotif = (string) ($theme['bg_motif'] ?? $style['bg_motif'] ?? 'shapes');
$animLevel = (string) ($theme['animation_level'] ?? $style['animation_level'] ?? 'subtle');
$showHmb = !array_key_exists('show_help_me_buy', $ps) || !empty($ps['show_help_me_buy']);
$tree = is_array($categoryTree ?? null) ? $categoryTree : [];
$sfContent = get_storefront_content($business);
$baseLabels = is_array($i18n ?? null) ? $i18n : get_storefront_i18n((string) ($lang ?? 'en'));
$labels = get_storefront_wording($business, $baseLabels);
$rawCurrency = $business['currency_symbol'] ?? '₦';
$currencySym = trim((string) $rawCurrency) !== '' ? (string) $rawCurrency : '₦';
$showPoweredBy = should_show_powered_by($business);
$csrf = $_SESSION['csrf_token'] ?? '';
$announcement = trim((string) ($sfContent['utility_text'] ?? $ps['announcement_text'] ?? $business['announcement_text'] ?? ''));
$hmbName = trim((string) ($sfContent['hmb_name'] ?? $labels['help_me_buy']));
$hmbGreeting = trim((string) ($sfContent['hmb_greeting'] ?? $ps['help_me_buy_greeting'] ?? $business['help_me_buy_greeting'] ?? 'Tell me what you are looking for.'));
$langsAllowed = json_decode((string) ($business['languages_json'] ?? '[]'), true);
if (!is_array($langsAllowed) || $langsAllowed === []) { $langsAllowed = ['en', 'pcm', 'yo', 'fr']; }
$langNames = ['en' => 'EN', 'pcm' => 'Pidgin', 'yo' => 'Yorùbá', 'fr' => 'FR', 'ig' => 'Igbo', 'ha' => 'Hausa'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= escape_html((string) ($seoTitle ?? $storeName)) ?></title>
  <meta name="description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <?php $canonical = !empty($canonicalUrl) ? (string)$canonicalUrl : ('https://' . ($_SERVER['HTTP_HOST'] ?? 'zyvora.com.ng') . ($_SERVER['REQUEST_URI'] ?? '/')); ?><link rel="canonical" href="<?= escape_html($canonical) ?>">
  <meta property="og:title" content="<?= escape_html((string) ($seoTitle ?? $storeName)) ?>">
  <meta property="og:description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= escape_html($canonical) ?>">
  <?php if (!empty($seoImage)): ?><meta property="og:image" content="<?= escape_html((string) $seoImage) ?>"><?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= escape_html((string) ($seoTitle ?? $storeName)) ?>">
  <meta name="twitter:description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <?php if (!empty($seoImage)): ?><meta name="twitter:image" content="<?= escape_html((string) $seoImage) ?>"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=IBM+Plex+Sans:wght@400;500;600;700&family=Inter+Tight:wght@400;500;600;700&family=Jost:wght@300;400;500;600&family=Lora:ital,wght@0,500;0,600;1,400&family=Manrope:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;1,6..72,400&family=Nunito+Sans:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Source+Sans+3:wght@400;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style><?= (string) ($themeCss ?? '') ?></style>
  <link rel="stylesheet" href="/assets/css/storefront.css">
  <?php if (!empty($extraHead)): ?><?= $extraHead ?><?php endif; ?>
</head>
<body class="sf-body sf-theme-<?= escape_html($themeVariant) ?> sf-mode-<?= escape_html($colorMode) ?> sf-anim-<?= escape_html($animLevel) ?>" data-theme-variant="<?= escape_html($themeVariant) ?>" data-color-mode="<?= escape_html($colorMode) ?>">
<a class="sf-skip" href="#sf-main">Skip to content</a>
<div class="sf-progress" id="sf-progress" aria-hidden="true"></div>

<?php if ($bgMotif !== 'none'): ?>
<div class="sf-bg-layer sf-motif-<?= escape_html($bgMotif) ?>" aria-hidden="true">
  <?php if ($bgMotif === 'shapes'): ?>
    <div class="sf-shape sf-s1" data-parallax="0.06"></div>
    <div class="sf-shape sf-s2" data-parallax="-0.04"></div>
    <div class="sf-shape sf-s3" data-parallax="0.09"></div>
  <?php elseif ($bgMotif === 'marquee'): ?>
    <div class="sf-bg-marquee-track"><?= escape_html(str_repeat($storeName . ' · ', 10)) ?></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="sf-utility-bar">
  <div class="sf-container sf-utility-inner">
    <span><?= $announcement !== '' ? escape_html($announcement) : '' ?></span>
    <div class="sf-utility-links">
      <?php if (!empty($sfContent['nav_show_delivery'])): ?><a href="/<?= escape_html($slug) ?>/delivery-returns"><?= escape_html($labels['delivery_returns']) ?></a><?php endif; ?>
      <?php if (!empty($sfContent['nav_show_faq'])): ?><a href="/<?= escape_html($slug) ?>/faq"><?= escape_html($labels['faq']) ?></a><?php endif; ?>
      <?php if (!empty($sfContent['nav_show_orders'])): ?><a href="/<?= escape_html($slug) ?>/orders"><?= escape_html($labels['orders']) ?></a><?php endif; ?>
      <?php if ($waNum !== ''): ?><a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener"><?= escape_html($labels['support']) ?></a><?php endif; ?>
      <form method="get" style="display:inline;">
        <select class="sf-lang-select" name="lang" aria-label="Language" onchange="this.form.submit()">
          <?php foreach ($langsAllowed as $lc): ?>
            <option value="<?= escape_html($lc) ?>" <?= ($lang ?? 'en') === $lc ? 'selected' : '' ?>><?= escape_html($langNames[$lc] ?? strtoupper($lc)) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>
</div>

<header class="sf-header">
  <div class="sf-container sf-header-main">
    <div style="display:flex;align-items:center;gap:6px;">
      <button type="button" class="sf-icon-btn sf-mobile-toggle" data-open-drawer="sf-menu-drawer" aria-label="Open menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <a href="/<?= escape_html($slug) ?>" class="sf-brand-mark">
        <?php if (!empty($business['logo_path'])): ?>
          <img src="<?= escape_html((string) $business['logo_path']) ?>" alt="" class="sf-brand-logo">
        <?php endif; ?>
        <span><?= escape_html($storeName) ?></span>
      </a>
    </div>

    <div class="sf-search-wrap">
      <form action="/<?= escape_html($slug) ?>/products" method="get" class="sf-search-form" role="search">
        <select name="category" class="sf-search-cat" aria-label="Category">
          <option value=""><?= escape_html($labels['all_categories']) ?></option>
          <?php foreach ($tree as $rc): ?>
            <option value="<?= escape_html((string) $rc['slug']) ?>" <?= ($activeCategory ?? '') === $rc['slug'] ? 'selected' : '' ?>><?= escape_html((string) $rc['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <input id="sf-search-input" class="sf-search-input" type="search" name="q" value="<?= escape_html((string) ($searchQuery ?? '')) ?>" placeholder="<?= escape_html($labels['search_placeholder']) ?>" autocomplete="off">
        <button type="submit" class="sf-search-btn"><?= escape_html($labels['search_button']) ?></button>
      </form>
      <div id="sf-suggest-drop" class="sf-suggest-drop" role="listbox" aria-label="Search suggestions"></div>
    </div>

    <div class="sf-header-actions">
      <a href="/<?= escape_html($slug) ?>/orders" class="sf-desktop-action" aria-label="Track orders">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="9" x2="17" y2="9"/><line x1="7" y1="13" x2="13" y2="13"/></svg>
        <span class="sf-action-label"><?= escape_html($labels['orders']) ?></span>
      </a>
      <a href="/<?= escape_html($slug) ?>/wishlist" class="sf-icon-btn" aria-label="Saved items">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span class="sf-badge-dot" data-wish-count hidden>0</span>
      </a>
      <button type="button" class="sf-icon-btn" data-open-drawer="sf-cart-drawer" aria-label="Open basket">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        <span class="sf-badge-dot" data-cart-count hidden>0</span>
      </button>
    </div>
  </div>

  <div class="sf-mobile-search-bar">
    <button type="button" class="sf-mobile-search-trigger" data-open-drawer="sf-mob-search-drawer">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span><?= escape_html($labels['search_placeholder']) ?></span>
    </button>
  </div>

  <nav class="sf-catbar" aria-label="Product categories">
    <div class="sf-container">
      <ul class="sf-catbar-list">
        <li><a href="/<?= escape_html($slug) ?>/products" class="sf-catbar-link"><?= escape_html((string) $sfContent['nav_products_label']) ?></a></li>
        <?php if (!empty($sfContent['nav_show_deals'])): ?><li><a href="/<?= escape_html($slug) ?>/products?collection=deals" class="sf-catbar-link"><?= escape_html((string) $sfContent['nav_deals_label']) ?></a></li><?php endif; ?>
        <?php if (!empty($sfContent['nav_show_new'])): ?><li><a href="/<?= escape_html($slug) ?>/products?collection=new" class="sf-catbar-link"><?= escape_html((string) $sfContent['nav_new_label']) ?></a></li><?php endif; ?>
        <?php foreach (array_slice($tree, 0, 7) as $rc): ?>
          <li class="sf-catbar-item">
            <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-catbar-link"><?= escape_html((string) $rc['name']) ?></a>
            <?php if (!empty($rc['children']) || !empty($rc['image_path'])): ?>
              <div class="sf-megamenu">
                <div>
                  <div class="sf-eyebrow"><?= escape_html((string) $rc['name']) ?></div>
                  <div class="sf-megamenu-links">
                    <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>"><strong><?= escape_html($labels['shop_all']) ?></strong></a>
                    <?php foreach ($rc['children'] ?? [] as $sub): ?>
                      <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $sub['slug']) ?>"><?= escape_html((string) $sub['name']) ?></a>
                    <?php endforeach; ?>
                  </div>
                </div>
                <?php if (!empty($rc['image_path'])): ?>
                  <img src="<?= escape_html((string) $rc['image_path']) ?>" alt="" class="sf-megamenu-img" loading="lazy">
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
        <?php if (!empty($sfContent['nav_show_about'])): ?><li><a href="/<?= escape_html($slug) ?>/about" class="sf-catbar-link"><?= escape_html((string) $sfContent['nav_about_label']) ?></a></li><?php endif; ?>
        <?php if (!empty($sfContent['nav_show_contact'])): ?><li><a href="/<?= escape_html($slug) ?>/contact" class="sf-catbar-link"><?= escape_html((string) $sfContent['nav_contact_label']) ?></a></li><?php endif; ?>
      </ul>
    </div>
  </nav>
</header>

<main id="sf-main"><?= $content ?? $this->section('content') ?></main>

<footer class="sf-footer">
  <div class="sf-container">
    <div class="sf-footer-grid">
      <div>
        <strong style="font-family:var(--sf-font-display);font-size:1.6rem;display:block;margin-bottom:8px;"><?= escape_html($storeName) ?></strong>
        <p style="opacity:0.78;max-width:34ch;margin:0 0 14px;"><?= escape_html((string) ($business['tagline'] ?: $ps['footer_note'] ?: '')) ?></p>
        <?php if ($waNum !== ''): ?><a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-outline sf-btn-sm" style="color:#fff;border-color:rgba(255,255,255,0.45);"><?= escape_html((string) $sfContent['footer_whatsapp_cta']) ?></a><?php endif; ?>
      </div>
      <div>
        <h4><?= escape_html((string) $sfContent['footer_col_1_title']) ?></h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/products"><?= escape_html((string) $sfContent['nav_products_label']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/products?collection=deals"><?= escape_html((string) $sfContent['deals_heading']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/products?collection=new"><?= escape_html((string) $sfContent['new_heading']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/products?collection=gifts"><?= escape_html((string) $sfContent['gift_button_label']) ?></a></li>
        </ul>
      </div>
      <div>
        <h4><?= escape_html((string) $sfContent['footer_col_2_title']) ?></h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/orders"><?= escape_html($labels['track_order']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/delivery-returns"><?= escape_html($labels['delivery_returns']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/faq"><?= escape_html($labels['faq']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/policies"><?= escape_html($labels['policies']) ?></a></li>
        </ul>
      </div>
      <div>
        <h4><?= escape_html((string) $sfContent['footer_col_3_title']) ?></h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/about"><?= escape_html((string) $sfContent['nav_about_label']) ?></a></li>
          <li><a href="/<?= escape_html($slug) ?>/contact"><?= escape_html((string) $sfContent['nav_contact_label']) ?></a></li>
          <li><a href="/buyer-protection">Buyer protection</a></li>
          <li><button type="button" data-open-drawer="sf-report-drawer" style="text-decoration:underline;opacity:0.85;"><?= escape_html($labels['report_store']) ?></button></li>
        </ul>
      </div>
    </div>
    <div class="sf-wordmark" aria-hidden="true"><?= escape_html($storeName) ?></div>
    <div class="sf-footer-bottom">
      <span>© <?= date('Y') ?> <?= escape_html($storeName) ?>.<?php if ($showPoweredBy): ?> <span class="sf-powered-by">· Powered by <a href="/" style="text-decoration:underline;">Zyvora NG</a></span><?php endif; ?></span>
      <a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;" style="text-decoration:underline;"><?= escape_html($labels['back_to_top']) ?> ↑</a>
    </div>
  </div>
</footer>

<div class="sf-floats">
  <?php if ($showHmb): ?>
    <button type="button" class="sf-hmb-fab" data-open-drawer="sf-hmb-drawer" aria-label="<?= escape_html($hmbName) ?>">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span><?= escape_html($hmbName) ?></span>
    </button>
  <?php endif; ?>
  <?php if ($waNum !== ''): ?>
    <a class="sf-wa-fab" href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" aria-label="WhatsApp support">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
    </a>
  <?php endif; ?>
</div>

<nav class="sf-bottom-nav" aria-label="Quick navigation">
  <a href="/<?= escape_html($slug) ?>" class="<?= ($activePage ?? '') === 'home' ? 'is-active' : '' ?>"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><span><?= escape_html($labels['home']) ?></span></a>
  <a href="/<?= escape_html($slug) ?>/products" class="<?= ($activePage ?? '') === 'products' ? 'is-active' : '' ?>"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg><span><?= escape_html($labels['categories']) ?></span></a>
  <button type="button" data-open-drawer="sf-mob-search-drawer"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><span><?= escape_html($labels['search']) ?></span></button>
  <button type="button" data-open-drawer="sf-cart-drawer"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg><span><?= escape_html($labels['basket']) ?></span></button>
  <a href="/<?= escape_html($slug) ?>/orders"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="9" x2="17" y2="9"/></svg><span><?= escape_html($labels['orders']) ?></span></a>
</nav>

<div id="sf-backdrop" class="sf-backdrop"></div>
<div id="sf-toast" class="sf-toast" role="status" aria-live="polite"></div>

<!-- Mobile menu drawer -->
<aside id="sf-menu-drawer" class="sf-drawer is-left" aria-label="Store menu">
  <div class="sf-drawer-head"><strong>Menu</strong><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
  <div class="sf-drawer-body" style="display:grid;gap:6px;align-content:start;">
    <a href="/<?= escape_html($slug) ?>" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Home</a>
    <a href="/<?= escape_html($slug) ?>/products" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">All products</a>
    <a href="/<?= escape_html($slug) ?>/products?collection=deals" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Top deals</a>
    <?php foreach ($tree as $rc): ?>
      <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-btn sf-btn-soft" style="justify-content:flex-start;"><?= escape_html((string) $rc['name']) ?></a>
    <?php endforeach; ?>
    <a href="/<?= escape_html($slug) ?>/delivery-returns" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Delivery &amp; returns</a>
    <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">About</a>
    <a href="/<?= escape_html($slug) ?>/contact" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Contact</a>
  </div>
</aside>

<!-- Mobile full-screen search drawer -->
<aside id="sf-mob-search-drawer" class="sf-drawer" aria-label="Search store">
  <div class="sf-drawer-head"><strong>Search <?= escape_html($storeName) ?></strong><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
  <div class="sf-drawer-body">
    <form action="/<?= escape_html($slug) ?>/products" method="get" style="display:flex;gap:8px;">
      <input id="sf-mob-search-input" class="sf-input" type="search" name="q" placeholder="<?= escape_html($labels['search_placeholder']) ?>" autocomplete="off">
      <button type="submit" class="sf-btn sf-btn-primary">Go</button>
    </form>
    <div id="sf-mob-suggest-drop" style="margin-top:12px;"></div>
  </div>
</aside>

<!-- Basket drawer -->
<aside id="sf-cart-drawer" class="sf-drawer" aria-label="Shopping basket">
  <div class="sf-drawer-head"><strong>Your basket</strong><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
  <div id="sf-cart-items" class="sf-drawer-body"></div>
  <div class="sf-drawer-foot">
    <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-weight:700;"><span>Subtotal</span><span id="sf-cart-subtotal" class="sf-num"><?= escape_html($currencySym) ?>0</span></div>
    <a href="/<?= escape_html($slug) ?>/checkout" class="sf-btn sf-btn-primary sf-btn-block"><?= escape_html($labels['proceed_checkout']) ?></a>
    <a href="/<?= escape_html($slug) ?>/basket" class="sf-btn sf-btn-soft sf-btn-block" style="margin-top:8px;"><?= escape_html($labels['view_basket']) ?></a>
  </div>
</aside>

<!-- Help me buy chat drawer -->
<?php if ($showHmb): ?>
<aside id="sf-hmb-drawer" class="sf-drawer" aria-label="<?= escape_html($hmbName) ?>">
  <div class="sf-drawer-head"><strong><?= escape_html($hmbName) ?></strong><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
  <div id="sf-hmb-log" class="sf-drawer-body">
    <div class="sf-chat-msg is-bot"><?= escape_html($hmbGreeting) ?></div>
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;">
      <button type="button" class="sf-chip" data-hmb-quick="<?= escape_html((string) $sfContent['hmb_quick_1']) ?>"><?= escape_html((string) $sfContent['hmb_quick_1']) ?></button>
      <button type="button" class="sf-chip" data-hmb-quick="<?= escape_html((string) $sfContent['hmb_quick_2']) ?>"><?= escape_html((string) $sfContent['hmb_quick_2']) ?></button>
      <button type="button" class="sf-chip" data-hmb-quick="<?= escape_html((string) $sfContent['hmb_quick_3']) ?>"><?= escape_html((string) $sfContent['hmb_quick_3']) ?></button>
    </div>
  </div>
  <div class="sf-drawer-foot">
    <form id="sf-hmb-form" style="display:flex;gap:8px;">
      <input id="sf-hmb-input" class="sf-input" type="text" placeholder="Ask for recommendations..." maxlength="300">
      <button type="submit" class="sf-btn sf-btn-primary">Ask</button>
    </form>
    <?php if ($waNum !== ''): ?><a id="sf-hmb-wa" href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-soft sf-btn-block sf-btn-sm" style="margin-top:8px;">Continue on WhatsApp with summary</a><?php endif; ?>
  </div>
</aside>
<?php endif; ?>

<!-- Report store drawer -->
<aside id="sf-report-drawer" class="sf-drawer" aria-label="Report this store">
  <div class="sf-drawer-head"><strong>Report a concern</strong><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
  <div class="sf-drawer-body">
    <form method="post" action="/<?= escape_html($slug) ?>/report" enctype="multipart/form-data" style="display:grid;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
      <label>Reason<select name="reason" class="sf-select" required><option value="scam">Suspected scam</option><option value="fake_products">Counterfeit or fake products</option><option value="harassment">Harassment or abuse</option><option value="spam">Spam or impersonation</option><option value="other">Other issue</option></select></label>
      <label>Your name<input type="text" name="reporter_name" class="sf-input" required placeholder="Full name"></label>
      <label>Your email (optional)<input type="email" name="reporter_email" class="sf-input" placeholder="you@example.com"></label>
      <label>Details<textarea name="details" class="sf-textarea" required minlength="10" placeholder="Tell us briefly what happened."></textarea></label>
      <label>Evidence photo or PDF (optional, max 5 MB)<input type="file" name="evidence" class="sf-input" accept="image/jpeg,image/png,application/pdf"></label>
      <button type="submit" class="sf-btn sf-btn-primary">Submit report</button>
    </form>
  </div>
</aside>

<!-- Quick View modal -->
<div id="sf-qv-modal" class="sf-modal" role="dialog" aria-modal="true" aria-label="Quick view">
  <div class="sf-modal-panel">
    <div style="display:flex;justify-content:flex-end;margin-bottom:8px;"><button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close">✕</button></div>
    <div id="sf-qv-body"></div>
  </div>
</div>

<!-- Lightbox modal -->
<div id="sf-lightbox" class="sf-modal" role="dialog" aria-modal="true" aria-label="Image preview">
  <div class="sf-modal-panel" style="width:min(980px,96vw);padding:12px;text-align:center;">
    <button type="button" class="sf-icon-btn" data-close-overlay aria-label="Close" style="margin-left:auto;display:flex;">✕</button>
    <img id="sf-lightbox-img" src="" alt="" style="max-height:78vh;width:auto;margin:0 auto;border-radius:8px;">
  </div>
</div>

<script>
window.SF_CONFIG = <?= json_encode([
    'slug' => $slug, 'storeName' => $storeName, 'wa' => $waNum, 'currency' => $currencySym, 'anim' => $animLevel, 'csrf' => $csrf,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="/assets/js/storefront.js" defer></script>
<script src="/assets/js/storefront_carousel.js" defer></script>
<script src="/assets/js/storefront_search.js" defer></script>
<script src="/assets/js/storefront_pdp.js" defer></script>
<script src="/assets/js/storefront_concierge.js" defer></script>
<?php if (!empty($isPreview)): ?><script src="/assets/js/page_preview_bridge.js" defer></script><?php endif; ?>
<?php if (!empty($extraScripts)): ?><?= $extraScripts ?><?php endif; ?>
</body>
</html>
