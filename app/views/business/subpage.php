<?php
declare(strict_types=1);
/**
 * Purpose: Dedicated subpages for Business websites (team, pricing comparison, booking flow, portfolio case-study detail).
 */
$slug = (string) ($business['slug'] ?? '');
$mode = (string) ($subpage ?? 'team');
$csrf = $_SESSION['csrf_token'] ?? '';
ob_start();
?>
<section class="sf-section">
  <div class="sf-container">
    <nav class="sf-crumbs"><a href="/<?= escape_html($slug) ?>">Home</a><span>/</span><span><?= escape_html((string) ($pageHeading ?? ucfirst($mode))) ?></span></nav>
    <h1 class="sf-h2" style="margin-bottom:24px;"><?= escape_html((string) ($pageHeading ?? ucfirst($mode))) ?></h1>

    <?php if ($mode === 'team'): ?>
      <div class="sf-team-grid">
        <?php foreach ($teamMembers ?? [] as $tm): ?>
          <article class="sf-box">
            <?php if (!empty($tm['image_path'])): ?><img src="<?= escape_html((string) $tm['image_path']) ?>" alt="<?= escape_html((string) $tm['name']) ?>" style="aspect-ratio:1/1;width:100%;object-fit:cover;border-radius:6px;margin-bottom:12px;" loading="lazy"><?php endif; ?>
            <h3 style="font-size:1.25rem;"><?= escape_html((string) $tm['name']) ?></h3>
            <div class="sf-eyebrow" style="margin:4px 0 8px;"><?= escape_html((string) $tm['role']) ?></div>
            <?php if (!empty($tm['bio'])): ?><p class="sf-muted" style="font-size:13.5px;margin:0;"><?= escape_html((string) $tm['bio']) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php elseif ($mode === 'pricing'): ?>
      <div style="display:grid;gap:28px;">
        <?php foreach ($pricingGroups ?? [] as $pg): ?>
          <div class="sf-box">
            <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
              <h3 style="font-size:1.5rem;"><?= escape_html((string) $pg['service']['name']) ?></h3>
              <a href="/<?= escape_html($slug) ?>/service/<?= escape_html((string) $pg['service']['slug']) ?>" class="sf-link-arrow">Configure &amp; book →</a>
            </div>
            <div class="sf-packages-grid">
              <?php $baseP = (int) ($pg['service']['price_kobo'] ?? 0); foreach ($pg['packages'] as $pk): $pkPrice = isset($pk['price_kobo']) ? (int) $pk['price_kobo'] : max(0, $baseP + (int) ($pk['price_delta_kobo'] ?? 0)); ?>
                <div class="sf-package-card <?= !empty($pk['is_recommended']) ? 'is-recommended' : '' ?>">
                  <strong><?= escape_html((string) $pk['name']) ?></strong>
                  <div class="sf-pdp-price sf-num" style="margin:6px 0;"><?= $pkPrice > 0 ? escape_html(format_naira($pkPrice)) : 'Custom quote' ?></div>
                  <p class="sf-muted" style="font-size:13.5px;margin:0;"><?= escape_html((string) ($pk['description'] ?? '')) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php elseif ($mode === 'case_study' && !empty($project)): ?>
      <div class="sf-split" style="margin-bottom:28px;">
        <div>
          <?php if (!empty($project['category'])): ?><span class="sf-eyebrow"><?= escape_html((string) $project['category']) ?></span><?php endif; ?>
          <p style="font-size:17px;line-height:1.65;"><?= escape_html((string) ($project['description'] ?? $project['summary'] ?? '')) ?></p>
          <?php if (!empty($project['challenge'])): ?><h3 style="margin-top:20px;margin-bottom:6px;">The brief &amp; challenge</h3><p class="sf-muted"><?= nl2br(escape_html((string) $project['challenge'])) ?></p><?php endif; ?>
          <?php if (!empty($project['outcome'])): ?><h3 style="margin-top:20px;margin-bottom:6px;">Outcome</h3><p class="sf-muted"><?= nl2br(escape_html((string) $project['outcome'])) ?></p><?php endif; ?>
          <a href="/<?= escape_html($slug) ?>/booking" class="sf-btn sf-btn-primary" style="margin-top:20px;">Start a similar project</a>
        </div>
        <?php if (!empty($project['image_path'])): ?><div class="sf-split-media"><img src="<?= escape_html((string) $project['image_path']) ?>" alt="<?= escape_html((string) $project['title']) ?>"></div><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="sf-box" style="max-width:680px;">
        <p class="sf-muted" style="margin-top:0;">Confirm your preferred service, package, and date.</p>
        <form method="post" action="/<?= escape_html($slug) ?>/enquire" style="display:grid;gap:12px;">
          <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
          <label>Service<input type="text" name="service_ref" class="sf-input" value="<?= escape_html((string) ($_GET['service'] ?? '')) ?>" placeholder="Service of interest"></label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <label>Selected package<input type="text" name="package_ref" class="sf-input" value="<?= escape_html((string) ($_GET['package'] ?? '')) ?>"></label>
            <label>Preferred date<input type="date" name="preferred_date" class="sf-input"></label>
          </div>
          <label>Your name<input type="text" name="name" class="sf-input" required></label>
          <label>Phone / WhatsApp<input type="tel" name="phone" class="sf-input" required></label>
          <label>Project details &amp; add-ons<textarea name="message" class="sf-textarea" required><?= !empty($_GET['addons']) ? 'Add-ons: ' . escape_html((string) $_GET['addons']) . "\n" : '' ?></textarea></label>
          <button type="submit" class="sf-btn sf-btn-primary sf-btn-lg">Request booking</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
