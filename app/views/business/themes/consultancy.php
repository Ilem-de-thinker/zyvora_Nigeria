<?php
declare(strict_types=1);
/**
 * Purpose: Consultancy business theme — executive briefing split hero, structured services list,
 *          numbered process steps, team grid, and "Book a consultation" CTA. Libre Baskerville + Public Sans.
 * Security notes: Zero shopping cart; zero hardcoded brand colours; uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Practice');
$stats = json_decode((string) ($business['stats_json'] ?? '[]'), true);
if (!is_array($stats)) { $stats = []; }
$whyChoose = json_decode((string) ($business['why_choose_json'] ?? '[]'), true);
if (!is_array($whyChoose)) { $whyChoose = []; }
$team = is_array($teamMembers ?? null) ? $teamMembers : [];
$testimonials = is_array($testimonials ?? null) ? $testimonials : [];
$csrf = $_SESSION['csrf_token'] ?? '';
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$heroHeadline = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $bizName);
$heroText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$heroImage = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) ($business['cover_path'] ?? '');
$processSteps = array_slice($whyChoose, 0, 4);
$sfContent = is_array($sfContent ?? null) ? $sfContent : get_storefront_content($business);
$consultLocs = get_business_locations($business);
ob_start();
?>
<!-- Executive Briefing Split Hero -->
<section class="sf-cn-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-cn-hero">
      <div class="sf-cn-hero-left">
        <span class="sf-cn-kicker">Advisory &amp; Practice</span>
        <h1 class="sf-cn-title" data-mp-field="headline"><?= escape_html($heroHeadline) ?></h1>
        <?php if ($heroText !== ''): ?><p class="sf-cn-lead" data-mp-field="text"><?= escape_html($heroText) ?></p><?php endif; ?>
        <div class="sf-cn-ctas">
          <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html((string) ($sfContent['biz_book_cta'] ?? 'Book a consultation')) ?></a>
          <a href="/<?= escape_html($slug) ?>/services" class="sf-btn sf-btn-outline sf-btn-lg"><?= escape_html((string) ($sfContent['biz_explore_cta'] ?? 'Explore services')) ?></a>
        </div>
        <?php if ($stats !== []): ?>
          <div class="sf-cn-metrics">
            <?php foreach (array_slice($stats, 0, 3) as $st): ?>
              <div><strong class="sf-num"><?= escape_html((string) ($st['value'] ?? '')) ?></strong><span><?= escape_html((string) ($st['label'] ?? '')) ?></span></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($heroImage !== ''): ?>
      <div class="sf-cn-hero-frame">
        <img src="<?= escape_html($heroImage) ?>" alt="<?= escape_html($bizName) ?>" fetchpriority="high" data-mp-field="image">
      </div>
      <?php elseif (!empty($isPreview)): ?>
        <?= editor_prompt_html('Add a cover photo in the Page Editor to display your hero image.', true) ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Structured Services List (Bordered Ledger Rows) -->
<?php if (!empty($services)): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-cn-head">
      <div><span class="sf-cn-kicker">Capabilities</span><h2 class="sf-cn-h2">Advisory services</h2></div>
      <a href="/<?= escape_html($slug) ?>/services" class="sf-link-arrow sf-accent-txt">All services →</a>
    </div>
    <div class="sf-cn-list">
      <?php foreach ($services as $idx => $sv): ?>
        <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>" class="sf-cn-row">
          <span class="sf-cn-num sf-num"><?= sprintf('%02d', $idx + 1) ?></span>
          <div class="sf-cn-row-main">
            <strong><?= escape_html((string) $sv['name']) ?></strong>
            <p><?= escape_html(mb_substr((string) ($sv['short_description'] ?? $sv['description'] ?? ''), 0, 140)) ?></p>
          </div>
          <span class="sf-cn-price sf-num"><?= (int) ($sv['price_kobo'] ?? 0) > 0 ? 'From ' . escape_html(format_naira((int) $sv['price_kobo'])) : 'On request' ?></span>
          <span class="sf-cn-arrow" aria-hidden="true">→</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Process Steps -->
<?php if ($processSteps !== []): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-cn-head">
      <div><span class="sf-cn-kicker">Methodology</span><h2 class="sf-cn-h2">How we work</h2></div>
    </div>
    <div class="sf-cn-steps">
      <?php foreach ($processSteps as $idx => $ps): ?>
        <div class="sf-cn-step">
          <span class="sf-cn-step-num sf-num">Step <?= $idx + 1 ?></span>
          <h3><?= escape_html((string) ($ps['title'] ?? '')) ?></h3>
          <p><?= escape_html((string) ($ps['text'] ?? '')) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview)): ?>
<section class="sf-section-tight"><div class="sf-container"><?= editor_prompt_html('Add process steps in Dashboard → Content to show "How we work".', true) ?></div></section>
<?php endif; ?>

<!-- Leadership Team -->
<?php if ($team !== []): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-cn-head">
      <div><span class="sf-cn-kicker">Leadership</span><h2 class="sf-cn-h2">Senior team</h2></div>
      <a href="/<?= escape_html($slug) ?>/team" class="sf-link-arrow sf-accent-txt">Full team →</a>
    </div>
    <div class="sf-team-grid">
      <?php foreach (array_slice($team, 0, 4) as $tm): ?>
        <div class="sf-cn-team-card">
          <?php if (!empty($tm['image_path'])): ?><img src="<?= escape_html((string) $tm['image_path']) ?>" alt="<?= escape_html((string) $tm['name']) ?>" loading="lazy"><?php endif; ?>
          <strong><?= escape_html((string) $tm['name']) ?></strong>
          <span><?= escape_html((string) $tm['role']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Consultation Enquiry Band -->
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-cn-consult">
      <div>
        <span class="sf-cn-kicker">Confidential Enquiry</span>
        <h2 class="sf-cn-h2">Schedule a consultation</h2>
        <?php foreach ($consultLocs as $cl): ?>
          <p class="sf-muted" style="margin:0 0 6px;"><?php if ($cl['label'] !== ''): ?><strong><?= escape_html($cl['label']) ?>:</strong> <?php endif; ?><?= escape_html($cl['address']) ?></p>
        <?php endforeach; ?>
        <?php if (!empty($business['hours_text'])): ?><p class="sf-muted" style="margin:0 0 8px;"><strong>Hours:</strong> <?= escape_html((string) $business['hours_text']) ?></p><?php endif; ?>
        <?php if (!empty($testimonials[0])): ?>
          <blockquote class="sf-cn-quote">“<?= escape_html((string) ($testimonials[0]['quote'] ?? $testimonials[0]['body'] ?? '')) ?>”<cite>— <?= escape_html((string) ($testimonials[0]['author_name'] ?? 'Client')) ?></cite></blockquote>
        <?php endif; ?>
      </div>
      <form method="post" action="/<?= escape_html($slug) ?>/enquire" class="sf-cn-form">
        <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
        <input type="text" name="name" class="sf-input" placeholder="Full name" required>
        <input type="tel" name="phone" class="sf-input" placeholder="Phone or WhatsApp" required>
        <textarea name="message" class="sf-textarea" placeholder="Brief summary of your matter or project..." required></textarea>
        <button type="submit" class="sf-btn sf-btn-primary">Request consultation</button>
      </form>
    </div>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
