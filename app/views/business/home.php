<?php
declare(strict_types=1);
/**
 * Purpose: Complete professional company homepage for Service / Business websites.
 */
$activeVariant = (string) ($theme['theme_variant'] ?? ($pageSettings['style']['theme_variant'] ?? ''));
$bizThemeFiles = [
    'biz_consultancy' => 'consultancy.php',
    'biz_creative'    => 'creative.php',
    'biz_wellness'    => 'wellness.php',
    'biz_local_pro'   => 'local_pro.php',
];
if (isset($bizThemeFiles[$activeVariant])) {
    require dirname(__FILE__) . '/themes/' . $bizThemeFiles[$activeVariant];
    return;
}
$slug = (string) ($business['slug'] ?? '');
$bizName = (string) ($business['name'] ?? 'Studio');
$stats = json_decode((string) ($business['stats_json'] ?? '[]'), true);
if (!is_array($stats)) { $stats = []; }
$whyChoose = json_decode((string) ($business['why_choose_json'] ?? '[]'), true);
if (!is_array($whyChoose)) { $whyChoose = []; }
$faqs = json_decode((string) ($business['faqs_json'] ?? '[]'), true);
if (!is_array($faqs)) { $faqs = []; }
$team = is_array($teamMembers ?? null) ? $teamMembers : [];
$partners = is_array($partnerLogos ?? null) ? $partnerLogos : [];
$testimonials = is_array($testimonials ?? null) ? $testimonials : [];
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$csrf = $_SESSION['csrf_token'] ?? '';
$sectionsByKey = [];
foreach ($pageSettings['sections'] ?? [] as $s) {
    if (is_array($s) && !empty($s['key'])) { $sectionsByKey[$s['key']] = $s; }
}
$heroSec = $sectionsByKey['hero'] ?? [];
$heroHeadline = trim((string) ($heroSec['headline'] ?? '')) !== '' ? (string) $heroSec['headline'] : (string) ($business['hero_headline'] ?: $bizName);
$heroText = trim((string) ($heroSec['text'] ?? '')) !== '' ? (string) $heroSec['text'] : (string) ($business['tagline'] ?? '');
$heroImage = trim((string) ($heroSec['image'] ?? '')) !== '' ? (string) $heroSec['image'] : (string) ($business['cover_path'] ?? '');
$sfContent = get_storefront_content($business);
ob_start();
?>
<!-- Full-width Hero -->
<section class="sf-section-tight" data-mp-section="hero">
  <div class="sf-container">
    <div class="sf-hero-carousel" style="aspect-ratio:16/9;max-height:540px;width:100%;">
      <div class="sf-slide is-active">
        <?php if ($heroImage !== ''): ?><img src="<?= escape_html($heroImage) ?>" alt="<?= escape_html($bizName) ?>" fetchpriority="high" data-mp-field="image"><?php endif; ?>
        <div class="sf-slide-scrim">
          <div class="sf-slide-copy" style="max-width:660px;">
            <span class="sf-eyebrow" style="color:rgba(248,245,239,0.82);"><?= escape_html($bizName) ?></span>
            <h1 class="sf-hero-title" data-mp-field="headline"><?= escape_html($heroHeadline) ?></h1>
            <p class="sf-hero-copy" data-mp-field="text"><?= escape_html($heroText) ?></p>
            <div class="sf-hero-ctas">
              <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary sf-btn-lg"><?= escape_html((string) $sfContent['biz_book_cta']) ?></a>
              <a href="/<?= escape_html($slug) ?>/services" class="sf-btn sf-btn-outline sf-btn-lg" style="color:#f8f5ef;border-color:rgba(248,245,239,0.7);"><?= escape_html((string) $sfContent['biz_explore_cta']) ?></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Real Merchant Stats Band -->
<?php if ($stats !== []): ?>
<section class="sf-section-tight">
  <div class="sf-container">
    <div class="sf-stats-grid">
      <?php foreach ($stats as $st): ?>
        <div class="sf-stat-card" data-reveal>
          <div class="sf-stat-num" data-count-to="<?= escape_html((string) ($st['value'] ?? '')) ?>"><?= escape_html((string) ($st['value'] ?? '')) ?></div>
          <div class="sf-muted" style="font-size:13.5px;"><?= escape_html((string) ($st['label'] ?? '')) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Individual Service Cards -->
