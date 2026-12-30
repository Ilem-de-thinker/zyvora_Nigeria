<?php
declare(strict_types=1);
/**
 * Purpose: Identical refined product card partial used across Home rows, Flash sale, Catalog, Related, and Saved items.
 * Inputs: $product (array), $business (array), $variantCounts (array), $variantPreviews (array), $showFlashBar (bool optional).
 * Security notes: Escapes all dynamic text and URLs; safe JSON data attributes for basket/wishlist.
 */
$slug = (string) ($business['slug'] ?? '');
$pid = (int) ($product['id'] ?? 0);
$pSlug = (string) ($product['slug'] ?? '');
$name = (string) ($product['name'] ?? 'Product');
$brand = trim((string) ($product['brand'] ?? ''));
$priceKobo = (int) ($product['price_kobo'] ?? 0);
$compareKobo = (int) ($product['compare_at_kobo'] ?? 0);
$hasDiscount = $compareKobo > $priceKobo && $priceKobo > 0;
$discountPct = $hasDiscount ? (int) round((($compareKobo - $priceKobo) / $compareKobo) * 100) : 0;
$isAvail = (int) ($product['is_available'] ?? 1) === 1;
$stockQty = $product['stock_qty'] ?? null;
$isNew = (int) ($product['is_new'] ?? 0) === 1;
$freeDel = (int) ($product['free_delivery'] ?? 0) === 1;
$ratingAvg = (float) ($product['rating_avg'] ?? 0);
$ratingCount = (int) ($product['rating_count'] ?? 0);
$vCount = (int) ($variantCounts[$pid] ?? 0);
$hasVariants = $vCount > 0 || trim((string) ($product['variants_text'] ?? '')) !== '';
$img = (string) ($product['src_960'] ?: $product['image_path'] ?: '/assets/img/placeholder.png');
$img480 = (string) ($product['src_480'] ?: $img);
$img2 = (string) ($product['second_image_path'] ?? '');
$blur = (string) ($product['blur_data'] ?? '');
$pUrl = '/' . rawurlencode($slug) . '/product/' . rawurlencode($pSlug);
$swatches = is_array($product['swatches'] ?? null) ? $product['swatches'] : [];
$cartPayload = json_encode([
    'id' => $pid, 'name' => $name, 'slug' => $pSlug, 'price_kobo' => $priceKobo, 'image' => $img480, 'qty' => 1,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$wishPayload = json_encode([
    'id' => $pid, 'name' => $name, 'slug' => $pSlug, 'price_kobo' => $priceKobo, 'image' => $img480,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$cardLabels = isset($labels) && is_array($labels) ? $labels : get_storefront_wording($business, get_storefront_i18n((string) ($lang ?? 'en')));
?>
<article class="sf-card" data-reveal>
  <div class="sf-card-media" <?= $blur !== '' ? 'style="background-image:url(\'' . escape_html($blur) . '\');background-size:cover;"' : '' ?>>
    <a href="<?= escape_html($pUrl) ?>" aria-label="<?= escape_html($name) ?>">
      <img class="sf-card-img-primary" src="<?= escape_html($img480) ?>" alt="<?= escape_html($name) ?>" loading="lazy" decoding="async" width="480" height="480">
      <?php if ($img2 !== ''): ?>
        <img class="sf-card-img-alt" src="<?= escape_html($img2) ?>" alt="" loading="lazy" decoding="async" width="480" height="480" aria-hidden="true">
      <?php endif; ?>
    </a>
    <div class="sf-card-badges">
      <?php if (!$isAvail): ?><span class="sf-tag"><?= escape_html($cardLabels['sold_out'] ?? 'Sold out') ?></span>
      <?php elseif ($discountPct >= 5): ?><span class="sf-tag sf-tag-brand">−<?= $discountPct ?>%</span><?php endif; ?>
      <?php if ($isNew && $isAvail): ?><span class="sf-tag"><?= escape_html($cardLabels['new_badge'] ?? 'New') ?></span><?php endif; ?>
      <?php if ($isAvail && $stockQty !== null && (int) $stockQty > 0 && (int) $stockQty <= 4): ?><span class="sf-tag"><?= (int) $stockQty ?> left</span><?php endif; ?>
      <?php if ($freeDel): ?><span class="sf-tag"><?= escape_html($cardLabels['free_delivery'] ?? 'Free delivery') ?></span><?php endif; ?>
    </div>
    <button type="button" class="sf-wish-btn" data-wish-id="<?= $pid ?>" data-wish-item="<?= escape_html((string) $wishPayload) ?>" aria-label="Save <?= escape_html($name) ?>" aria-pressed="false">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </button>
    <button type="button" class="sf-qv-btn" data-quick-view="<?= $pid ?>"><?= escape_html($cardLabels['quick_view'] ?? 'Quick view') ?></button>
  </div>
  <div class="sf-card-body">
    <?php if ($brand !== ''): ?><span class="sf-card-brand"><?= escape_html($brand) ?></span><?php endif; ?>
    <a href="<?= escape_html($pUrl) ?>" class="sf-card-title"><?= escape_html($name) ?></a>
    <div class="sf-card-price-row">
      <span class="sf-price sf-num"><?= escape_html(format_naira($priceKobo)) ?></span>
      <?php if ($hasDiscount): ?><span class="sf-price-old sf-num"><?= escape_html(format_naira($compareKobo)) ?></span><?php endif; ?>
    </div>
    <?php if ($ratingCount > 0): ?>
      <div class="sf-rating-row" aria-label="<?= number_format($ratingAvg, 1) ?> out of 5 stars">
        <span class="sf-stars" aria-hidden="true"><?= str_repeat('★', (int) round($ratingAvg)) . str_repeat('☆', max(0, 5 - (int) round($ratingAvg))) ?></span>
        <span class="sf-num">(<?= $ratingCount ?>)</span>
      </div>
    <?php endif; ?>
    <?php if ($swatches !== []): ?>
      <div class="sf-swatches" role="group" aria-label="Colour options">
        <?php foreach (array_slice($swatches, 0, 5) as $sw): ?>
          <button type="button" class="sf-swatch" style="background-color:<?= escape_html((string) $sw['hex']) ?>" title="<?= escape_html((string) $sw['value']) ?>" aria-label="<?= escape_html((string) $sw['value']) ?>" data-swatch-img="<?= escape_html((string) ($sw['image'] ?: $img480)) ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($showFlashBar) && (int) ($product['sale_stock_cap'] ?? 0) > 0):
      $cap = max(1, (int) $product['sale_stock_cap']);
      $claimed = min($cap, (int) ($product['sale_claimed_qty'] ?? 0));
      $pct = (int) round(($claimed / $cap) * 100);
    ?>
      <div class="sf-stock-meter" aria-hidden="true"><span style="width:<?= $pct ?>%"></span></div>
      <span class="sf-card-stock sf-num"><?= max(0, $cap - $claimed) ?> left at offer price</span>
    <?php endif; ?>
    <div class="sf-card-foot">
      <?php if (!$isAvail): ?>
        <a href="<?= escape_html($pUrl) ?>" class="sf-btn sf-btn-soft sf-btn-sm sf-btn-block"><?= escape_html($cardLabels['notify_me'] ?? 'Notify me') ?></a>
      <?php elseif ($hasVariants): ?>
        <a href="<?= escape_html($pUrl) ?>" class="sf-btn sf-btn-outline sf-btn-sm sf-btn-block"><?= escape_html($cardLabels['select_options'] ?? 'Select options') ?></a>
      <?php else: ?>
        <button type="button" class="sf-btn sf-btn-primary sf-btn-sm sf-btn-block" data-add-cart="<?= escape_html((string) $cartPayload) ?>"><?= escape_html($cardLabels['add_to_basket'] ?? 'Add to basket') ?></button>
      <?php endif; ?>
    </div>
  </div>
</article>
