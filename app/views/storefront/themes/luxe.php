<?php
declare(strict_types=1);
/**
 * Purpose: Luxe storefront home — whisper-quiet full-screen cinema hero, generous whitespace,
 *          two giant products per row, thin hairline outlines, and Cormorant Garamond + Jost typography.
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
$leadTitle = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $storeName);
$leadText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : (string) ($business['tagline'] ?? '');
$leadBtn = trim((string) ($heroSec['button_label'] ?? '')) !== '' ? (string) $heroSec['button_label'] : 'Discover Collection';
$leadLink = trim((string) ($heroSec['button_link'] ?? '')) !== '' ? (string) $heroSec['button_link'] : '/' . $slug . '/products';

$sfContent = get_storefront_content($business);
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$pairItems = array_slice($allItems, 0, 4);
$moreItems = array_slice($allItems, 4, 4);
ob_start();
?>
<!-- Full-Screen Quiet Cinema Hero (Edge-to-Edge Bleed, Centered Bottom Whisper CTA) -->
<section class="sf-lx-hero" data-mp-section="hero">
  <?php if ($leadImg !== ''): ?>
    <img src="<?= escape_html($leadImg) ?>" alt="<?= escape_html($leadTitle) ?>" class="sf-lx-hero-img" fetchpriority="high" data-mp-field="image">
  <?php else: ?>
    <div class="sf-lx-hero-fallback" aria-hidden="true"></div>
  <?php endif; ?>
  <div class="sf-lx-hero-scrim">
    <div class="sf-lx-hero-inner">
      <span class="sf-lx-eyebrow"><?= escape_html($storeName) ?></span>
      <h1 class="sf-lx-title" data-mp-field="headline"><?= escape_html($leadTitle) ?></h1>
      <?php if ($leadText !== ''): ?>
        <p class="sf-lx-sub" data-mp-field="text"><?= escape_html($leadText) ?></p>
      <?php endif; ?>
      <a href="<?= escape_html($leadLink) ?>" class="sf-lx-ghost-btn"><?= escape_html($leadBtn) ?></a>
    </div>
  </div>
</section>

<!-- Whisper-Quiet Statement -->
<?php
$lxStory = trim((string) ($sfContent['story_text'] !== '' ? $sfContent['story_text'] : ($business['about_text'] ?? '')));
$trustItems = get_populated_trust_items($sfContent);
?>
<?php if ($lxStory !== ''): ?>
<section class="sf-lx-statement">
  <div class="sf-container sf-lx-statement-inner">
    <span class="sf-lx-rule" aria-hidden="true"></span>
    <p><?= escape_html(mb_substr($lxStory, 0, 220)) ?></p>
    <span class="sf-lx-rule" aria-hidden="true"></span>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight"><div class="sf-container"><?= editor_prompt_html('Add your About / brand story in Dashboard → Content.', true) ?></div></section>
<?php endif; ?>

<!-- Two Giant Products Per Row (Generous Spacing) -->
<?php if ($pairItems !== [] || !empty($isPreview)): ?>
<section class="sf-lx-gallery-sec" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-lx-head">
      <span class="sf-eyebrow"><?= escape_html((string) ($sfContent['lx_collection_eyebrow'] ?? 'The Collection')) ?></span>
      <?php if ($pairItems !== []): ?><a href="/<?= escape_html($slug) ?>/products" class="sf-lx-link"><?= escape_html((string) ($sfContent['lx_view_all'] ?? 'View all pieces')) ?></a><?php endif; ?>
    </div>
    <?php if ($pairItems !== []): ?>
      <div class="sf-lx-two-col">
        <?php foreach ($pairItems as $product): require $cardView; endforeach; ?>
      </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add products from your dashboard to display your collection.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Refined Hairline Category Strip -->
<?php if (!empty($categoryTree)): ?>
<section class="sf-lx-cats-sec" data-mp-section="categories">
  <div class="sf-container">
    <div class="sf-lx-cats-row">
      <?php foreach (array_slice($categoryTree, 0, 6) as $rc): ?>
        <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-lx-cat-link"><?= escape_html((string) $rc['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Secondary Pair Grid -->
<?php if ($moreItems !== []): ?>
<section class="sf-lx-gallery-sec">
  <div class="sf-container">
    <div class="sf-lx-head">
      <span class="sf-eyebrow">Selected Editions</span>
      <a href="/<?= escape_html($slug) ?>/products" class="sf-lx-link">Explore archive</a>
    </div>
    <div class="sf-lx-two-col">
      <?php foreach ($moreItems as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Quiet Trust Line -->
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid sf-lx-trust">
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
