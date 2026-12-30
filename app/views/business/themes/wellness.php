<?php
declare(strict_types=1);
/**
 * Purpose: Wellness business theme — serene centered sanctuary hero with oval/arch focal portrait,
 *          always-reachable booking pill, calm treatment menu with duration & price, and Newsreader + Mulish.
 * Security notes: Zero shopping cart; zero hardcoded brand colours; uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Sanctuary');
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$testimonials = is_array($testimonials ?? null) ? $testimonials : [];
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$heroHeadline = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $bizName);
$heroText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$heroImage = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) ($business['cover_path'] ?? '');
$sfContent = is_array($sfContent ?? null) ? $sfContent : get_storefront_content($business);
ob_start();
?>
<!-- Serene Centered Sanctuary Hero with Soft Arch Focal Image -->
<section class="sf-wl-hero-sec" data-mp-section="hero">
  <div class="sf-container sf-wl-hero">
    <span class="sf-wl-eyebrow">Welcome to <?= escape_html($bizName) ?></span>
    <h1 class="sf-wl-title" data-mp-field="headline"><?= escape_html($heroHeadline) ?></h1>
    <?php if ($heroText !== ''): ?>
      <p class="sf-wl-lead" data-mp-field="text"><?= escape_html($heroText) ?></p>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add your business tagline in Settings.', true) ?>
    <?php endif; ?>
    <div class="sf-wl-ctas">
      <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html((string) ($sfContent['biz_wl_book_cta'] ?? 'Book an appointment')) ?></a>
      <?php if ($waNum !== ''): ?><a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-outline sf-btn-lg">Chat on WhatsApp</a><?php endif; ?>
    </div>
    <?php if ($heroImage !== ''): ?>
    <div class="sf-wl-oval">
      <img src="<?= escape_html($heroImage) ?>" alt="<?= escape_html($bizName) ?>" fetchpriority="high" data-mp-field="image">
    </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add a cover photo in the Page Editor to display your focal image.', true) ?>
    <?php endif; ?>
  </div>
</section>

<!-- Calm Treatment Menu (Duration & Price Rows) -->
<?php if (!empty($services)): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container sf-wl-narrow">
    <div class="sf-wl-center-head">
      <span class="sf-wl-eyebrow"><?= escape_html((string) ($sfContent['biz_wl_menu_eyebrow'] ?? 'Treatment Menu')) ?></span>
      <h2 class="sf-wl-h2"><?= escape_html((string) ($sfContent['biz_wl_menu_heading'] ?? 'Services & sessions')) ?></h2>
    </div>
    <div class="sf-wl-menu">
      <?php foreach ($services as $sv): ?>
        <div class="sf-wl-menu-row">
          <div class="sf-wl-menu-copy">
            <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>" class="sf-wl-menu-name"><?= escape_html((string) $sv['name']) ?></a>
            <?php if (!empty($sv['short_description']) || !empty($sv['description'])): ?>
              <p><?= escape_html(mb_substr((string) ($sv['short_description'] ?? $sv['description']), 0, 120)) ?></p>
            <?php endif; ?>
            <?php if (!empty($sv['duration_text'])): ?><span class="sf-wl-dur"><?= escape_html((string) $sv['duration_text']) ?></span><?php endif; ?>
          </div>
          <div class="sf-wl-menu-right">
            <span class="sf-wl-price sf-num"><?= (int) ($sv['price_kobo'] ?? 0) > 0 ? escape_html(format_naira((int) $sv['price_kobo'])) : 'Consult' ?></span>
            <a href="/<?= escape_html($slug) ?>/booking?service=<?= escape_html(rawurlencode((string) $sv['slug'])) ?>" class="sf-btn sf-btn-outline sf-btn-sm"><?= escape_html((string) ($sfContent['biz_wl_reserve_cta'] ?? 'Reserve')) ?></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Gentle Client Reflections -->
<?php if ($testimonials !== []): ?>
<section class="sf-section">
  <div class="sf-container sf-wl-narrow">
    <div class="sf-wl-center-head">
      <span class="sf-wl-eyebrow">Guest Notes</span>
      <h2 class="sf-wl-h2">Kind words</h2>
    </div>
    <div class="sf-wl-quotes">
      <?php foreach (array_slice($testimonials, 0, 2) as $tm): ?>
        <blockquote class="sf-wl-quote">
          <p>“<?= escape_html((string) ($tm['quote'] ?? $tm['body'] ?? '')) ?>”</p>
          <cite>— <?= escape_html((string) ($tm['author_name'] ?? 'Guest')) ?></cite>
        </blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Always-Easy-to-Reach Booking Sanctuary Band -->
<section class="sf-section sf-section-alt">
  <div class="sf-container sf-wl-narrow sf-wl-book-band">
    <h2 class="sf-wl-h2">Book a session</h2>
    <?php if (trim((string) ($business['hours_text'] ?? '')) !== ''): ?>
      <p class="sf-muted"><?= escape_html((string) $business['hours_text']) ?></p>
    <?php endif; ?>
    <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html((string) ($sfContent['biz_wl_reserve_session_cta'] ?? 'Reserve your session')) ?></a>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
