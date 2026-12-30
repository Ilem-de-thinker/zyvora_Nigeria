<?php
declare(strict_types=1);
/**
 * Purpose: Complete product storefront home view (Jumia layout density + luxury editorial finish).
 * Sections: Hero carousel + promo tiles, Category visual grid, Flash sale countdown strip, Featured grid,
 *           Horizontal shelves (Deals, New Arrivals, Best Sellers, Category rows), Gift band, Marquee, Brand story, Reviews, Trust strip.
 */
$activeVariant = (string) ($theme['theme_variant'] ?? ($pageSettings['style']['theme_variant'] ?? ''));
$storeThemeFiles = [
    'store_editorial'   => 'editorial.php',
    'store_luxe'        => 'luxe.php',
    'store_bold_street' => 'bold_street.php',
    'store_minimal'     => 'minimal.php',
    'store_artisan'     => 'artisan.php',
    'store_tech'        => 'tech.php',
];
if (isset($storeThemeFiles[$activeVariant])) {
    require dirname(__FILE__) . '/themes/' . $storeThemeFiles[$activeVariant];
    return;
}
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$slides = is_array($heroSec['slides'] ?? null) && $heroSec['slides'] !== [] ? $heroSec['slides'] : [[
    'headline' => (string) ($heroSec['headline'] ?? $business['hero_headline'] ?? $storeName),
    'text' => (string) ($heroSec['text'] ?? $business['tagline'] ?? ''),
    'image' => (string) ($heroSec['image'] ?? $business['cover_path'] ?? ''),
    'button_label' => (string) ($heroSec['button_label'] ?: 'Shop collection'),
    'button_link' => '/' . $slug . '/products',
]];
$tiles = is_array($promoTiles ?? null) ? array_slice($promoTiles, 0, 3) : [];
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$sfContent = get_storefront_content($business);
$labels = get_storefront_wording($business, is_array($i18n ?? null) ? $i18n : get_storefront_i18n((string) ($lang ?? 'en')));
$cardView = dirname(__FILE__) . '/product_card.php';
ob_start();
?>
<!-- Hero Carousel + Stacked Promo Tiles -->
<section class="sf-section-tight" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-hero-grid <?= $tiles !== [] ? 'has-tiles' : '' ?>">
      <div class="sf-hero-carousel" data-carousel>
        <?php foreach ($slides as $idx => $sl):
          $slImg = (string) ($sl['image'] ?? $business['cover_path'] ?? '');
          $slBtn = (string) ($sl['button_label'] ?: ($labels['shop_all'] ?? 'Shop collection'));
          $slLink = (string) ($sl['button_link'] ?: '/' . $slug . '/products');
        ?>
          <div class="sf-slide <?= $idx === 0 ? 'is-active' : '' ?>">
            <?php if ($slImg !== ''): ?><img src="<?= escape_html($slImg) ?>" alt="<?= escape_html((string) ($sl['headline'] ?? $storeName)) ?>" <?= $idx === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>><?php endif; ?>
            <div class="sf-slide-scrim">
              <div class="sf-slide-copy">
                <h1 class="sf-hero-title"><?= escape_html((string) ($sl['headline'] ?? $storeName)) ?></h1>
                <?php if (!empty($sl['text'])): ?><p class="sf-hero-copy"><?= escape_html((string) $sl['text']) ?></p><?php endif; ?>
                <div class="sf-hero-ctas">
                  <a href="<?= escape_html($slLink) ?>" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html($slBtn) ?></a>
                  <a href="/<?= escape_html($slug) ?>/products?collection=deals" class="sf-btn sf-btn-outline sf-btn-lg" style="color:#f8f5ef;border-color:rgba(248,245,239,0.7);"><?= escape_html((string) $sfContent['hero_cta_secondary']) ?></a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (count($slides) > 1): ?>
          <button type="button" class="sf-carousel-arrow sf-carousel-prev" aria-label="Previous slide">‹</button>
          <button type="button" class="sf-carousel-arrow sf-carousel-next" aria-label="Next slide">›</button>
          <div class="sf-carousel-dots">
            <?php foreach ($slides as $idx => $sl): ?><button type="button" class="sf-carousel-dot <?= $idx === 0 ? 'is-active' : '' ?>" aria-label="Slide <?= $idx + 1 ?>"></button><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($tiles !== []): ?>
        <div class="sf-promo-stack">
          <?php foreach ($tiles as $t): ?>
            <a href="<?= escape_html((string) ($t['link'] ?: '/' . $slug . '/products')) ?>" class="sf-promo-tile">
              <?php if (!empty($t['image'])): ?><img src="<?= escape_html((string) $t['image']) ?>" alt="" loading="lazy"><?php endif; ?>
              <div class="sf-promo-tile-inner">
                <strong><?= escape_html((string) ($t['title'] ?? '')) ?></strong>
                <?php if (!empty($t['subtitle'])): ?><span><?= escape_html((string) $t['subtitle']) ?></span><?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Visual Category Grid -->
