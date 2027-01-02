<?php
declare(strict_types=1);
/**
 * Purpose: Isolated global shell for Service / Business websites.
 * Top contact bar, sticky header with Services dropdown + full nav + Book now, mobile drawer, floating WA, mega footer.
 */
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Studio');
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$style = is_array($pageSettings['style'] ?? null) ? $pageSettings['style'] : [];
$themeVariant = (string) ($theme['theme_variant'] ?? $style['theme_variant'] ?? 'editorial');
$colorMode = (string) ($theme['color_mode'] ?? $style['color_mode'] ?? 'light');
$bgMotif = (string) ($theme['bg_motif'] ?? $style['bg_motif'] ?? 'lines');
$animLevel = (string) ($theme['animation_level'] ?? $style['animation_level'] ?? 'subtle');
$navServices = is_array($services ?? null) ? array_slice($services, 0, 8) : [];
$sfContent = get_storefront_content($business);
$labels = get_storefront_wording($business, get_storefront_i18n(resolve_storefront_lang($business)));
$rawCurrency = $business['currency_symbol'] ?? '₦';
$currencySym = trim((string) $rawCurrency) !== '' ? (string) $rawCurrency : '₦';
$showPoweredBy = should_show_powered_by($business);
$csrf = $_SESSION['csrf_token'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= escape_html((string) ($seoTitle ?? $bizName)) ?></title>
  <meta name="description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <?php $canonical = !empty($canonicalUrl) ? (string)$canonicalUrl : ('https://' . ($_SERVER['HTTP_HOST'] ?? 'zyvora.com.ng') . ($_SERVER['REQUEST_URI'] ?? '/')); ?><link rel="canonical" href="<?= escape_html($canonical) ?>">
  <meta property="og:title" content="<?= escape_html((string) ($seoTitle ?? $bizName)) ?>">
  <meta property="og:description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= escape_html($canonical) ?>">
  <?php if (!empty($seoImage)): ?><meta property="og:image" content="<?= escape_html((string) $seoImage) ?>"><?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= escape_html((string) ($seoTitle ?? $bizName)) ?>">
  <meta name="twitter:description" content="<?= escape_html((string) ($seoDescription ?? '')) ?>">
  <?php if (!empty($seoImage)): ?><meta name="twitter:image" content="<?= escape_html((string) $seoImage) ?>"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Barlow:wght@400;500;600;700&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Lora:ital,wght@0,500;1,400&family=Manrope:wght@400;500;600;700&family=Mulish:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700&family=Syne:wght@500;600;700;800&display=swap" rel="stylesheet">
  <style><?= (string) ($themeCss ?? '') ?></style>
  <link rel="stylesheet" href="/assets/css/storefront.css">
</head>
<body class="sf-body sf-theme-<?= escape_html($themeVariant) ?> sf-mode-<?= escape_html($colorMode) ?> sf-anim-<?= escape_html($animLevel) ?>" data-theme-variant="<?= escape_html($themeVariant) ?>" data-color-mode="<?= escape_html($colorMode) ?>">
<a class="sf-skip" href="#sf-main">Skip to content</a>
<div class="sf-progress" id="sf-progress" aria-hidden="true"></div>

<?php if ($bgMotif !== 'none'): ?>
<div class="sf-bg-layer sf-motif-<?= escape_html($bgMotif) ?>" aria-hidden="true">
  <?php if ($bgMotif === 'shapes'): ?>
    <div class="sf-shape sf-s1" data-parallax="0.06"></div>
    <div class="sf-shape sf-s2" data-parallax="-0.04"></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php
$bizHours = trim((string) ($business['hours_text'] ?? ''));
$bizPhone = trim((string) ($business['phone_display'] ?? ''));
$bizEmail = trim((string) ($business['contact_email'] ?? ''));
if ($bizHours !== '' || $bizPhone !== '' || $bizEmail !== '' || $waNum !== ''):
?>
<div class="sf-utility-bar">
  <div class="sf-container sf-utility-inner">
    <span><?= $bizHours !== '' ? escape_html($bizHours) : '' ?></span>
    <div class="sf-utility-links">
      <?php if ($bizPhone !== ''): ?><span><?= escape_html($bizPhone) ?></span><?php endif; ?>
      <?php if ($bizEmail !== ''): ?><a href="mailto:<?= escape_html($bizEmail) ?>"><?= escape_html($bizEmail) ?></a><?php endif; ?>
      <?php if ($waNum !== ''): ?><a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<header class="sf-header">
  <div class="sf-container sf-header-main" style="grid-template-columns:minmax(0,auto) minmax(0,1fr) auto;">
    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
      <button type="button" class="sf-icon-btn sf-mobile-toggle" data-open-drawer="sf-biz-menu" aria-label="Open menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <a href="/<?= escape_html($slug) ?>" class="sf-brand-mark">
        <?php if (!empty($business['logo_path'])): ?><img src="<?= escape_html((string) $business['logo_path']) ?>" alt="" class="sf-brand-logo"><?php endif; ?>
        <span><?= escape_html($bizName) ?></span>
      </a>
    </div>

    <nav class="sf-biz-nav" style="justify-self:center;" aria-label="Main navigation">
      <a href="/<?= escape_html($slug) ?>" class="<?= ($activePage ?? '') === 'home' ? 'is-active' : '' ?>">Home</a>
      <div class="sf-biz-dd">
        <a href="/<?= escape_html($slug) ?>/services" class="<?= ($activePage ?? '') === 'services' ? 'is-active' : '' ?>">Services ▾</a>
        <?php if ($navServices !== []): ?>
          <div class="sf-biz-dd-panel">
            <?php foreach ($navServices as $ns): ?>
              <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $ns['slug']) ?>"><?= escape_html((string) $ns['name']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <a href="/<?= escape_html($slug) ?>/portfolio" class="<?= ($activePage ?? '') === 'portfolio' ? 'is-active' : '' ?>">Portfolio</a>
      <a href="/<?= escape_html($slug) ?>/about" class="<?= ($activePage ?? '') === 'about' ? 'is-active' : '' ?>">About</a>
      <a href="/<?= escape_html($slug) ?>/team" class="<?= ($activePage ?? '') === 'team' ? 'is-active' : '' ?>">Team</a>
      <a href="/<?= escape_html($slug) ?>/pricing" class="<?= ($activePage ?? '') === 'pricing' ? 'is-active' : '' ?>">Pricing</a>
      <a href="/<?= escape_html($slug) ?>/contact" class="<?= ($activePage ?? '') === 'contact' ? 'is-active' : '' ?>">Contact</a>
    </nav>

    <div style="justify-self:end;display:flex;align-items:center;gap:8px;">
      <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-sm"><?= escape_html($labels['book_now']) ?></a>
    </div>
  </div>
