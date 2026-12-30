<?php
declare(strict_types=1);
/**
 * Purpose: Local Pro business theme — action-first dispatch hero with instant Call / WhatsApp buttons
 *          and embedded quick Quote Request form right inside the hero, service-area chips, clear job list.
 * Security notes: Zero shopping cart; zero hardcoded brand colours; uses shared --sf-* tokens; all output escaped.
 */
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Local Pro');
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$phoneDisp = trim((string) ($business['phone_display'] ?? ''));
$phoneTel = preg_replace('/[^0-9+]/', '', $phoneDisp) ?? '';
$csrf = $_SESSION['csrf_token'] ?? '';
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$heroHeadline = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $bizName);
$heroText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : trim((string) ($business['tagline'] ?? ''));
$areas = get_business_service_areas($business);
$bizHours = trim((string) ($business['hours_text'] ?? ''));
$sfContent = is_array($sfContent ?? null) ? $sfContent : get_storefront_content($business);
ob_start();
?>
<!-- Action-First Dispatch Hero WITH Embedded Quote Form -->
<section class="sf-lp-hero-sec" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-lp-hero">
      <div class="sf-lp-hero-left">
        <?php if (!empty($business['category'])): ?><span class="sf-lp-badge"><?= escape_html((string) $business['category']) ?></span><?php endif; ?>
        <h1 class="sf-lp-title" data-mp-field="headline"><?= escape_html($heroHeadline) ?></h1>
        <?php if ($heroText !== ''): ?><p class="sf-lp-lead" data-mp-field="text"><?= escape_html($heroText) ?></p><?php endif; ?>
        <div class="sf-lp-action-btns">
          <?php if ($phoneTel !== ''): ?>
            <a href="tel:<?= escape_html($phoneTel) ?>" class="sf-btn sf-btn-primary sf-btn-lg">Call <?= escape_html($phoneDisp) ?></a>
          <?php endif; ?>
          <?php if ($waNum !== ''): ?>
            <a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-outline sf-btn-lg">WhatsApp Now</a>
          <?php endif; ?>
          <?php if ($phoneTel === '' && $waNum === ''): ?>
            <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg">Send a Request</a>
          <?php endif; ?>
        </div>
        <?php if ($bizHours !== ''): ?>
        <div class="sf-lp-hours">
          <strong>Hours:</strong> <?= escape_html($bizHours) ?>
        </div>
        <?php elseif (!empty($isPreview)): ?>
          <?= editor_prompt_html('Add your opening hours in Dashboard → Content.', true) ?>
        <?php endif; ?>
      </div>

      <div class="sf-lp-quote-box">
        <h2 class="sf-lp-quote-title"><?= escape_html((string) ($sfContent['biz_lp_quote_heading'] ?? 'Request a quote')) ?></h2>
        <p class="sf-lp-quote-sub">Share details about the job you need done.</p>
        <form method="post" action="/<?= escape_html($slug) ?>/enquire" class="sf-lp-form">
          <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
          <input type="text" name="name" class="sf-input" placeholder="Your name" required>
          <input type="tel" name="phone" class="sf-input" placeholder="Phone or WhatsApp number" required>
          <textarea name="message" class="sf-textarea" rows="3" placeholder="What needs fixing, cleaning, or installing?" required></textarea>
          <button type="submit" class="sf-btn sf-btn-primary sf-btn-block"><?= escape_html((string) ($sfContent['biz_lp_quote_cta'] ?? 'Send Quote Request')) ?></button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- Service Areas Strip -->
<?php if ($areas !== []): ?>
<section class="sf-lp-areas-sec">
  <div class="sf-container">
    <div class="sf-lp-areas-row">
      <span class="sf-lp-areas-label">SERVICE AREAS:</span>
      <div class="sf-lp-chips">
        <?php foreach (array_slice($areas, 0, 12) as $ar): ?>
          <span class="sf-lp-chip"><?= escape_html((string) $ar) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php elseif (!empty($isPreview) && !is_business_online_only($business)): ?>
<section class="sf-lp-areas-sec"><div class="sf-container"><?= editor_prompt_html('Add your service areas (or choose "Online only") in Dashboard → Settings.', true) ?></div></section>
<?php endif; ?>

<!-- Clear Trade Jobs / Services Grid -->
<?php if (!empty($services)): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-lp-bar-head">
      <h2 class="sf-lp-h2">What we handle</h2>
      <a href="/<?= escape_html($slug) ?>/services" class="sf-link-arrow sf-accent-txt">All jobs →</a>
    </div>
    <div class="sf-lp-jobs-grid">
      <?php foreach ($services as $sv): ?>
        <div class="sf-lp-job-card">
          <div class="sf-lp-job-head">
            <h3><a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>"><?= escape_html((string) $sv['name']) ?></a></h3>
            <span class="sf-lp-job-price sf-num"><?= (int) ($sv['price_kobo'] ?? 0) > 0 ? 'From ' . escape_html(format_naira((int) $sv['price_kobo'])) : 'On request' ?></span>
          </div>
          <p><?= escape_html(mb_substr((string) ($sv['short_description'] ?? $sv['description'] ?? ''), 0, 120)) ?></p>
          <a href="/<?= escape_html($slug) ?>/booking?service=<?= escape_html(rawurlencode((string) $sv['slug'])) ?>" class="sf-btn sf-btn-outline sf-btn-sm">Book this job</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Completed Jobs Strip -->
<?php if (!empty($portfolio)): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-lp-bar-head">
      <h2 class="sf-lp-h2">Recent jobs</h2>
      <a href="/<?= escape_html($slug) ?>/portfolio" class="sf-link-arrow sf-accent-txt">More photos →</a>
    </div>
    <div class="sf-svc-grid">
      <?php foreach (array_slice($portfolio, 0, 3) as $pf): ?>
        <article class="sf-svc-card">
          <?php if (!empty($pf['image_path'])): ?><div class="sf-svc-card-img"><img src="<?= escape_html((string) $pf['image_path']) ?>" alt="<?= escape_html((string) $pf['title']) ?>" loading="lazy"></div><?php endif; ?>
          <div class="sf-svc-card-body"><strong><?= escape_html((string) $pf['title']) ?></strong></div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__) . '/layout.php';