<?php if (!empty($services)): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow">What we do</span><h2 class="sf-h2">Our <em>services</em></h2></div>
      <a href="/<?= escape_html($slug) ?>/services" class="sf-link-arrow">All services →</a>
    </div>
    <div class="sf-svc-grid">
      <?php foreach ($services as $sv): ?>
        <article class="sf-svc-card" data-reveal>
          <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>" class="sf-svc-card-img">
            <?php if (!empty($sv['image_path'])): ?><img src="<?= escape_html((string) $sv['image_path']) ?>" alt="<?= escape_html((string) $sv['name']) ?>" loading="lazy"><?php endif; ?>
          </a>
          <div class="sf-svc-card-body">
            <?php if (!empty($sv['category'])): ?><span class="sf-eyebrow" style="margin:0;"><?= escape_html((string) $sv['category']) ?></span><?php endif; ?>
            <h3 style="font-size:1.35rem;"><a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>"><?= escape_html((string) $sv['name']) ?></a></h3>
            <p class="sf-muted" style="font-size:14px;margin:0;flex:1;"><?= escape_html(mb_substr((string) ($sv['short_description'] ?? $sv['description'] ?? ''), 0, 120)) ?></p>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid var(--sf-border);">
              <span class="sf-num" style="font-weight:700;"><?= (int) ($sv['price_kobo'] ?? 0) > 0 ? 'From ' . escape_html(format_naira((int) $sv['price_kobo'])) : 'Custom quote' ?></span>
              <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $sv['slug']) ?>" class="sf-btn sf-btn-outline sf-btn-sm">View packages</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Why Choose Us Editorial Blocks -->
<?php if ($whyChoose !== []): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow">Why clients choose us</span><h2 class="sf-h2">Built on clarity and <em>craft</em></h2></div>
    </div>
    <div class="sf-svc-grid">
      <?php foreach ($whyChoose as $idx => $wc): ?>
        <div class="sf-box" data-reveal>
          <span class="sf-num sf-muted" style="font-family:var(--sf-font-display);font-size:2rem;display:block;margin-bottom:8px;">0<?= $idx + 1 ?></span>
          <h3 style="font-size:1.3rem;margin-bottom:6px;"><?= escape_html((string) ($wc['title'] ?? '')) ?></h3>
          <p class="sf-muted" style="margin:0;font-size:14px;"><?= escape_html((string) ($wc['text'] ?? '')) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Portfolio Grid -->
<?php if (!empty($portfolio)): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow">Selected commissions</span><h2 class="sf-h2">Recent <em>work</em></h2></div>
      <a href="/<?= escape_html($slug) ?>/portfolio" class="sf-link-arrow">Full portfolio →</a>
    </div>
    <div class="sf-svc-grid">
      <?php foreach (array_slice($portfolio, 0, 6) as $pf):
        $pfLink = '/' . rawurlencode($slug) . '/portfolio/' . rawurlencode((string) (($pf['slug'] ?? '') !== '' ? $pf['slug'] : $pf['id']));
      ?>
        <article class="sf-svc-card" data-reveal>
          <a href="<?= escape_html($pfLink) ?>" class="sf-svc-card-img">
            <?php if (!empty($pf['image_path'])): ?><img src="<?= escape_html((string) $pf['image_path']) ?>" alt="<?= escape_html((string) $pf['title']) ?>" loading="lazy"><?php endif; ?>
          </a>
          <div class="sf-svc-card-body">
            <?php if (!empty($pf['category'])): ?><span class="sf-eyebrow" style="margin:0;"><?= escape_html((string) $pf['category']) ?></span><?php endif; ?>
            <h3 style="font-size:1.3rem;"><a href="<?= escape_html($pfLink) ?>"><?= escape_html((string) $pf['title']) ?></a></h3>
            <p class="sf-muted" style="font-size:13.5px;margin:0;"><?= escape_html(mb_substr((string) ($pf['description'] ?? $pf['summary'] ?? ''), 0, 110)) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Team Preview -->