</header>

<main id="sf-main"><?= $content ?? $this->section('content') ?></main>

<footer class="sf-footer">
  <div class="sf-container">
    <div class="sf-footer-grid">
      <div>
        <strong style="font-family:var(--sf-font-display);font-size:1.6rem;display:block;margin-bottom:8px;"><?= escape_html($bizName) ?></strong>
        <p style="opacity:0.78;max-width:34ch;margin:0 0 14px;"><?= escape_html((string) ($business['tagline'] ?? '')) ?></p>
        <?php if ($waNum !== ''): ?><a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-outline sf-btn-sm" style="color:#fff;border-color:rgba(255,255,255,0.45);"><?= escape_html((string) $sfContent['footer_whatsapp_cta']) ?></a><?php endif; ?>
      </div>
      <div>
        <h4>Services</h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/services">All services</a></li>
          <li><a href="/<?= escape_html($slug) ?>/pricing">Packages &amp; pricing</a></li>
          <li><a href="/<?= escape_html($slug) ?>/booking">Book a consultation</a></li>
        </ul>
      </div>
      <div>
        <h4>Company</h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/portfolio">Portfolio</a></li>
          <li><a href="/<?= escape_html($slug) ?>/about">About us</a></li>
          <li><a href="/<?= escape_html($slug) ?>/team">Our team</a></li>
        </ul>
      </div>
      <div>
        <h4>Contact</h4>
        <ul>
          <li><a href="/<?= escape_html($slug) ?>/contact">Contact &amp; enquiry</a></li>
          <?php foreach (get_business_locations($business) as $fl): ?>
            <?php if ($fl['address'] !== ''): ?><li style="opacity:0.8;"><?= escape_html(($fl['label'] !== '' ? $fl['label'] . ': ' : '') . $fl['address']) ?></li><?php endif; ?>
          <?php endforeach; ?>
          <li><button type="button" data-open-drawer="sf-report-drawer" style="text-decoration:underline;opacity:0.85;"><?= escape_html($labels['report_business']) ?></button></li>
        </ul>
      </div>
    </div>
    <div class="sf-wordmark" aria-hidden="true"><?= escape_html($bizName) ?></div>
    <div class="sf-footer-bottom">
      <span>© <?= date('Y') ?> <?= escape_html($bizName) ?>.<?php if ($showPoweredBy): ?> <span class="sf-powered-by">· Powered by <a href="/" style="text-decoration:underline;">Zyvora NG</a></span><?php endif; ?></span>
      <a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;" style="text-decoration:underline;"><?= escape_html($labels['back_to_top']) ?> ↑</a>
    </div>
  </div>
