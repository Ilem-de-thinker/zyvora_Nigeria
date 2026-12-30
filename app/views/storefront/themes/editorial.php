<?php
declare(strict_types=1);
/**
 * Purpose: Editorial storefront home — centered magazine masthead cover ABOVE a full-width feature photo
 *          with overlapping bottom-left pull-quote card, interleaved essay + products, and numbered departments.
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
    'button_label' => (string) (($heroSec['button_label'] ?? '') ?: 'Read & Shop'),
    'button_link' => '/' . $slug . '/products',
]];
$lead = $slides[0];
$leadImg = (string) (($lead['image'] ?? '') ?: ($business['cover_path'] ?? ''));
$leadBtn = (string) (($lead['button_label'] ?? '') ?: 'Read & Shop');
$leadLink = (string) (($lead['button_link'] ?? '') ?: '/' . $slug . '/products');

$sfContent = get_storefront_content($business);
$labels = get_storefront_wording($business, is_array($i18n ?? null) ? $i18n : get_storefront_i18n((string) ($lang ?? 'en')));
$cardView = dirname(__DIR__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];

$allItems = is_array($featured ?? null) && $featured !== [] ? $featured : (is_array($newArrivals ?? null) ? $newArrivals : []);
$rowA = array_slice($allItems, 0, 2);
$rowB = array_slice($allItems, 2, 4);
$rowC = array_slice($allItems, 6, 6);
$storyText = trim((string) ($sfContent['story_text'] !== '' ? $sfContent['story_text'] : ($business['about_text'] ?? '')));
$trustItems = get_populated_trust_items($sfContent);
ob_start();
?>
<!-- Issue Dateline -->
<div class="sf-ed-dateline">
  <div class="sf-container sf-ed-dateline-inner">
    <span><?= escape_html($storeName) ?> · Vol. <?= date('Y') ?></span>
    <span>The Curated Edit</span>
    <a href="/<?= escape_html($slug) ?>/products"><?= escape_html($labels['shop_all'] ?? 'Browse all') ?> →</a>
  </div>
</div>

<!-- Centered Magazine Cover Masthead + Full-Width Feature Photo with Overlapping Inset Card -->
<section class="sf-ed-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <header class="sf-ed-cover-head">
      <span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) ($sfContent['ed_cover_eyebrow'] ?? 'Featured Cover Story')) ?></span>
      <h1 class="sf-ed-headline" data-mp-field="headline"><?= escape_html((string) ($lead['headline'] ?? $storeName)) ?></h1>
      <?php if (!empty($lead['text'])): ?>
        <p class="sf-ed-lead" data-mp-field="text"><?= escape_html((string) $lead['text']) ?></p>
      <?php endif; ?>
    </header>

    <div class="sf-ed-cover-stage">
      <div class="sf-ed-cover-media">
        <?php if ($leadImg !== ''): ?>
          <img src="<?= escape_html($leadImg) ?>" alt="<?= escape_html((string) ($lead['headline'] ?? $storeName)) ?>" fetchpriority="high" data-mp-field="image">
        <?php elseif (!empty($isPreview)): ?>
          <?= editor_prompt_html('Add a cover photo in the Page Editor to feature your hero image.', true) ?>
        <?php endif; ?>
      </div>
      <div class="sf-ed-cover-card">
        <?php if ($storyText !== ''): ?>
          <span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) ($sfContent['ed_selection_eyebrow'] ?? "Editor's Selection")) ?></span>
          <p class="sf-ed-cover-quote">“<?= escape_html(mb_substr($storyText, 0, 120)) ?>”</p>
        <?php elseif (!empty($isPreview)): ?>
          <?= editor_prompt_html('Add your About / brand story in Dashboard → Content.', true) ?>
        <?php endif; ?>
        <div class="sf-ed-hero-actions">
          <a href="<?= escape_html($leadLink) ?>" class="sf-btn sf-btn-primary"><?= escape_html($leadBtn) ?></a>
          <?php if ($storyText !== ''): ?><a href="/<?= escape_html($slug) ?>/about" class="sf-link-arrow sf-accent-txt">Read story →</a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Editorial Feature: Essay Column Mixed with 2 Highlighted Products -->
<?php if ($storyText !== '' || $rowA !== [] || !empty($isPreview)): ?>
<section class="sf-section sf-section-alt sf-ed-mix-sec" data-mp-section="featured_products">
  <div class="sf-container">
    <div class="sf-ed-mix">
      <article class="sf-ed-essay" data-reveal>
        <span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) ($sfContent['ed_note_eyebrow'] ?? "Editor's Note")) ?></span>
        <h2 class="sf-ed-subhead"><?= escape_html((string) ($sectionsByKey['featured_products']['headline'] ?: $sfContent['featured_heading'])) ?></h2>
        <?php if ($storyText !== ''): ?>
          <p class="sf-ed-dropcap"><?= escape_html(mb_substr($storyText, 0, 340)) ?></p>
        <?php elseif (!empty($isPreview)): ?>
          <?= editor_prompt_html('Add your brand story in Dashboard → Content.', true) ?>
        <?php endif; ?>
        <?php if ($rowA !== []): ?><a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['label_shop_all'] ?? 'Shop all')) ?> →</a><?php endif; ?>
      </article>
      <?php if ($rowA !== []): ?>
      <div class="sf-ed-pair">
        <?php foreach ($rowA as $product): require $cardView; endforeach; ?>
      </div>
      <?php elseif (!empty($isPreview)): ?>
        <?= editor_prompt_html('Add products from your dashboard to fill this magazine spread.', true) ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Numbered Departments Index -->
<?php if (!empty($categoryTree)): ?>
<section class="sf-section-tight sf-ed-cats-sec" data-mp-section="categories">
  <div class="sf-container">
    <div class="sf-ed-cats-head"><span class="sf-eyebrow">Departments</span></div>
    <div class="sf-ed-cats-list">
      <?php foreach (array_slice($categoryTree, 0, 8) as $idx => $rc): ?>
        <a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $rc['slug']) ?>" class="sf-ed-cat-row">
          <span class="sf-ed-cat-num sf-num"><?= sprintf('%02d', $idx + 1) ?></span>
          <span class="sf-ed-cat-name"><?= escape_html((string) $rc['name']) ?></span>
          <span class="sf-ed-cat-arrow" aria-hidden="true">↗</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Magazine Product Spread -->
<?php if ($rowB !== []): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-ed-spread-head">
      <h2 class="sf-ed-subhead">In This Issue</h2>
      <a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['label_view_all'] ?? ($labels['view_all'] ?? 'View all'))) ?> →</a>
    </div>
    <div class="sf-ed-spread-grid">
      <?php foreach ($rowB as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Pull Quote Band -->
<?php $pullQuote = trim((string) ($business['tagline'] ?? '')); ?>
<?php if ($pullQuote !== ''): ?>
<section class="sf-section sf-section-alt sf-ed-quote-sec" data-mp-section="about">
  <div class="sf-container sf-ed-quote-wrap">
    <span class="sf-eyebrow sf-accent-txt"><?= escape_html((string) $sfContent['story_eyebrow']) ?></span>
    <blockquote class="sf-ed-quote">“<?= escape_html(mb_substr($pullQuote, 0, 180)) ?>”</blockquote>
    <a href="/<?= escape_html($slug) ?>/about" class="sf-btn sf-btn-outline"><?= escape_html((string) $sfContent['story_button_label']) ?></a>
  </div>
</section>
<?php endif; ?>

<!-- Archive Grid -->
<?php if ($rowC !== []): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-ed-spread-head">
      <h2 class="sf-ed-subhead">More from the Archive</h2>
      <a href="/<?= escape_html($slug) ?>/products" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['label_shop_all'] ?? ($labels['shop_all'] ?? 'Shop all'))) ?> →</a>
    </div>
    <div class="sf-grid sf-ed-archive-grid">
      <?php foreach ($rowC as $product): require $cardView; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Reader Notes (Reviews) -->
<?php if (!empty($reviews)): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-ed-spread-head"><h2 class="sf-ed-subhead"><?= escape_html((string) $sfContent['reviews_heading']) ?></h2></div>
    <div class="sf-ed-reviews">
      <?php foreach (array_slice($reviews, 0, 3) as $rv): ?>
        <article class="sf-ed-review-item">
          <div class="sf-stars sf-accent-txt" aria-hidden="true"><?= str_repeat('★', (int) $rv['rating']) . str_repeat('☆', max(0, 5 - (int) $rv['rating'])) ?></div>
          <p class="sf-ed-review-body">“<?= escape_html((string) $rv['body']) ?>”</p>
          <span class="sf-eyebrow">— <?= escape_html((string) $rv['author_name']) ?></span>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Hairline Trust Strip -->
<?php if ($trustItems !== []): ?>
<section class="sf-section-tight" data-mp-section="trust_strip">
  <div class="sf-container">
    <div class="sf-trust-grid sf-ed-trust">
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