<?php if ($team !== []): ?>
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-section-head">
      <div><span class="sf-eyebrow">Leadership</span><h2 class="sf-h2">Meet the team</h2></div>
      <a href="/<?= escape_html($slug) ?>/team" class="sf-link-arrow">Full team →</a>
    </div>
    <div class="sf-team-grid">
      <?php foreach (array_slice($team, 0, 4) as $tm): ?>
        <div class="sf-box" data-reveal>
          <?php if (!empty($tm['image_path'])): ?><img src="<?= escape_html((string) $tm['image_path']) ?>" alt="<?= escape_html((string) $tm['name']) ?>" style="aspect-ratio:1/1;width:100%;object-fit:cover;border-radius:6px;margin-bottom:12px;" loading="lazy"><?php endif; ?>
          <strong style="display:block;font-size:15px;"><?= escape_html((string) $tm['name']) ?></strong>
          <span class="sf-muted" style="font-size:12.5px;"><?= escape_html((string) $tm['role']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Real Testimonials (Hidden when none) -->
<?php if ($testimonials !== []): ?>
<section class="sf-section">
  <div class="sf-container">
    <div class="sf-section-head"><div><span class="sf-eyebrow">Client words</span><h2 class="sf-h2">What partners say</h2></div></div>
    <div class="sf-reviews-grid">
      <?php foreach ($testimonials as $tm): ?>
        <article class="sf-review-card">
          <p style="font-size:14.5px;margin:0 0 12px;">“<?= escape_html((string) ($tm['quote'] ?? $tm['body'] ?? '')) ?>”</p>
          <strong style="font-size:13px;"><?= escape_html((string) ($tm['author_name'] ?? 'Client')) ?></strong>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Partners Strip -->
<?php if ($partners !== []): ?>
<section class="sf-section-tight sf-section-alt">
  <div class="sf-container">
    <div class="sf-eyebrow" style="text-align:center;margin-bottom:12px;">Selected clients &amp; partners</div>
    <div class="sf-partner-strip">
      <?php foreach ($partners as $pl): ?><span class="sf-partner-name"><?= escape_html((string) $pl['name']) ?></span><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FAQ Accordion -->
<?php if ($faqs !== []): ?>
<section class="sf-section">
  <div class="sf-container" style="max-width:860px;">
    <div class="sf-section-head"><div><span class="sf-eyebrow">FAQ</span><h2 class="sf-h2">Common questions</h2></div></div>
    <?php foreach ($faqs as $fq): ?>
      <div class="sf-accordion-item">
        <button type="button" class="sf-accordion-btn"><span><?= escape_html((string) ($fq['q'] ?? '')) ?></span><span>+</span></button>
        <div class="sf-accordion-body"><?= escape_html((string) ($fq['a'] ?? '')) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Enquiry / Booking CTA Band -->
<section class="sf-section sf-section-alt">
  <div class="sf-container">
    <div class="sf-split">
      <div>
        <span class="sf-eyebrow"><?= escape_html((string) $sfContent['biz_enquiry_eyebrow']) ?></span>
        <h2 class="sf-h2" style="margin-bottom:12px;"><?= escape_html((string) $sfContent['biz_enquiry_heading']) ?></h2>
        <?php $homeLocs = get_business_locations($business); ?>
        <?php foreach ($homeLocs as $hl): ?>
          <p class="sf-muted" style="max-width:46ch;margin:0 0 8px;">
            <?php if ($hl['label'] !== ''): ?><strong><?= escape_html($hl['label']) ?>:</strong> <?php endif; ?>
            <?= escape_html($hl['address']) ?>
            <?php if ($hl['map_url'] !== ''): ?> · <a href="<?= escape_html($hl['map_url']) ?>" target="_blank" rel="noopener" style="text-decoration:underline;">Map →</a><?php endif; ?>
          </p>
        <?php endforeach; ?>
        <?php if (!empty($business['hours_text'])): ?><p style="font-size:13.5px;"><strong>Hours:</strong> <?= escape_html((string) $business['hours_text']) ?></p><?php endif; ?>
      </div>
      <div class="sf-box">
        <form method="post" action="/<?= escape_html($slug) ?>/enquire" style="display:grid;gap:12px;">
          <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
          <input type="text" name="name" class="sf-input" placeholder="Your name" required>
          <input type="tel" name="phone" class="sf-input" placeholder="Phone or WhatsApp number" required>
          <textarea name="message" class="sf-textarea" placeholder="Tell us about your project..." required></textarea>
          <button type="submit" class="sf-btn sf-btn-primary"><?= escape_html((string) $sfContent['biz_enquiry_cta']) ?></button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
