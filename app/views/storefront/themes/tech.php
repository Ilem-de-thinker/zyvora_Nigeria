<?php
declare(strict_types=1);
/**
 * Purpose: Tech storefront home — precision spec-showcase Bento hero (one hero product spotlight + 3 docked KPI
 *          spec tiles), feature blocks, specification highlights table, and Space Grotesk + IBM Plex Sans.
 * Security notes: Zero hardcoded brand colours; strictly uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$sfContent = get_storefront_content($business);
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$flagship = $allItems[0] ?? null;

$leadImg = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) (($flagship['image_path'] ?? '') ?: ($business['cover_path'] ?? ''));
$leadTitle = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) (($flagship['name'] ?? '') ?: $storeName);
$leadText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$leadPrice = isset($flagship['price_kobo']) && (int) $flagship['price_kobo'] > 0 ? format_naira((int) $flagship['price_kobo']) : '';
$trustItems = get_populated_trust_items($sfContent);
$leadBtn = trim((string) ($heroSec['button_label'] ?? '')) !== '' ? (string) $heroSec['button_label'] : 'View Specifications';
$leadLink = !empty($flagship['slug']) ? '/' . $slug . '/product/' . rawurlencode((string) $flagship['slug']) : '/' . $slug . '/products';
ob_start();
?>
<!-- Precision Bento Spec-Showcase Hero -->
<section class="sf-tc-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-tc-bento">
      <div class="sf-tc-spotlight">
        <div class="sf-tc-spot-copy">
          <span class="sf-tc-chip">FLAGSHIP RELEASE</span>
          <h1 class="sf-tc-title" data-mp-field="headline"><?= escape_html($leadTitle) ?></h1>
          <?php if ($leadText !== ''): ?><p class="sf-tc-lead" data-mp-field="text"><?= escape_html($leadText) ?></p><?php endif; ?>
          <?php if ($leadPrice !== ''): ?>
            <div class="sf-tc-price sf-num"><?= escape_html($leadPrice) ?></div>
          <?php endif; ?>
          <div class="sf-tc-ctas">
            <a href="<?= escape_html($leadLink) ?>" class="sf-btn sf-btn-primary"><?= escape_html($leadBtn) ?></a>
            <a href="/<?= escape_html($slug) ?>/products" class="sf-btn sf-btn-outline"><?= escape_html((string) ($sfContent['tc_all_models'] ?? 'All Models')) ?></a>
          </div>
        </div>
        <?php if ($leadImg !== ''): ?>
        <div class="sf-tc-spot-media">
          <img src="<?= escape_html($leadImg) ?>" alt="<?= escape_html($leadTitle) ?>" fetchpriority="high" data-mp-field="image">
        </div>
        <?php elseif (!empty($isPreview)): ?>
          <?= editor_prompt_html('Add a featured product photo or cover image in the Page Editor.', true) ?>
        <?php endif; ?>
      </div>

      <?php if (count($allItems) > 0 || $trustItems !== []): ?>
      <div class="sf-tc-kpis">
        <?php if (count($allItems) > 0): ?>
        <div class="sf-tc-kpi-tile">
          <span class="sf-tc-kpi-label">CATALOG</span>
          <strong class="sf-tc-kpi-val sf-num"><?= count($allItems) ?></strong>
          <span class="sf-tc-kpi-sub"><?= count($allItems) === 1 ? 'Product listed' : 'Products listed' ?></span>
        </div>
        <?php endif; ?>
        <?php foreach (array_slice($trustItems, 0, 2) as $ti): ?>
        <div class="sf-tc-kpi-tile">
          <?php if ($ti['title'] !== ''): ?><strong class="sf-tc-kpi-val"><?= escape_html($ti['title']) ?></strong><?php endif; ?>
          <?php if ($ti['text'] !== ''): ?><span class="sf-tc-kpi-sub"><?= escape_html($ti['text']) ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Feature Matrix Grid -->
<?php if ($allItems !== [] || !empty($isPreview)): ?>
<section class="sf-section-tight" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-tc-bar-head">
      <div><span class="sf-tc-chip"><?= escape_html((string) ($sfContent['tc_lineup_chip'] ?? 'LINEUP')) ?></span><h2 class="sf-tc-h2"><?= escape_html((string) ($sectionsByKey['featured_products']['headline'] ?: ($sfContent['tc_compare_heading'] ?? 'Compare models'))) ?></h2></div>
      <?php if ($allItems !== []): ?><a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['tc_full_catalog'] ?? 'Full catalog')) ?> →</a><?php endif; ?>
    </div>
    <?php if ($allItems !== []): ?>
      <div class="sf-tc-grid">
        <?php foreach (array_slice($allItems, 0, 8) as $product): require $cardView; endforeach; ?>
      </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add products from your dashboard to display specifications and comparisons.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Specification Highlights Comparison Table -->
<?php if (count($allItems) >= 2): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-tc-bar-head">
      <div><span class="sf-tc-chip"><?= escape_html((string) ($sfContent['tc_specs_chip'] ?? 'SPECS AT A GLANCE')) ?></span><h2 class="sf-tc-h2"><?= escape_html((string) ($sfContent['tc_quick_compare'] ?? 'Quick comparison')) ?></h2></div>
    </div>
    <div class="sf-tc-table-wrap">
      <table class="sf-tc-table">
        <thead>
          <tr><th>Model</th><th>Price</th><th>Availability</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach (array_slice($allItems, 0, 5) as $cp): ?>
            <tr>
              <td><strong><?= escape_html((string) ($cp['name'] ?? '')) ?></strong></td>
              <td class="sf-num"><?= escape_html(format_naira((int) ($cp['price_kobo'] ?? 0))) ?></td>
              <td><?= (int) ($cp['is_available'] ?? 1) === 1 ? 'In stock' : 'Out of stock' ?></td>
              <td style="text-align:right;"><a href="/<?= escape_html($slug) ?>/product/<?= escape_html(rawurlencode((string) ($cp['slug'] ?? ''))) ?>" class="sf-link-arrow sf-accent-txt">Inspect →</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Trust Strip -->
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid sf-tc-trust">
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
