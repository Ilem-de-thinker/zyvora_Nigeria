<?php
declare(strict_types=1);
/**
 * Purpose: Warm Artisan storefront home — organic arch-framed split hero, soft rounded shapes,
 *          Lora + Nunito Sans pairing, maker's story band, and large rounded collection cards.
 * Security notes: Zero hardcoded brand colours; strictly uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$leadImg = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) ($business['cover_path'] ?? '');
$leadTitle = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : $storeName;
$leadText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$leadBtn = trim((string) ($heroSec['button_label'] ?? '')) !== '' ? (string) $heroSec['button_label'] : 'Shop collection';
$leadLink = trim((string) ($heroSec['button_link'] ?? '')) !== '' ? (string) $heroSec['button_link'] : '/' . $slug . '/products';

$sfContent = get_storefront_content($business);
$trustItems = get_populated_trust_items($sfContent);
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$storyText = trim((string) ($sfContent['story_text'] !== '' ? $sfContent['story_text'] : ($business['about_text'] ?? '')));
ob_start();
?>
<!-- Organic Arch Split Hero -->
<section class="sf-ar-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-ar-hero">
      <div class="sf-ar-hero-copy">
        <?php if (!empty($business['category'])): ?><span class="sf-ar-badge"><?= escape_html((string) $business['category']) ?></span><?php endif; ?>
        <h1 class="sf-ar-title" data-mp-field="headline"><?= escape_html($leadTitle) ?></h1>
        <?php if ($leadText !== ''): ?><p class="sf-ar-lead" data-mp-field="text"><?= escape_html($leadText) ?></p><?php endif; ?>
        <div class="sf-ar-ctas">
          <a href="<?= escape_html($leadLink) ?>" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html($leadBtn) ?></a>
          <?php if ($storyText !== ''): ?><a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-outline sf-btn-lg">About us</a><?php endif; ?>
        </div>
      </div>
      <div class="sf-ar-arch-wrap">
        <div class="sf-ar-arch">
          <?php if ($leadImg !== ''): ?>
            <img src="<?= escape_html($leadImg) ?>" alt="<?= escape_html($leadTitle) ?>" fetchpriority="high" data-mp-field="image">
          <?php else: ?>
            <div class="sf-ar-arch-fallback" aria-hidden="true"><span><?= escape_html($storeName) ?></span></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Large Rounded Collection Cards -->
<?php if (!empty($categoryTree)): ?>
<section class="sf-section-tight" data-mp-section="categories">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow sf-accent-txt">Collections</span><h2 class="sf-ar-h2">Shop by craft</h2></div>
    </div>
    <div class="sf-ar-col-grid">
      <?php foreach (array_slice($categoryTree, 0, 4) as $rc): ?>
        <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-ar-col-card">
          <div class="sf-ar-col-img">
            <?php if (!empty($rc['image_path'])): ?><img src="<?= escape_html((string) $rc['image_path']) ?>" alt="<?= escape_html((string) $rc['name']) ?>" loading="lazy"><?php endif; ?>
          </div>
          <span class="sf-ar-col-name"><?= escape_html((string) $rc['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Soft Rounded Product Showcase -->
<?php if ($allItems !== [] || !empty($isPreview)): ?>
<section class="sf-section" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) ($sfContent['ar_eyebrow'] ?? 'Fresh from the Studio')) ?></span><h2 class="sf-ar-h2"><?= escape_html((string) ($sectionsByKey['featured_products']['headline'] ?: ($sfContent['ar_featured_heading'] ?? 'Featured pieces'))) ?></h2></div>
      <?php if ($allItems !== []): ?><a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['label_view_all'] ?? 'View all')) ?> →</a><?php endif; ?>
    </div>
    <?php if ($allItems !== []): ?>
      <div class="sf-ar-grid">
        <?php foreach (array_slice($allItems, 0, 8) as $product): require $cardView; endforeach; ?>
      </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add products from your dashboard to display your showcase.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Maker's Story Band -->
<?php if ($storyText !== ''): ?>
<section class="sf-section sf-section-alt sf-ar-story-sec" data-mp-section="about">
  <div class="sf-container">
    <div class="sf-ar-story-card">
      <span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) $sfContent['story_eyebrow']) ?></span>
      <h2 class="sf-ar-h2"><?= escape_html((string) $sfContent['story_heading']) ?></h2>
      <p class="sf-ar-story-body"><?= escape_html(mb_substr($storyText, 0, 420)) ?></p>
      <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-outline"><?= escape_html((string) $sfContent['story_button_label']) ?></a>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight" data-mp-section="about"><div class="sf-container"><?= editor_prompt_html('Add your About / maker story in Dashboard → Content.', true) ?></div></section>
<?php endif; ?>

<!-- Trust Strip -->
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid sf-ar-trust">
      <?php foreach ($trustItems as $ti): ?>
        <div class="sf-trust-item"><?php if ($ti['title'] !== ''): ?><strong><?= escape_html($ti['title']) ?></strong><?php endif; ?><?php if ($ti['text'] !== ''): ?><span><?= escape_html($ti['text']) ?></span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight" data-mp-section="trust_strip"><div class="sf-container"><?= editor_prompt_html('Add trust highlights in Dashboard → Content.', true) ?></div></section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
