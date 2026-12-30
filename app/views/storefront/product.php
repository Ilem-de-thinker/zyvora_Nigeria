<?php
declare(strict_types=1);
/**
 * Purpose: 3-column luxury + Jumia-structured Product Detail Page (PDP) with gallery zoom, lightbox,
 *          option swatches, variants, Notify me, gift info, Tabs (Description/Specs/Delivery/Reviews/Q&A),
 *          Frequently Bought Together, Related, sticky mobile bar, and JSON-LD.
 */
$slug = (string) ($business['slug'] ?? '');
$pid = (int) ($product['id'] ?? 0);
$pName = (string) ($product['name'] ?? 'Product');
$baseKobo = (int) ($product['price_kobo'] ?? 0);
$compareKobo = (int) ($product['compare_at_kobo'] ?? 0);
$hasDisc = $compareKobo > $baseKobo && $baseKobo > 0;
$discPct = $hasDisc ? (int) round((($compareKobo - $baseKobo) / $compareKobo) * 100) : 0;
$isAvail = (int) ($product['is_available'] ?? 1) === 1;
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$waBase = $waNum !== '' ? 'https://wa.me/' . $waNum . '?text=' : '';
$leadImg = (string) ($images[0]['src_960'] ?? $images[0]['image_path'] ?? $business['cover_path'] ?? '/assets/img/placeholder.png');
$highlights = json_decode((string) ($product['highlights_json'] ?? '[]'), true);
if (!is_array($highlights)) { $highlights = []; }
$specs = json_decode((string) ($product['specs_json'] ?? '[]'), true);
if (!is_array($specs)) { $specs = []; }
$csrf = $_SESSION['csrf_token'] ?? '';
$cardView = dirname(__FILE__) . '/product_card.php';
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];

