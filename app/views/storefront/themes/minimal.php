<?php
declare(strict_types=1);
/**
 * Purpose: Clean Minimal storefront home — catalog-first layout with compact intro strip, inline category
 *          filter pills at the very top, NO giant hero, and a dense orderly product grid with quick add.
 * Security notes: Zero hardcoded brand colours; strictly uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$leadTitle = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : $storeName;
$leadText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$sfContent = get_storefront_content($business);
$trustItems = get_populated_trust_items($sfContent);
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$itemCount = count($allItems);
ob_start();
?>
<!-- Compact Catalog-First Strip (Intentionally NO giant hero!) -->
<section class="sf-mn-top" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-mn-head-row">
      <div class="sf-mn-intro">
        <h1 class="sf-mn-title" data-mp-field="headline"><?= escape_html($leadTitle) ?></h1>
        <?php if ($leadText !== ''): ?>
          <p class="sf-mn-sub" data-mp-field="text"><?= escape_html($leadText) ?></p>
        <?php endif; ?>
      </div>
      <div class="sf-mn-meta">
        <span class="sf-mn-count sf-num"><?= $itemCount ?> <?= $itemCount === 1 ? 'item' : 'items' ?></span>
        <a href="/<?= escape_html($slug) ?>/products" class="sf-btn sf-btn-primary sf-btn-sm">Browse catalog →</a>
      </div>
    </div>

    <?php if (!empty($categoryTree)): ?>
      <nav class="sf-mn-pills" aria-label="Filter by category" data-mp-section="categories">
        <a href="/<?= escape_html($slug) ?>/products" class="sf-mn-pill is-active">All</a>
        <?php foreach (array_slice($categoryTree, 0, 10) as $rc): ?>
          <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-mn-pill"><?= escape_html((string) $rc['name']) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>
</section>

<!-- Immediate Dense Orderly Product Grid -->
<?php if ($allItems !== [] || !empty($isPreview)): ?>
<section class="sf-mn-catalog-sec" data-mp-section="featured_products">
  <div class="sf-container">
    <?php if ($allItems !== []): ?>
      <div class="sf-mn-grid">
        <?php foreach ($allItems as $product): require $cardView; endforeach; ?>
      </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add products in your dashboard to populate this catalog.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Compact Trust Bar -->
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid sf-mn-trust">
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
