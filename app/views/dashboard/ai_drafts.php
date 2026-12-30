<?php
declare(strict_types=1);

/**
 * Purpose: Review page for AI-generated product or service drafts before publishing.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $drafts, $limitInfo, $csrfToken, $flashes.
 * Outputs: Editable review cards keeping uploaded images attached through publish.
 * Security notes: Escapes all AI-generated text with $this->esc(); CSRF on publish and discard POSTs.
 * Uses: layouts/dashboard, format_naira.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$backHref = (string) $business['type'] === 'store' ? '/dashboard/products' : '/dashboard/services';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <a href="<?= $this->esc($backHref) ?>" class="small text-muted text-decoration-none">&larr; Back to list</a>
        <h1 class="mp-heading h2 mt-1 mb-1">Review AI drafts</h1>
        <p class="text-muted small mb-0">Check names, descriptions, prices, and attached photos before publishing.</p>
    </div>
</div>

<?php if ($drafts === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No pending drafts</h2>
        <p class="text-muted mb-3">Use the “Use AI” button on your catalogue page to generate drafts from photos or notes.</p>
        <a href="<?= $this->esc($backHref) ?>" class="btn mp-btn-primary btn-sm">Go back</a>
    </div>
<?php else: ?>
    <div class="d-grid gap-4">
        <?php foreach ($drafts as $d): ?>
            <?php
            $priceNaira = (int) $d['suggested_price_kobo'] > 0 ? number_format(((int) $d['suggested_price_kobo']) / 100, 2, '.', '') : '';
            ?>
            <div class="card mp-card p-4">
                <div class="row g-4">
                    <div class="col-md-4">
                        <?php if ($d['images'] !== []): ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($d['images'] as $rel): ?>
                                    <img src="/uploads/<?= $this->esc(ltrim((string) $rel, '/')) ?>" alt="" class="rounded border" style="width:96px;height:96px;object-fit:cover;">
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="rounded border d-flex align-items-center justify-content-center text-muted small" style="height:120px;">No photo attached</div>
                        <?php endif; ?>
                        <?php if (!empty($d['price_range_label'])): ?>
                            <div class="small text-muted mt-3">Suggested range: <strong><?= $this->esc((string) $d['price_range_label']) ?></strong></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <form method="post" action="/dashboard/ai/drafts/publish">
                            <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Name</label>
                                    <input type="text" name="name" value="<?= $this->esc((string) $d['name']) ?>" class="form-control form-control-sm" required maxlength="120">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Price (₦)</label>
                                    <input type="text" name="price_naira" value="<?= $this->esc($priceNaira) ?>" class="form-control form-control-sm" inputmode="decimal" placeholder="0">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Category</label>
                                    <input type="text" name="category_name" value="<?= $this->esc((string) $d['category_name']) ?>" class="form-control form-control-sm" maxlength="60">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea name="description" rows="3" maxlength="3000" class="form-control form-control-sm"><?= $this->esc((string) $d['description']) ?></textarea>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="submit" formaction="/dashboard/ai/drafts/discard" class="btn btn-outline-danger btn-sm">Discard</button>
                                <button type="submit" class="btn mp-btn-primary btn-sm px-3"<?= !$limitInfo['ok'] ? ' disabled' : '' ?>>Approve &amp; publish</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
