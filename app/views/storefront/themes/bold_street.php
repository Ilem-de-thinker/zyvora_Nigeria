<?php
declare(strict_types=1);
/**
 * Purpose: Bold Street storefront home — brutalist vertical poster hero (moving ticker + giant full-width Anton
 *          headline stacked ABOVE a stark NEW DROP strip + full-bleed drop visual frame), tight 4-col grid first.
 * Security notes: Zero hardcoded brand colours; strictly uses shared --sf-* tokens; all output escaped.
 */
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
    'button_label' => (string) (($heroSec['button_label'] ?? '') ?: 'SHOP THE DROP'),
    'button_link' => '/' . $slug . '/products',
]];
$lead = $slides[0];
$leadImg = (string) ($lead['image'] ?? $business['cover_path'] ?? '');
$leadBtn = (string) ($lead['button_label'] ?: 'SHOP THE DROP');
$leadLink = (string) ($lead['button_link'] ?: '/' . $slug . '/products');

$sfContent = get_storefront_content($business);
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];

$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$bsUtility = trim((string) ($sfContent['utility_text'] ?? ''));
$tickerText = strtoupper($storeName . ($bsUtility !== '' ? '  ★  ' . $bsUtility : '') . '  ★  ');
$bsStory = trim((string) ($sfContent['story_text'] !== '' ? $sfContent['story_text'] : ($business['about_text'] ?? ($business['tagline'] ?? ''))));
$trustItems = get_populated_trust_items($sfContent);
ob_start();
?>
<!-- High-Contrast Moving Ticker Banner -->
<div class="sf-bs-ticker" aria-hidden="true">
  <div class="sf-bs-ticker-track">
    <span><?= escape_html(str_repeat($tickerText, 6)) ?></span>
  </div>
</div>

<!-- Brutalist Stacked Poster Hero (Giant Full-Width Type → Drop Action Bar → Visual Strip) -->
<section class="sf-bs-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-bs-poster">
      <div class="sf-bs-poster-top">
        <span class="sf-bs-drop-badge"><?= escape_html($storeName) ?></span>
        <?php if ($bsUtility !== ''): ?><span class="sf-bs-poster-meta"><?= escape_html($bsUtility) ?></span><?php endif; ?>
      </div>
      <h1 class="sf-bs-poster-title" data-mp-field="headline"><?= escape_html((string) ($lead['headline'] ?? $storeName)) ?></h1>
      <div class="sf-bs-action-strip">
        <?php if (!empty($lead['text'])): ?>
          <p class="sf-bs-lead" data-mp-field="text"><?= escape_html((string) $lead['text']) ?></p>
        <?php endif; ?>
        <div class="sf-bs-cta-row">
          <a href="<?= escape_html($leadLink) ?>" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html($leadBtn) ?></a>
          <a href="/<?= escape_html($slug) ?>/products?collection=deals" class="sf-btn sf-btn-outline sf-btn-lg">TOP DEALS</a>
        </div>
      </div>
      <?php if ($leadImg !== ''): ?>
        <div class="sf-bs-poster-media">
          <img src="<?= escape_html($leadImg) ?>" alt="<?= escape_html((string) ($lead['headline'] ?? $storeName)) ?>" fetchpriority="high" data-mp-field="image">
          <span class="sf-bs-media-stamp">DROP 01</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Hard-Edged Tight Product Grid (Immediately After Poster) -->
<?php if ($allItems !== [] || !empty($isPreview)): ?>
<section class="sf-bs-grid-sec" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-bs-bar-head">
      <h2 class="sf-bs-h2"><?= escape_html((string) ($sectionsByKey['featured_products']['headline'] ?: ($sfContent['bs_drop_heading'] ?? 'LATEST DROP'))) ?></h2>
      <?php if ($allItems !== []): ?><a href="/<?= escape_html($slug) ?>/products" class="sf-btn sf-btn-outline sf-btn-sm"><?= escape_html((string) ($sfContent['bs_all_items'] ?? 'ALL ITEMS')) ?> →</a><?php endif; ?>
    </div>
    <?php if ($allItems !== []): ?>
      <div class="sf-bs-grid">
        <?php foreach (array_slice($allItems, 0, 12) as $product): require $cardView; endforeach; ?>
      </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add products from your dashboard to display your catalog.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Hard-Edged Category Filter Blocks -->
<?php if (!empty($categoryTree)): ?>
<section class="sf-bs-cats-sec" data-mp-section="categories">
  <div class="sf-container">
    <div class="sf-bs-bar-head"><h2 class="sf-bs-h2"><?= escape_html((string) ($sfContent['bs_shop_by_line'] ?? 'SHOP BY LINE')) ?></h2></div>
    <div class="sf-bs-cats-grid">
      <?php foreach (array_slice($categoryTree, 0, 6) as $rc): ?>
        <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-bs-cat-tile">
          <span><?= escape_html((string) $rc['name']) ?></span>
          <span aria-hidden="true">→</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Flash Sale Countdown Bar -->
<?php if (!empty($flashSale) && !empty($flashItems)): ?>
<section class="sf-bs-flash-sec">
  <div class="sf-container">
    <div class="sf-flash-wrap">
      <div class="sf-flash-head">
        <div class="sf-flash-title"><?= escape_html(strtoupper((string) ($flashSale['title'] ?: 'FLASH DROP'))) ?></div>
        <div class="sf-countdown" data-countdown-end="<?= escape_html((string) ($sfContent['flash_ends_at'] ?: $flashSale['ends_at'])) ?>">
          <span class="sf-cd-box" data-cd-h>00</span>:
          <span class="sf-cd-box" data-cd-m>00</span>:
          <span class="sf-cd-box" data-cd-s>00</span>
        </div>
      </div>
      <div class="sf-flash-body">
        <div class="sf-bs-grid">
          <?php $showFlashBar = true; foreach (array_slice($flashItems, 0, 4) as $product): require $cardView; endforeach; $showFlashBar = false; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Bold Manifesto & Trust Strip -->
<?php if ($bsStory !== '' || $trustItems !== [] || !empty($isPreview)): ?>
<section class="sf-bs-manifesto-sec" data-mp-section="about">
  <div class="sf-container">
    <?php if ($bsStory !== ''): ?>
    <div class="sf-bs-manifesto">
      <div>
        <span class="sf-bs-drop-badge">THE BRAND</span>
        <h2 class="sf-bs-h2" style="margin-top:12px;"><?= escape_html($storeName) ?></h2>
      </div>
      <div>
        <p class="sf-bs-lead"><?= escape_html(mb_substr($bsStory, 0, 320)) ?></p>
        <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-primary">ABOUT US →</a>
      </div>
    </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add your About / brand story in Dashboard → Content.', true) ?>
    <?php endif; ?>
    <?php if ($trustItems !== []): ?>
    <div class="sf-trust-grid sf-bs-trust">
      <?php foreach ($trustItems as $ti): ?>
        <div class="sf-trust-item"><?php if ($ti['title'] !== ''): ?><strong><?= escape_html($ti['title']) ?></strong><?php endif; ?><?php if ($ti['text'] !== ''): ?><span><?= escape_html($ti['text']) ?></span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
    <?php elseif (!empty($isPreview)): ?>
      <?= editor_prompt_html('Add trust highlights in Dashboard → Content.', true) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
