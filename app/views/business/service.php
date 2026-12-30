<?php
declare(strict_types=1);
/**
 * Purpose: Service detail page featuring Basic/Standard/Premium package cards side by side (with images,
 *          included items, recommended highlight), add-ons, process, FAQs, and sticky Book/Quote/WhatsApp panel.
 */
$slug = (string) ($business['slug'] ?? '');
$svName = (string) ($service['name'] ?? 'Service');
$packages = is_array($serviceVariants ?? null) ? $serviceVariants : [];
$addons = json_decode((string) ($service['addons_json'] ?? '[]'), true);
if (!is_array($addons)) { $addons = []; }
$process = json_decode((string) ($service['process_json'] ?? '[]'), true);
if (!is_array($process)) { $process = []; }
$faqs = json_decode((string) ($service['faqs_json'] ?? '[]'), true);
if (!is_array($faqs)) { $faqs = []; }
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
ob_start();
?>
<section class="sf-section-tight">
  <div class="sf-container">
    <nav class="sf-crumbs"><a href="/<?= escape_html($slug) ?>">Home</a><span>/</span><a href="/<?= escape_html($slug) ?>/services">Services</a><span>/</span><span><?= escape_html($svName) ?></span></nav>

    <div class="sf-split" style="margin-bottom:40px;">
      <div>
        <?php if (!empty($service['category'])): ?><span class="sf-eyebrow"><?= escape_html((string) $service['category']) ?></span><?php endif; ?>
        <h1 class="sf-h2" style="font-size:clamp(2rem,3.6vw,3rem);margin-bottom:14px;"><?= escape_html($svName) ?></h1>
        <p class="sf-muted" style="font-size:16px;line-height:1.65;max-width:58ch;"><?= nl2br(escape_html((string) ($service['description'] ?: $service['short_description'] ?: ''))) ?></p>
      </div>
      <?php if (!empty($service['image_path'])): ?>
        <div class="sf-split-media"><img src="<?= escape_html((string) $service['image_path']) ?>" alt="<?= escape_html($svName) ?>"></div>
      <?php endif; ?>
    </div>

    <!-- Side-by-side Package Cards -->
    <?php if ($packages !== []): ?>
      <div class="sf-section-head"><div><span class="sf-eyebrow">Choose a tier</span><h2 class="sf-h2">Packages</h2></div></div>
      <div class="sf-packages-grid" style="margin-bottom:36px;">
        <?php $baseSvcPrice = (int) ($service['price_kobo'] ?? 0); foreach ($packages as $idx => $pk):
          $inc = json_decode((string) ($pk['included_json'] ?? '[]'), true);
          if (!is_array($inc)) { $inc = []; }
          $rec = !empty($pk['is_recommended']);
          $pkPrice = isset($pk['price_kobo']) ? (int) $pk['price_kobo'] : max(0, $baseSvcPrice + (int) ($pk['price_delta_kobo'] ?? 0));
        ?>
          <article class="sf-package-card <?= $rec ? 'is-recommended' : '' ?>" data-pkg-card="<?= (int) $pk['id'] ?>" data-pkg-name="<?= escape_html((string) $pk['name']) ?>" data-pkg-price="<?= $pkPrice ?>">
            <?php if ($rec): ?><span class="sf-tag sf-tag-brand" style="position:absolute;top:12px;right:12px;">Recommended</span><?php endif; ?>
            <?php if (!empty($pk['image_path'])): ?><img src="<?= escape_html((string) $pk['image_path']) ?>" alt="<?= escape_html((string) $pk['name']) ?>" class="sf-package-img" loading="lazy"><?php endif; ?>
            <h3 style="font-size:1.4rem;margin-bottom:4px;"><?= escape_html((string) $pk['name']) ?></h3>
            <div class="sf-pdp-price sf-num" style="margin-bottom:8px;"><?= $pkPrice > 0 ? escape_html(format_naira($pkPrice)) : 'Custom quote' ?></div>
            <?php if (!empty($pk['description'])): ?><p class="sf-muted" style="font-size:13.5px;margin:0 0 12px;"><?= escape_html((string) $pk['description']) ?></p><?php endif; ?>
            <?php if ($inc !== []): ?>
              <ul style="padding-left:18px;margin:0 0 18px;display:grid;gap:6px;font-size:13.5px;flex:1;">
                <?php foreach ($inc as $it): ?><li><?= escape_html((string) $it) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <button type="button" class="sf-btn <?= $rec ? 'sf-btn-primary' : 'sf-btn-outline' ?> sf-btn-block" onclick="selectSvcPkg(<?= (int) $pk['id'] ?>, '<?= escape_html(addslashes((string) $pk['name'])) ?>', <?= $pkPrice ?>)">Select package</button>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="sf-checkout-grid">
      <div style="display:grid;gap:28px;">
        <!-- Optional Add-ons -->
        <?php if ($addons !== []): ?>
          <div class="sf-box">
            <h3 style="font-size:1.35rem;margin-bottom:12px;">Optional add-ons</h3>
            <div style="display:grid;gap:10px;">
              <?php foreach ($addons as $ai => $ad): ?>
                <label style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px;border:1px solid var(--sf-border);border-radius:8px;cursor:pointer;">
                  <span style="display:flex;align-items:center;gap:10px;"><input type="checkbox" class="sf-addon-chk" data-addon-name="<?= escape_html((string) ($ad['name'] ?? '')) ?>" data-addon-price="<?= (int) ($ad['price_kobo'] ?? 0) ?>"> <span><?= escape_html((string) ($ad['name'] ?? '')) ?></span></span>
                  <strong class="sf-num"><?= escape_html(format_naira((int) ($ad['price_kobo'] ?? 0))) ?></strong>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Process -->
        <?php if ($process !== []): ?>
          <div>
            <h3 style="font-size:1.5rem;margin-bottom:14px;">How it works</h3>
            <div style="display:grid;gap:12px;">
              <?php foreach ($process as $idx => $pr): ?>
                <div class="sf-box" style="display:grid;grid-template-columns:44px 1fr;gap:12px;align-items:start;">
                  <span class="sf-step-num"><?= $idx + 1 ?></span>
                  <div><strong><?= escape_html((string) ($pr['title'] ?? '')) ?></strong><p class="sf-muted" style="margin:4px 0 0;font-size:14px;"><?= escape_html((string) ($pr['text'] ?? '')) ?></p></div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- FAQs -->
        <?php if ($faqs !== []): ?>
          <div>
            <h3 style="font-size:1.5rem;margin-bottom:10px;">Service FAQ</h3>
            <?php foreach ($faqs as $fq): ?>
              <div class="sf-accordion-item">
                <button type="button" class="sf-accordion-btn"><span><?= escape_html((string) ($fq['q'] ?? '')) ?></span><span>+</span></button>
                <div class="sf-accordion-body"><?= escape_html((string) ($fq['a'] ?? '')) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Sticky Booking Summary carrying selected Package + Add-ons -->
      <aside class="sf-box" style="position:sticky;top:96px;">
        <span class="sf-eyebrow">Your selection</span>
        <h3 style="font-size:1.35rem;margin-bottom:10px;"><?= escape_html($svName) ?></h3>
        <div id="svc-sel-pkg" style="font-weight:600;margin-bottom:4px;"><?= escape_html((string) ($packages[0]['name'] ?? 'Standard enquiry')) ?></div>
        <div id="svc-sel-addons" class="sf-muted" style="font-size:13px;margin-bottom:12px;">No add-ons selected</div>
        <div style="display:flex;justify-content:space-between;font-weight:700;font-size:17px;border-top:1px solid var(--sf-border);padding-top:10px;margin-bottom:16px;">
          <span>Estimate</span><span id="svc-sel-total" class="sf-num"><?= escape_html(format_naira((int) ($packages[0]['price_kobo'] ?? $service['price_kobo'] ?? 0))) ?></span>
        </div>
        <a id="svc-book-link" href="/<?= escape_html($slug) ?>/booking?service=<?= escape_html((string) $service['slug']) ?>" class="sf-btn sf-btn-primary sf-btn-block">Book / request quote</a>
        <?php if ($waNum !== ''): ?>
          <a id="svc-wa-link" href="https://wa.me/<?= escape_html($waNum) ?>?text=<?= rawurlencode('Hello, I would like to enquire about: ' . $svName) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-soft sf-btn-block" style="margin-top:8px;">Ask on WhatsApp</a>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