</footer>

<?php if ($waNum !== ''): ?>
<div class="sf-floats">
  <a class="sf-wa-fab" href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
  </a>
</div>
<?php endif; ?>

<div id="sf-backdrop" class="sf-backdrop"></div>
<div id="sf-toast" class="sf-toast" role="status" aria-live="polite"></div>

<aside id="sf-biz-menu" class="sf-drawer is-left" aria-label="Business navigation">
  <div class="sf-drawer-head"><strong>Menu</strong><button type="button" class="sf-icon-btn" data-close-overlay>✕</button></div>
  <div class="sf-drawer-body" style="display:grid;gap:6px;align-content:start;">
    <a href="/<?= escape_html($slug) ?>" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Home</a>
    <a href="/<?= escape_html($slug) ?>/services" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Services</a>
    <a href="/<?= escape_html($slug) ?>/portfolio" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Portfolio</a>
    <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">About</a>
    <a href="/<?= escape_html($slug) ?>/team" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Team</a>
    <a href="/<?= escape_html($slug) ?>/pricing" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Pricing</a>
    <a href="/<?= escape_html($slug) ?>/contact" class="sf-btn sf-btn-soft" style="justify-content:flex-start;">Contact</a>
    <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary">Book now</a>
  </div>
</aside>

<aside id="sf-report-drawer" class="sf-drawer" aria-label="Report business">
  <div class="sf-drawer-head"><strong>Report a concern</strong><button type="button" class="sf-icon-btn" data-close-overlay>✕</button></div>
  <div class="sf-drawer-body">
    <form method="post" action="/<?= escape_html($slug) ?>/report" style="display:grid;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
      <label>Reason<select name="reason" class="sf-select"><option value="misleading">Misleading information</option><option value="fraud">Suspected scam</option><option value="other">Other issue</option></select></label>
      <label>Contact (optional)<input type="text" name="reporter_contact" class="sf-input"></label>
      <label>Details<textarea name="details" class="sf-textarea" required></textarea></label>
      <button type="submit" class="sf-btn sf-btn-primary">Submit report</button>
    </form>
  </div>
</aside>

<script>window.SF_CONFIG = <?= json_encode(['slug' => $slug, 'storeName' => $bizName, 'wa' => $waNum, 'currency' => $currencySym, 'anim' => $animLevel, 'csrf' => $csrf], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
<script src="/assets/js/storefront.js" defer></script>
<script src="/assets/js/storefront_carousel.js" defer></script>
<?php if (!empty($isPreview)): ?><script src="/assets/js/page_preview_bridge.js" defer></script><?php endif; ?>
</body>
</html>
