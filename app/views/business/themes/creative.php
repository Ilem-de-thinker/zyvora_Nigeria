<?php
declare(strict_types=1);
/**
 * Purpose: Creative Studio business theme — kinetic typographic statement hero spanning full width,
 *          staggered 2-tile portfolio mosaic above the fold, bold case studies, and Syne + Manrope pairing.
 * Security notes: Zero shopping cart; zero hardcoded brand colours; uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Studio');
$csrf = $_SESSION['csrf_token'] ?? '';
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$heroHeadline = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $bizName);
$heroText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$heroImage = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) ($business['cover_path'] ?? '');
$pfList = is_array($portfolio ?? null) ? $portfolio : [];
$mosaicA = $pfList[0]['image_path'] ?? $heroImage;
$mosaicB = $pfList[1]['image_path'] ?? ($services[0]['image_path'] ?? '');
$sfContent = is_array($sfContent ?? null) ? $sfContent : get_storefront_content($business);
ob_start();
?>
<!-- Oversized Typographic Manifesto Hero + Staggered Offset Portfolio Mosaic -->
<section class="sf-cr-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-cr-top">
      <span class="sf-cr-tag">STUDIO // <?= date('Y') ?></span>
      <a href="/<?= escape_html($slug) ?>/booking" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['biz_cr_start_project'] ?? 'Start a project')) ?> ↗</a>
    </div>
    <h1 class="sf-cr-title" data-mp-field="headline"><?= escape_html($heroHeadline) ?></h1>
    <div class="sf-cr-hero-bottom">
      <?php if ($heroText !== ''): ?>
        <p class="sf-cr-lead" data-mp-field="text"><?= escape_html($heroText) ?></p>
      <?php elseif (!empty($isPreview)): ?>
        <?= editor_prompt_html('Add your studio tagline in Settings.', true) ?>
      <?php endif; ?>
      <div class="sf-cr-ctas">
        <a href="/<?= escape_html($slug) ?>/portfolio" class="sf-btn sf-btn-primary"><?= escape_html((string) ($sfContent['biz_cr_explore_cta'] ?? 'Explore Work')) ?></a>
        <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-outline"><?= escape_html((string) ($sfContent['biz_cr_book_cta'] ?? 'Book a Call')) ?></a>
      </div>
    </div>

    <?php if ($mosaicA !== '' || $mosaicB !== ''): ?>
    <div class="sf-cr-mosaic">
      <?php if ($mosaicA !== ''): ?>
      <div class="sf-cr-tile is-tall">
        <img src="<?= escape_html($mosaicA) ?>" alt="<?= escape_html($bizName) ?>" fetchpriority="high" data-mp-field="image">
        <?php if (!empty($pfList[0]['title'])): ?><span class="sf-cr-tile-cap"><?= escape_html((string) $pfList[0]['title']) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ($mosaicB !== ''): ?>
      <div class="sf-cr-tile is-offset">
        <img src="<?= escape_html($mosaicB) ?>" alt="<?= escape_html((string) ($pfList[1]['title'] ?? $bizName)) ?>" loading="lazy">
        <?php if (!empty($pfList[1]['title'])): ?><span class="sf-cr-tile-cap"><?= escape_html((string) $pfList[1]['title']) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php elseif (!empty($isPreview)): ?>
      <div style="margin-top:16px;"><?= editor_prompt_html('Add portfolio projects or a hero image to populate your showcase.', true) ?></div>
    <?php endif; ?>
  </div>
</section>

<!-- Large Asymmetric Portfolio / Case Study Grid -->
<?php if ($pfList !== []): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-cr-head">
      <h2 class="sf-cr-h2"><?= escape_html((string) ($sfContent['biz_cr_work_heading'] ?? 'Selected Works')) ?></h2>
      <a href="/<?= escape_html($slug) ?>/portfolio" class="sf-link-arrow sf-accent-txt"><?= escape_html((string) ($sfContent['biz_cr_all_projects'] ?? 'All projects')) ?> ↗</a>
    </div>
    <div class="sf-cr-work-grid">
      <?php foreach (array_slice($pfList, 0, 6) as $idx => $pf):
        $pfLink = '/' . rawurlencode($slug) . '/portfolio/' . rawurlencode((string) (($pf['slug'] ?? '') !== '' ? $pf['slug'] : $pf['id']));
      ?>
        <a href="<?= escape_html($pfLink) ?>" class="sf-cr-work-card <?= $idx % 3 === 0 ? 'is-wide' : '' ?>">
          <div class="sf-cr-work-img">
            <?php if (!empty($pf['image_path'])): ?><img src="<?= escape_html((string) $pf['image_path']) ?>" alt="<?= escape_html((string) $pf['title']) ?>" loading="lazy"><?php endif; ?>
          </div>
          <div class="sf-cr-work-meta">
            <strong><?= escape_html((string) $pf['title']) ?></strong>
            <span><?= escape_html((string) ($pf['category'] ?? 'Case study')) ?> ↗</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Bold Disciplines / Services List -->
<?php if (!empty($services)): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-cr-head">
      <h2 class="sf-cr-h2">Disciplines</h2>
      <a href="/<?= escape_html($slug) ?>/services" class="sf-link-arrow sf-accent-txt">Packages ↗</a>
    </div>
    <div class="sf-cr-disc-list">
      <?php foreach ($services as $sv): ?>
        <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>" class="sf-cr-disc-row">
          <span class="sf-cr-disc-name"><?= escape_html((string) $sv['name']) ?></span>
          <span class="sf-cr-disc-price sf-num"><?= (int) ($sv['price_kobo'] ?? 0) > 0 ? escape_html(format_naira((int) $sv['price_kobo'])) : 'Custom' ?></span>
          <span aria-hidden="true">↗</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Project Brief CTA -->
<section class="sf-section sf-section-alt">
  <div class="sf-container sf-cr-cta-band">
    <h2 class="sf-cr-h2">Have a project in mind?</h2>
    <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html((string) ($sfContent['biz_cr_start_project'] ?? 'Start a project')) ?> ↗</a>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