<script>
let activePkgName = <?= json_encode((string) ($packages[0]['name'] ?? 'Standard enquiry')) ?>;
let activePkgPrice = <?= (int) ($packages[0]['price_kobo'] ?? $service['price_kobo'] ?? 0) ?>;
function updateSvcSummary() {
  const addons = Array.from(document.querySelectorAll('.sf-addon-chk:checked'));
  const aNames = addons.map((c) => c.dataset.addonName);
  const aTotal = addons.reduce((s, c) => s + Number(c.dataset.addonPrice || 0), 0);
  const tot = activePkgPrice + aTotal;
  document.getElementById('svc-sel-pkg').textContent = activePkgName;
  document.getElementById('svc-sel-addons').textContent = aNames.length ? 'Add-ons: ' + aNames.join(', ') : 'No add-ons selected';
  document.getElementById('svc-sel-total').textContent = '₦' + Math.round(tot / 100).toLocaleString('en-NG');
  const note = 'Service: <?= escape_html(addslashes($svName)) ?> | Package: ' + activePkgName + (aNames.length ? ' | Add-ons: ' + aNames.join(', ') : '');
  const wa = document.getElementById('svc-wa-link');
  if (wa) wa.href = 'https://wa.me/<?= escape_html($waNum) ?>?text=' + encodeURIComponent('Hello, ' + note);
  const bk = document.getElementById('svc-book-link');
  if (bk) bk.href = '/<?= escape_html($slug) ?>/booking?service=<?= escape_html((string) $service['slug']) ?>&package=' + encodeURIComponent(activePkgName) + '&addons=' + encodeURIComponent(aNames.join(', '));
}
function selectSvcPkg(id, name, price) {
  activePkgName = name; activePkgPrice = Number(price || 0);
  document.querySelectorAll('[data-pkg-card]').forEach((c) => c.classList.toggle('is-selected', Number(c.dataset.pkgCard) === id));
  updateSvcSummary();
}
document.querySelectorAll('.sf-addon-chk').forEach((c) => c.addEventListener('change', updateSvcSummary));
</script>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