<?php if (!empty($categoryTree)): ?>
<section class="sf-section-tight" data-mp-section="categories">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow"><?= escape_html((string) $sfContent['categories_eyebrow']) ?></span><h2 class="sf-h2"><?= escape_html((string) $sfContent['categories_heading']) ?></h2></div>
      <a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow"><?= escape_html((string) $sfContent['nav_products_label']) ?> →</a>
    </div>
    <div class="sf-cat-grid">
      <?php foreach (array_slice($categoryTree, 0, 6) as $rc): ?>
        <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-cat-tile" data-reveal>
          <div class="sf-cat-thumb">
            <?php if (!empty($rc['image_path'])): ?><img src="<?= escape_html((string) $rc['image_path']) ?>" alt="<?= escape_html((string) $rc['name']) ?>" loading="lazy"><?php endif; ?>
          </div>
          <span class="sf-cat-name"><?= escape_html((string) $rc['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Flash Sale Countdown Strip -->
<?php if (!empty($flashSale) && !empty($flashItems)): ?>
<section class="sf-section-tight">
  <div class="sf-container">
    <div class="sf-flash-wrap">
      <div class="sf-flash-head">
        <div class="sf-flash-title"><?= escape_html((string) ($flashSale['title'] ?: $sfContent['flash_heading'])) ?></div>
        <div class="sf-countdown" data-countdown-end="<?= escape_html((string) ($sfContent['flash_ends_at'] ?: $flashSale['ends_at'])) ?>">
          <span>Ends in</span>
          <span class="sf-cd-box" data-cd-h>00</span>:
          <span class="sf-cd-box" data-cd-m>00</span>:
          <span class="sf-cd-box" data-cd-s>00</span>
        </div>
        <a href="/<?= escape_html($slug) ?>/products?collection=deals" style="font-weight:700;font-size:13px;text-decoration:underline;"><?= escape_html($labels['view_all'] ?? 'View all') ?> →</a>
      </div>
      <div class="sf-flash-body">
        <div class="sf-row-scroll" id="sf-row-flash">
          <?php $showFlashBar = true; foreach ($flashItems as $product): require $cardView; endforeach; $showFlashBar = false; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Featured Products Grid -->
<?php if (!empty($featured)): ?>
<section class="sf-section" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow"><?= escape_html((string) $sfContent['featured_eyebrow']) ?></span><h2 class="sf-h2"><?= escape_html((string) ($sectionsByKey['featured_products']['headline'] ?: $sfContent['featured_heading'])) ?></h2></div>
      <a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow"><?= escape_html($labels['shop_all'] ?? 'Shop all') ?> →</a>
    </div>
    <div class="sf-grid">
      <?php foreach (array_slice($featured, 0, 8) as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Marquee Band -->
<?php if (trim((string) ($sfContent['utility_text'] ?? '')) !== ''): ?>
<div class="sf-marquee-band" aria-hidden="true">
  <div class="sf-marquee-track">
    <span><?= escape_html(str_repeat($storeName . ' · ' . $sfContent['utility_text'] . ' · ', 4)) ?></span>
  </div>
</div>
<?php endif; ?>

<!-- Horizontal Shelves -->
<?php
$shelves = [
    ['id' => 'deals', 'eyebrow' => (string) $sfContent['flash_eyebrow'], 'title' => (string) $sfContent['deals_heading'], 'link' => '?collection=deals', 'items' => $deals ?? []],
    ['id' => 'new', 'eyebrow' => (string) $sfContent['nav_new_label'], 'title' => (string) $sfContent['new_heading'], 'link' => '?collection=new', 'items' => $newArrivals ?? []],
    ['id' => 'best', 'eyebrow' => (string) $sfContent['featured_eyebrow'], 'title' => (string) $sfContent['best_heading'], 'link' => '?collection=bestsellers', 'items' => $bestSellers ?? []],
];
foreach ($shelves as $sh): if (empty($sh['items'])) continue; ?>
<section class="sf-section-tight">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow"><?= escape_html($sh['eyebrow']) ?></span><h2 class="sf-h2"><?= escape_html($sh['title']) ?></h2></div>
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="sf-row-nav">
          <button type="button" class="sf-icon-btn" data-row-scroll="sf-row-<?= $sh['id'] ?>" data-dir="-1" aria-label="Scroll left">‹</button>
          <button type="button" class="sf-icon-btn" data-row-scroll="sf-row-<?= $sh['id'] ?>" data-dir="1" aria-label="Scroll right">›</button>
        </div>
        <a href="/<?= escape_html($slug) ?>/products<?= $sh['link'] ?>" class="sf-link-arrow"><?= escape_html($labels['view_all'] ?? 'View all') ?> →</a>
      </div>
    </div>
    <div class="sf-row-scroll" id="sf-row-<?= $sh['id'] ?>">
      <?php foreach ($sh['items'] as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<!-- Gift Edit Split Band -->
<?php
$giftEyebrow = trim((string) ($sfContent['gift_eyebrow'] ?? ''));
$giftHeading = trim((string) ($sfContent['gift_heading'] ?? ''));
$giftText = trim((string) ($sfContent['gift_text'] ?? ''));
?>
<?php if (!empty($giftItems) && ($giftHeading !== '' || $giftText !== '')): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-split">
      <div>
        <?php if ($giftEyebrow !== ''): ?><span class="sf-eyebrow"><?= escape_html($giftEyebrow) ?></span><?php endif; ?>
        <?php if ($giftHeading !== ''): ?><h2 class="sf-h2" style="margin-bottom:14px;"><?= escape_html($giftHeading) ?></h2><?php endif; ?>
        <?php if ($giftText !== ''): ?><p class="sf-muted" style="max-width:44ch;margin-bottom:22px;"><?= escape_html($giftText) ?></p><?php endif; ?>
        <a href="<?= escape_html((string) ($sfContent['gift_button_link'] ?: '/' . $slug . '/products?collection=gifts')) ?>" class="sf-btn sf-btn-primary"><?= escape_html((string) ($sfContent['gift_button_label'] ?: 'Shop gifts')) ?></a>
      </div>
      <div class="sf-grid" style="grid-template-columns:repeat(2,1fr);">
        <?php foreach (array_slice($giftItems, 0, 2) as $product): require $cardView; endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php elseif (!empty($giftItems) && !empty($isPreview)): ?>
<section class="sf-section-tight"><div class="sf-container"><?= editor_prompt_html('Add a gift band heading or text in Storefront content to show your gift collection.', true) ?></div></section>
<?php endif; ?>

<!-- Category Horizontal Rows (up to 4) -->
<?php foreach ($categoryRows ?? [] as $idx => $cr): ?>
<section class="sf-section-tight">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow"><?= escape_html((string) $sfContent['categories_eyebrow']) ?></span><h2 class="sf-h2"><?= escape_html((string) $cr['category']['name']) ?></h2></div>
      <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $cr['category']['slug']) ?>" class="sf-link-arrow"><?= escape_html($labels['view_all'] ?? 'View all') ?> →</a>
    </div>
    <div class="sf-row-scroll" id="sf-row-cat-<?= $idx ?>">
      <?php foreach ($cr['items'] as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<!-- Brand Story Split -->
<?php $storyBody = trim((string) ($sfContent['story_text'] !== '' ? $sfContent['story_text'] : ($business['about_text'] ?? ''))); ?>
<?php if ($storyBody !== ''): ?>
<section class="sf-section" data-mp-section="about">
  <div class="sf-container">
    <div class="sf-split">
      <?php if (!empty($business['cover_path'])): ?>
      <div class="sf-split-media">
        <img src="<?= escape_html((string) $business['cover_path']) ?>" alt="<?= escape_html($storeName) ?>" loading="lazy">
      </div>
      <?php endif; ?>
      <div>
        <span class="sf-eyebrow"><?= escape_html((string) $sfContent['story_eyebrow']) ?></span>
        <h2 class="sf-h2" style="margin-bottom:14px;"><?= escape_html((string) $sfContent['story_heading']) ?></h2>
        <p class="sf-muted" style="max-width:52ch;margin-bottom:20px;"><?= escape_html(mb_substr($storyBody, 0, 420)) ?></p>
        <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-outline"><?= escape_html((string) $sfContent['story_button_label']) ?></a>
      </div>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight" data-mp-section="about"><div class="sf-container"><?= editor_prompt_html('Add your About / brand story text in Dashboard → Content.', true) ?></div></section>
<?php endif; ?>

<!-- Approved Reviews Only -->
<?php if (!empty($reviews)): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow"><?= escape_html((string) $sfContent['reviews_eyebrow']) ?></span><h2 class="sf-h2"><?= escape_html((string) $sfContent['reviews_heading']) ?></h2></div>
    </div>
    <div class="sf-reviews-grid">
      <?php foreach ($reviews as $rv): ?>
        <article class="sf-review-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <span class="sf-stars" aria-hidden="true"><?= str_repeat('★', (int) $rv['rating']) . str_repeat('☆', max(0, 5 - (int) $rv['rating'])) ?></span>
            <?php if (!empty($rv['is_sample'])): ?><span class="sf-tag">Sample review</span>
            <?php elseif (!empty($rv['is_verified_buyer'])): ?><span class="sf-tag">Verified buyer</span><?php endif; ?>
          </div>
          <?php if (!empty($rv['title'])): ?><strong style="display:block;margin-bottom:4px;"><?= escape_html((string) $rv['title']) ?></strong><?php endif; ?>
          <p class="sf-muted" style="margin:0 0 10px;font-size:14px;"><?= escape_html((string) $rv['body']) ?></p>
          <div style="font-size:12.5px;font-weight:600;"><?= escape_html((string) $rv['author_name']) ?></div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Trust Strip -->
<?php $trustItems = get_populated_trust_items($sfContent); ?>
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid">
      <?php foreach ($trustItems as $ti): ?>
        <div class="sf-trust-item"><?php if ($ti['title'] !== ''): ?><strong><?= escape_html($ti['title']) ?></strong><?php endif; ?><?php if ($ti['text'] !== ''): ?><span><?= escape_html($ti['text']) ?></span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight" data-mp-section="trust_strip"><div class="sf-container"><?= editor_prompt_html('Add trust highlights (delivery, payment, support) in Dashboard → Content.', true) ?></div></section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