$ldJson = json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $pName,
    'description' => (string) ($product['short_description'] ?: $product['description'] ?: ''),
    'image' => $leadImg !== '' ? [rtrim((string) ($appUrl ?? ''), '/') . $leadImg] : [],
    'brand' => ['@type' => 'Brand', 'name' => (string) ($product['brand'] ?: $business['name'])],
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'NGN',
        'price' => number_format($baseKobo / 100, 2, '.', ''),
        'availability' => $isAvail ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => (string) ($productUrl ?? ''),
    ],
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
$extraHead = '<script type="application/ld+json">' . $ldJson . '</script>';
ob_start();
?>
<section class="sf-section-tight">
  <div class="sf-container">
    <nav class="sf-crumbs" aria-label="Breadcrumb">
      <a href="/<?= escape_html($slug) ?>">Home</a><span>/</span>
      <a href="/<?= escape_html($slug) ?>/products">Shop</a>
      <?php if (!empty($product['category_name'])): ?><span>/</span><a href="/<?= escape_html($slug) ?>/products?category=<?= escape_html((string) $product['category_slug']) ?>"><?= escape_html((string) $product['category_name']) ?></a><?php endif; ?>
      <span>/</span><span><?= escape_html($pName) ?></span>
    </nav>

    <div class="sf-pdp-grid">
      <!-- Column 1: Sticky Gallery -->
      <div class="sf-pdp-gallery">
        <div class="sf-pdp-main" id="sf-pdp-main" title="Tap to enlarge">
          <img id="sf-pdp-main-img" src="<?= escape_html($leadImg) ?>" alt="<?= escape_html($pName) ?>" width="960" height="960">
        </div>
        <?php if (count($images) > 1): ?>
          <div class="sf-pdp-thumbs">
            <?php foreach ($images as $idx => $im):
              $tSrc = (string) ($im['src_480'] ?: $im['image_path']);
              $fSrc = (string) ($im['src_960'] ?: $im['image_path']);
            ?>
              <button type="button" class="sf-pdp-thumb <?= $idx === 0 ? 'is-active' : '' ?>" data-img-src="<?= escape_html($fSrc) ?>" aria-label="Image <?= $idx + 1 ?>">
                <img src="<?= escape_html($tSrc) ?>" alt="<?= escape_html((string) ($im['alt_text'] ?: $pName)) ?>" loading="lazy">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Column 2: Core Product Details -->
      <div>
        <?php if (!empty($product['brand'])): ?><span class="sf-eyebrow"><?= escape_html((string) $product['brand']) ?></span><?php endif; ?>
        <h1 class="sf-pdp-title"><?= escape_html($pName) ?></h1>
        <?php if ((int) ($product['rating_count'] ?? 0) > 0): ?>
          <div class="sf-rating-row" style="margin-bottom:10px;">
            <span class="sf-stars"><?= str_repeat('★', (int) round((float) $product['rating_avg'])) ?></span>
            <span class="sf-num"><?= number_format((float) $product['rating_avg'], 1) ?> (<?= (int) $product['rating_count'] ?> reviews)</span>
          </div>
        <?php endif; ?>
        <div style="display:flex;align-items:baseline;flex-wrap:wrap;gap:12px;margin:12px 0;">
          <span id="sf-pdp-price" class="sf-pdp-price sf-num"><?= escape_html(format_naira($baseKobo)) ?></span>
          <?php if ($hasDisc): ?>
            <span class="sf-price-old sf-num" style="font-size:16px;"><?= escape_html(format_naira($compareKobo)) ?></span>
            <span class="sf-tag sf-tag-brand">Save <?= $discPct ?>%</span>
          <?php endif; ?>
        </div>
        <div id="sf-pdp-stock" style="font-size:13.5px;font-weight:600;color:<?= $isAvail ? '#1d6f42' : '#9f1239' ?>;margin-bottom:14px;">
          <?= $isAvail ? 'In stock — ready to dispatch' : 'Currently out of stock' ?>
        </div>
        <?php if (!empty($product['short_description'])): ?>
          <p class="sf-muted" style="margin:0 0 18px;"><?= escape_html((string) $product['short_description']) ?></p>
        <?php endif; ?>

        <!-- Option groups (colour swatches, sizes, etc.) -->
        <?php foreach ($optionGroups ?? [] as $og): ?>
          <div style="margin-bottom:16px;">
            <div style="font-size:12.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px;"><?= escape_html((string) $og['name']) ?></div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php foreach ($og['values'] ?? [] as $ov):
                $ovImg = '';
                $ovImgs = json_decode((string) ($ov['images_json'] ?? '[]'), true);
                if (is_array($ovImgs) && !empty($ovImgs[0])) { $ovImg = (string) $ovImgs[0]; }
              ?>
                <button type="button" class="sf-opt-btn" data-opt-group="<?= escape_html((string) $og['name']) ?>" data-opt-val="<?= escape_html((string) $ov['value']) ?>" data-opt-img="<?= escape_html($ovImg) ?>">
                  <?php if (!empty($ov['swatch_hex'])): ?><span style="width:14px;height:14px;border-radius:50%;background:<?= escape_html((string) $ov['swatch_hex']) ?>;border:1px solid var(--sf-border);"></span><?php endif; ?>
                  <?= escape_html((string) $ov['value']) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- Structured variants fallback buttons -->
        <?php if (empty($optionGroups) && !empty($structuredVariants)): ?>
          <div style="margin-bottom:16px;">
            <div style="font-size:12.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px;">Select option</div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php foreach ($structuredVariants as $vi => $sv): ?>
                <button type="button" class="sf-opt-btn <?= $vi === 0 ? 'is-active' : '' ?>" data-variant-btn="<?= (int) $sv['id'] ?>"><?= escape_html((string) $sv['name']) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:20px 0;">
          <div class="sf-qty-box">
            <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
            <input id="sf-pdp-qty" type="number" value="1" min="1" max="99" aria-label="Quantity">
            <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
          </div>
          <button type="button" id="sf-pdp-add" class="sf-btn sf-btn-primary sf-btn-lg" style="flex:1;min-width:170px;" <?= !$isAvail ? 'disabled' : '' ?>>Add to basket</button>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
          <button type="button" id="sf-pdp-buy" class="sf-btn sf-btn-outline" <?= !$isAvail ? 'disabled' : '' ?>>Buy now</button>
          <?php if ($waBase !== ''): ?>
            <a id="sf-pdp-wa" href="<?= escape_html($waBase . rawurlencode('Hello, I want to order: ' . $pName)) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-soft">Order on WhatsApp</a>
          <?php endif; ?>
        </div>

        <!-- Notify me when back in stock -->
        <div id="sf-notify-box" class="sf-box" <?= $isAvail ? 'hidden' : '' ?> style="margin-bottom:16px;">
          <strong style="display:block;margin-bottom:6px;">Notify me when back in stock</strong>
          <form method="post" action="/<?= escape_html($slug) ?>/stock-alert" data-sf-json-form style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
            <input type="hidden" name="product_id" value="<?= $pid ?>">
            <input type="text" name="contact_value" class="sf-input" placeholder="Phone or email" required>
            <button type="submit" class="sf-btn sf-btn-primary sf-btn-sm">Alert me</button>
          </form>
        </div>

        <?php if ($highlights !== []): ?>
          <ul style="padding-left:18px;margin:16px 0;display:grid;gap:6px;font-size:14px;">
            <?php foreach ($highlights as $hl): ?><li><?= escape_html((string) $hl) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Column 3: Delivery, Returns, Seller & Gift Info -->
      <aside style="display:grid;gap:12px;">
        <?php
        $bizDelNote = trim((string) ($business['delivery_note'] ?? ''));
        $prodDelNote = trim((string) ($product['delivery_note'] ?? ''));
        $retPolicy = trim((string) (($business['returns_policy_text'] ?? '') !== '' ? $business['returns_policy_text'] : ($business['refund_note'] ?? '')));
        ?>
        <?php if (!empty($product['free_delivery']) || $bizDelNote !== '' || $prodDelNote !== '' || $retPolicy !== ''): ?>
          <div class="sf-box">
            <div class="sf-eyebrow">Delivery &amp; returns</div>
            <?php if (!empty($product['free_delivery']) || $bizDelNote !== ''): ?>
              <p style="font-size:13.5px;margin:0 0 8px;"><strong><?= !empty($product['free_delivery']) ? 'Free delivery on this item' : escape_html($bizDelNote) ?></strong></p>
            <?php endif; ?>
            <?php if ($prodDelNote !== ''): ?>
              <p class="sf-muted" style="font-size:13px;margin:0 0 10px;"><?= escape_html($prodDelNote) ?></p>
            <?php endif; ?>
            <?php if ($retPolicy !== ''): ?>
              <a href="/<?= escape_html($slug) ?>/delivery-returns" style="font-size:12.5px;text-decoration:underline;">View return policy</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($product['gift_wrap_allowed']) && isset($business['gift_wrap_fee_kobo']) && (int) $business['gift_wrap_fee_kobo'] > 0): ?>
          <div class="sf-box">
            <div class="sf-eyebrow">Gift option</div>
            <p class="sf-muted" style="font-size:13px;margin:0;">Gift wrap can be added at checkout (+<?= escape_html(format_naira((int) $business['gift_wrap_fee_kobo'])) ?>).</p>
          </div>
        <?php endif; ?>
        <div class="sf-box">
          <div class="sf-eyebrow">Sold by</div>
          <strong style="display:block;font-size:15px;"><?= escape_html((string) $business['name']) ?></strong>
        </div>
      </aside>
    </div>

    <!-- Tabs: Description / Specs / Reviews / Q&A -->
    <div style="margin-top:48px;" data-tabs-wrap>
      <div class="sf-tabs" role="tablist">
        <button type="button" class="sf-tab-btn is-active" data-tab-target="tab-desc">Description</button>
        <button type="button" class="sf-tab-btn" data-tab-target="tab-specs">Specifications</button>
        <button type="button" class="sf-tab-btn" data-tab-target="tab-reviews">Reviews (<?= count($reviews ?? []) ?>)</button>
        <button type="button" class="sf-tab-btn" data-tab-target="tab-qa">Questions (<?= count($questions ?? []) ?>)</button>
      </div>

      <div id="tab-desc" class="sf-tab-panel is-active">
        <div style="max-width:72ch;line-height:1.7;"><?= nl2br(escape_html((string) ($product['description'] ?? ''))) ?></div>
        <?php if (!empty($product['materials_care'])): ?><h4 style="margin-top:20px;margin-bottom:6px;">Materials &amp; care</h4><p class="sf-muted" style="max-width:70ch;"><?= nl2br(escape_html((string) $product['materials_care'])) ?></p><?php endif; ?>
        <?php if (!empty($product['size_guide'])): ?><h4 style="margin-top:20px;margin-bottom:6px;">Size guide</h4><p class="sf-muted" style="max-width:70ch;"><?= nl2br(escape_html((string) $product['size_guide'])) ?></p><?php endif; ?>
      </div>

      <div id="tab-specs" class="sf-tab-panel">
        <?php if ($specs !== []): ?>
          <table class="sf-specs-table">
            <?php foreach ($specs as $k => $v): ?>
              <tr><th><?= escape_html((string) (is_array($v) ? ($v['label'] ?? '') : $k)) ?></th><td><?= escape_html((string) (is_array($v) ? ($v['value'] ?? '') : $v)) ?></td></tr>
            <?php endforeach; ?>
          </table>
        <?php else: ?><p class="sf-muted">No technical specifications listed for this item.</p><?php endif; ?>
      </div>

      <div id="tab-reviews" class="sf-tab-panel">
        <div class="sf-split" style="align-items:start;">
          <div>
            <?php $totR = max(1, count($reviews ?? [])); foreach ([5, 4, 3, 2, 1] as $st): $cnt = (int) ($ratingBreakdown[$st] ?? 0); ?>
              <div class="sf-bar-row" style="margin-bottom:6px;">
                <span><?= $st ?> star</span>
                <div class="sf-bar-track"><span style="width:<?= (int) round(($cnt / $totR) * 100) ?>%"></span></div>
                <span class="sf-num"><?= $cnt ?></span>
              </div>
            <?php endforeach; ?>
            <div style="margin-top:18px;display:grid;gap:12px;">
              <?php foreach ($reviews ?? [] as $rv): ?>
                <article class="sf-review-card">
                  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <span class="sf-stars"><?= str_repeat('★', (int) $rv['rating']) ?></span>
                    <?php if (!empty($rv['is_sample'])): ?><span class="sf-tag">Sample review</span><?php elseif (!empty($rv['is_verified_buyer'])): ?><span class="sf-tag">Verified buyer</span><?php endif; ?>
                  </div>
                  <?php if (!empty($rv['title'])): ?><strong><?= escape_html((string) $rv['title']) ?></strong><?php endif; ?>
                  <p class="sf-muted" style="font-size:14px;margin:4px 0 8px;"><?= escape_html((string) $rv['body']) ?></p>
                  <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;">
                    <strong><?= escape_html((string) $rv['author_name']) ?></strong>
                    <button type="button" data-helpful-id="<?= (int) $rv['id'] ?>" style="text-decoration:underline;">Helpful (<?= (int) ($rv['helpful_count'] ?? 0) ?>)</button>
                  </div>
                  <?php if (!empty($rv['merchant_reply'])): ?>
                    <div style="margin-top:10px;padding:10px;background:var(--sf-bg-alt);border-radius:6px;font-size:13px;"><strong>Store reply:</strong> <?= escape_html((string) $rv['merchant_reply']) ?></div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="sf-box">
            <h3 style="font-size:1.3rem;margin-bottom:10px;">Write a review</h3>
            <form method="post" action="/<?= escape_html($slug) ?>/review" data-sf-json-form style="display:grid;gap:10px;">
              <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
              <input type="hidden" name="product_id" value="<?= $pid ?>">
              <input type="text" name="author_name" class="sf-input" placeholder="Your name" required>
              <select name="rating" class="sf-select"><option value="5">5 stars — Loved it</option><option value="4">4 stars — Very good</option><option value="3">3 stars — Good</option><option value="2">2 stars — Fair</option><option value="1">1 star — Issue</option></select>
              <input type="text" name="title" class="sf-input" placeholder="Short headline (optional)">
              <textarea name="body" class="sf-textarea" placeholder="Share your honest experience..." required></textarea>
              <button type="submit" class="sf-btn sf-btn-primary">Submit review</button>
            </form>
          </div>
        </div>
      </div>

      <div id="tab-qa" class="sf-tab-panel">
        <div class="sf-split" style="align-items:start;">
          <div style="display:grid;gap:12px;">
            <?php foreach ($questions ?? [] as $qa): ?>
              <div class="sf-box">
                <strong>Q: <?= escape_html((string) $qa['question']) ?></strong>
                <div class="sf-muted" style="font-size:12px;margin:2px 0 8px;">Asked by <?= escape_html((string) $qa['author_name']) ?></div>
                <?php if (!empty($qa['answer'])): ?><p style="margin:0;font-size:14px;"><strong>A:</strong> <?= escape_html((string) $qa['answer']) ?></p><?php endif; ?>
              </div>
            <?php endforeach; ?>
            <?php if (empty($questions)): ?><p class="sf-muted">No questions yet. Ask about sizing, fabric, or delivery.</p><?php endif; ?>
          </div>
          <div class="sf-box">
            <h3 style="font-size:1.3rem;margin-bottom:10px;">Ask a question</h3>
            <form method="post" action="/<?= escape_html($slug) ?>/question" data-sf-json-form style="display:grid;gap:10px;">
              <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
              <input type="hidden" name="product_id" value="<?= $pid ?>">
              <input type="text" name="author_name" class="sf-input" placeholder="Your name" required>
              <textarea name="question" class="sf-textarea" placeholder="What would you like to know?" required></textarea>
              <button type="submit" class="sf-btn sf-btn-primary">Post question</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related)): ?>
      <div style="margin-top:52px;">
        <div class="sf-section-head">
          <div><span class="sf-eyebrow">You may also like</span><h2 class="sf-h2">Related pieces</h2></div>
        </div>
        <div class="sf-grid">
          <?php foreach ($related as $product): require $cardView; endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Sticky mobile buy bar -->
<div class="sf-sticky-bar">
  <div><div class="sf-num" style="font-weight:700;font-size:15px;"><?= escape_html(format_naira($baseKobo)) ?></div><span class="sf-muted" style="font-size:11.5px;"><?= $isAvail ? 'In stock' : 'Sold out' ?></span></div>
  <button type="button" id="sf-sticky-add" class="sf-btn sf-btn-primary" <?= !$isAvail ? 'disabled' : '' ?>>Add to basket</button>
</div>

<script id="sf-pdp-data" type="application/json"><?= json_encode([
    'id' => $pid, 'name' => $pName, 'slug' => (string) $product['slug'], 'base_price_kobo' => $baseKobo,
    'is_available' => $isAvail, 'image' => $leadImg, 'wa_base' => $waBase, 'variants' => $structuredVariants ?? [],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
