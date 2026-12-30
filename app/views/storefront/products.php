<?php
declare(strict_types=1);
/**
 * Purpose: Full server-side filterable, sortable, paginated product listing view at GET /{slug}/products.
 */
$slug = (string) ($business['slug'] ?? '');
$f = is_array($filters ?? null) ? $filters : [];
$vc = is_array($variantCounts ?? null) ? $variantCounts : [];
$vp = is_array($variantPreviews ?? null) ? $variantPreviews : [];
$cardView = dirname(__FILE__) . '/product_card.php';
$baseUrl = '/' . rawurlencode($slug) . '/products';
$buildQuery = static function (array $overrides) use ($f, $baseUrl, $viewMode): string {
    $merged = array_merge($f, ['view' => $viewMode], $overrides);
    $clean = [];
    foreach ($merged as $k => $v) {
        if ($v === '' || $v === false || $v === null || ($k === 'page' && (int) $v === 1) || ($k === 'view' && $v === 'grid') || ($k === 'sort' && $v === 'featured')) continue;
        if ($k === 'per_page') continue;
        $clean[$k] = $v === true ? '1' : $v;
    }
    return $baseUrl . ($clean !== [] ? '?' . http_build_query($clean) : '');
};
ob_start();
?>
<section class="sf-section-tight">
  <div class="sf-container">
    <nav class="sf-crumbs" aria-label="Breadcrumb">
      <a href="/<?= escape_html($slug) ?>">Home</a><span>/</span>
      <a href="<?= escape_html($baseUrl) ?>">Shop</a>
      <?php if (!empty($activeCatRow)): ?><span>/</span><span><?= escape_html((string) $activeCatRow['name']) ?></span><?php endif; ?>
    </nav>

    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:20px;">
      <div>
        <h1 class="sf-h2"><?= escape_html((string) ($catalogHeading ?? 'All products')) ?></h1>
        <?php if (!empty($activeCatRow['description'])): ?><p class="sf-muted" style="margin:6px 0 0;max-width:60ch;"><?= escape_html((string) $activeCatRow['description']) ?></p><?php endif; ?>
      </div>
      <span class="sf-muted sf-num" style="font-size:13.5px;"><?= (int) ($totalCount ?? count($products)) ?> items</span>
    </div>

    <div class="sf-catalog-layout">
      <!-- Sidebar / Mobile Bottom-sheet Filters -->
      <aside id="sf-filter-panel" class="sf-filter-panel" aria-label="Filter products">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
          <strong>Filters</strong>
          <a href="<?= escape_html($baseUrl) ?>" style="font-size:12.5px;text-decoration:underline;">Reset</a>
        </div>
        <form method="get" action="<?= escape_html($baseUrl) ?>">
          <?php if (!empty($f['q'])): ?><input type="hidden" name="q" value="<?= escape_html((string) $f['q']) ?>"><?php endif; ?>
          <?php if (!empty($f['collection'])): ?><input type="hidden" name="collection" value="<?= escape_html((string) $f['collection']) ?>"><?php endif; ?>

          <div class="sf-filter-group">
            <h4>Categories</h4>
            <div style="display:grid;gap:6px;">
              <a href="<?= escape_html($buildQuery(['category' => '', 'page' => 1])) ?>" style="font-size:13.5px;<?= empty($f['category']) ? 'font-weight:700;color:var(--sf-brand);' : '' ?>">All products</a>
              <?php foreach ($categoryTree ?? [] as $rc): ?>
                <a href="<?= escape_html($buildQuery(['category' => $rc['slug'], 'page' => 1])) ?>" style="font-size:13.5px;<?= ($f['category'] ?? '') === $rc['slug'] ? 'font-weight:700;color:var(--sf-brand);' : '' ?>"><?= escape_html((string) $rc['name']) ?></a>
                <?php foreach ($rc['children'] ?? [] as $sub): ?>
                  <a href="<?= escape_html($buildQuery(['category' => $sub['slug'], 'page' => 1])) ?>" style="font-size:12.5px;padding-left:14px;color:var(--sf-muted);<?= ($f['category'] ?? '') === $sub['slug'] ? 'font-weight:700;color:var(--sf-brand);' : '' ?>">– <?= escape_html((string) $sub['name']) ?></a>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="sf-filter-group">
            <h4>Price range (₦)</h4>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
              <input type="number" name="min_price" class="sf-input" placeholder="Min" value="<?= escape_html((string) ($f['min_price'] ?? '')) ?>" min="0">
              <input type="number" name="max_price" class="sf-input" placeholder="Max" value="<?= escape_html((string) ($f['max_price'] ?? '')) ?>" min="0">
            </div>
          </div>

          <div class="sf-filter-group">
            <h4>Availability &amp; perks</h4>
            <label style="display:flex;gap:8px;align-items:center;font-size:13.5px;margin-bottom:8px;"><input type="checkbox" name="in_stock" value="1" <?= !empty($f['in_stock']) ? 'checked' : '' ?>> In stock only</label>
            <label style="display:flex;gap:8px;align-items:center;font-size:13.5px;margin-bottom:8px;"><input type="checkbox" name="discount" value="1" <?= !empty($f['discount']) ? 'checked' : '' ?>> On sale</label>
            <label style="display:flex;gap:8px;align-items:center;font-size:13.5px;"><input type="checkbox" name="free_delivery" value="1" <?= !empty($f['free_delivery']) ? 'checked' : '' ?>> Free delivery</label>
          </div>

          <div class="sf-filter-group">
            <h4>Minimum rating</h4>
            <select name="rating" class="sf-select">
              <option value="">Any rating</option>
              <option value="4" <?= ($f['min_rating'] ?? '') === '4' ? 'selected' : '' ?>>4 stars &amp; up</option>
              <option value="3" <?= ($f['min_rating'] ?? '') === '3' ? 'selected' : '' ?>>3 stars &amp; up</option>
            </select>
          </div>

          <?php foreach ($facets ?? [] as $grp => $vals): ?>
            <div class="sf-filter-group">
              <h4><?= escape_html((string) $grp) ?></h4>
              <div style="display:flex;flex-wrap:wrap;gap:6px;">
                <?php foreach (array_slice($vals, 0, 12) as $fv): ?>
                  <a href="<?= escape_html($buildQuery(['option' => $fv['value'], 'page' => 1])) ?>" class="sf-chip <?= ($f['option'] ?? '') === $fv['value'] ? 'is-active' : '' ?>">
                    <?php if (!empty($fv['hex'])): ?><span style="width:12px;height:12px;border-radius:50%;background:<?= escape_html((string) $fv['hex']) ?>;border:1px solid var(--sf-border);"></span><?php endif; ?>
                    <?= escape_html((string) $fv['value']) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>

          <button type="submit" class="sf-btn sf-btn-primary sf-btn-block" style="margin-top:14px;">Apply filters</button>
          <button type="button" class="sf-btn sf-btn-soft sf-btn-block sf-mobile-toggle" data-close-overlay style="margin-top:8px;">Done</button>
        </form>
      </aside>

      <div>
        <div class="sf-toolbar">
          <button type="button" class="sf-btn sf-btn-soft sf-btn-sm sf-mobile-toggle" onclick="document.getElementById('sf-filter-panel').classList.add('is-open');document.getElementById('sf-backdrop').classList.add('is-open');">Filters</button>
          <div style="display:flex;align-items:center;gap:8px;margin-left:auto;">
            <form method="get" action="<?= escape_html($baseUrl) ?>" style="display:inline-flex;align-items:center;gap:6px;">
              <?php foreach ($f as $k => $v): if (in_array($k, ['sort', 'per_page', 'page'], true) || $v === '' || $v === false) continue; ?>
                <input type="hidden" name="<?= escape_html((string) $k) ?>" value="<?= escape_html($v === true ? '1' : (string) $v) ?>">
              <?php endforeach; ?>
              <select name="sort" class="sf-select" style="min-height:38px;padding:4px 10px;width:auto;" onchange="this.form.submit()" aria-label="Sort products">
                <option value="featured" <?= ($activeSort ?? '') === 'featured' ? 'selected' : '' ?>>Relevance</option>
                <option value="newest" <?= ($activeSort ?? '') === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="price_asc" <?= ($activeSort ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to high</option>
                <option value="price_desc" <?= ($activeSort ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to low</option>
                <option value="rating" <?= ($activeSort ?? '') === 'rating' ? 'selected' : '' ?>>Top rated</option>
                <option value="discount" <?= ($activeSort ?? '') === 'discount' ? 'selected' : '' ?>>Biggest discount</option>
              </select>
            </form>
            <a href="<?= escape_html($buildQuery(['view' => 'grid'])) ?>" class="sf-btn sf-btn-sm <?= $viewMode === 'grid' ? 'sf-btn-primary' : 'sf-btn-soft' ?>">Grid</a>
            <a href="<?= escape_html($buildQuery(['view' => 'list'])) ?>" class="sf-btn sf-btn-sm <?= $viewMode === 'list' ? 'sf-btn-primary' : 'sf-btn-soft' ?>">List</a>
          </div>
        </div>

        <?php if ($products === []): ?>
          <div class="sf-box" style="text-align:center;padding:48px 24px;">
            <h3 style="font-size:1.5rem;margin-bottom:8px;">No products match these filters</h3>
            <p class="sf-muted" style="margin-bottom:18px;">Try clearing a filter or browsing all items.</p>
            <a href="<?= escape_html($baseUrl) ?>" class="sf-btn sf-btn-primary">Clear filters</a>
          </div>
        <?php else: ?>
          <div class="sf-grid <?= $viewMode === 'list' ? 'is-list' : '' ?>">
            <?php foreach ($products as $product): require $cardView; endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ((int) ($totalPages ?? 1) > 1): ?>
          <nav class="sf-pagination" aria-label="Pagination">
            <?php for ($p = 1; $p <= (int) $totalPages; $p++): ?>
              <a href="<?= escape_html($buildQuery(['page' => $p])) ?>" class="sf-page-btn <?= $p === (int) ($currentPage ?? 1) ? 'is-active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
