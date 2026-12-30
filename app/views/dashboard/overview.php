<?php
declare(strict_types=1);

/**
 * Purpose: Merchant dashboard Overview view with greeting, copyable page link, checklist, key counts, and recent enquiries.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $firstName, $publicUrl, $itemCount, $enquiriesWeek, $recentEnquiries, $hasAbout, $hasLogoOrCover, $plan, $csrfToken, $flashes.
 * Outputs: Read-only editorial overview inside layouts/dashboard.
 * Security notes: Escapes all merchant and enquiry strings via $this->esc().
 * Uses: layouts/dashboard.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$isStore = (string) $business['type'] === 'store';
$slug = (string) $business['slug'];
$itemsLabel = $isStore ? 'Products' : 'Services';
$itemsHref = $isStore ? '/dashboard/products' : '/dashboard/services';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1"><?= $isStore ? 'Store overview' : 'Business overview' ?></p>
        <h1 class="mp-heading h2 mb-1">Welcome back, <?= $this->esc($firstName) ?></h1>
        <p class="text-muted mb-0">Here is how <?= $this->esc((string) $business['name']) ?> is looking today.</p>
    </div>
    <a class="btn mp-btn-primary btn-sm" href="<?= $this->esc($itemsHref) ?>"><?= $isStore ? 'Manage products' : 'Manage services' ?></a>
</div>

<!-- Copyable Page Link -->
<div class="card mp-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="min-w-0">
            <div class="small text-muted mb-1">Your live page link</div>
            <a class="fw-semibold text-break" href="/<?= $this->esc($slug) ?>" target="_blank" rel="noopener"><?= $this->esc($publicUrl) ?></a>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-copy="<?= $this->esc($publicUrl) ?>"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Copy link</button>
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-open="mp-modal-share"><i class="bi bi-qr-code me-1" aria-hidden="true"></i>Share &amp; QR</button>
            <a class="btn mp-btn-primary btn-sm" href="/<?= $this->esc($slug) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Open</a>
        </div>
    </div>
</div>

<!-- Key Counts -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-2"><?= $this->esc($itemsLabel) ?></div>
            <div class="mp-dash-stat-val"><?= $this->esc((string) $itemCount) ?></div>
            <div class="small text-muted mt-2">of <?= $this->esc((string) $plan['max_items']) ?> on <?= $this->esc((string) $plan['name']) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-2">Enquiries this week</div>
            <div class="mp-dash-stat-val"><?= $this->esc((string) $enquiriesWeek) ?></div>
            <a class="small mt-2 text-decoration-none" href="/dashboard/enquiries">Open inbox</a>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-2">WhatsApp clicks</div>
            <div class="mp-dash-stat-val"><?= $this->esc((string) ((int) ($business['whatsapp_clicks'] ?? 0))) ?></div>
            <div class="small text-muted mt-2">Anonymous tap count</div>
        </div>
    </div>
</div>

<!-- Privacy-friendly Daily Analytics (no cookies, no personal data) -->
<?php
$aDays = (int) ($analytics['days'] ?? 7);
$aTotals = is_array($analytics['totals'] ?? null) ? $analytics['totals'] : [];
$topProducts = is_array($analytics['top_products'] ?? null) ? $analytics['top_products'] : [];
$waShareUrl = 'https://wa.me/?text=' . rawurlencode('Visit ' . (string) $business['name'] . ' on Zyvora: ' . $publicUrl);
?>
<div class="card mp-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-semibold mb-0">Activity (last <?= $aDays ?> days)</h2>
            <p class="small text-muted mb-0">Anonymous daily totals. No tracking cookies or personal visitor data.</p>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Analytics range">
            <a href="/dashboard?days=7" class="btn <?= $aDays === 7 ? 'mp-btn-primary' : 'mp-btn-outline' ?>">7 days</a>
            <a href="/dashboard?days=30" class="btn <?= $aDays === 30 ? 'mp-btn-primary' : 'mp-btn-outline' ?>">30 days</a>
        </div>
    </div>
    <div class="row g-2 text-center mb-3">
        <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Page views</div><div class="fw-semibold fs-5"><?= (int) ($aTotals['page_views'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Product views</div><div class="fw-semibold fs-5"><?= (int) ($aTotals['product_views'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">WhatsApp clicks</div><div class="fw-semibold fs-5"><?= (int) ($aTotals['whatsapp_clicks'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Checkout starts</div><div class="fw-semibold fs-5"><?= (int) ($aTotals['checkout_starts'] ?? 0) ?></div></div></div>
        <div class="col-12 col-md"><div class="border rounded p-2"><div class="small text-muted">Paid orders</div><div class="fw-semibold fs-5"><?= (int) ($aTotals['paid_orders'] ?? 0) ?></div></div></div>
    </div>
    <div class="border rounded p-2 bg-white">
        <?= (string) ($chartSvg ?? '') ?>
        <div class="d-flex justify-content-center gap-4 small text-muted pt-1">
            <span><span style="display:inline-block;width:10px;height:10px;background:#c9dad2;border-radius:2px;margin-right:4px;"></span>Page views</span>
            <span><span style="display:inline-block;width:12px;height:3px;background:#1b3d33;vertical-align:middle;margin-right:4px;"></span>WhatsApp &amp; paid orders</span>
        </div>
    </div>
    <?php if ($isStore && $topProducts !== []): ?>
        <div class="mt-3 pt-3 border-top">
            <h3 class="h6 fw-semibold mb-2">Top products (last <?= $aDays ?> days)</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Product</th><th class="text-end">Views</th><th class="text-end">Units sold</th></tr></thead>
                    <tbody>
                        <?php foreach ($topProducts as $tp): ?>
                            <tr>
                                <td><a class="text-decoration-none" href="/<?= $this->esc($slug) ?>/product/<?= $this->esc((string) $tp['slug']) ?>" target="_blank" rel="noopener"><?= $this->esc((string) $tp['name']) ?></a></td>
                                <td class="text-end"><?= (int) $tp['views'] ?></td>
                                <td class="text-end"><?= (int) $tp['units_sold'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Getting-started checklist -->
    <div class="col-lg-5">
        <div class="card mp-card p-4 h-100">
            <h2 class="h5 fw-semibold mb-3">Getting started</h2>
            <ul class="list-group list-group-flush">
                <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                    <a class="text-decoration-none" href="<?= $this->esc($itemsHref) ?>">Add your first <?= $isStore ? 'product' : 'service' ?></a>
                    <span class="mp-badge"><?= $itemCount > 0 ? 'Done' : 'Next' ?></span>
                </li>
                <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                    <a class="text-decoration-none" href="/dashboard/page">Add your about text</a>
                    <span class="mp-badge"><?= $hasAbout ? 'Done' : 'Next' ?></span>
                </li>
                <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                    <a class="text-decoration-none" href="/dashboard/page">Upload logo or cover</a>
                    <span class="mp-badge"><?= $hasLogoOrCover ? 'Done' : 'Optional' ?></span>
                </li>
                <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                    <span>Share your page link</span>
                    <button type="button" class="btn btn-sm mp-btn-outline py-1 px-2" data-mp-copy="<?= $this->esc($publicUrl) ?>">Copy</button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Recent Enquiries -->
    <div class="col-lg-7">
        <div class="card mp-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-semibold mb-0">Recent enquiries</h2>
                <a class="small text-decoration-none" href="/dashboard/enquiries">View all</a>
            </div>
            <?php if ($recentEnquiries === []): ?>
                <div class="mp-dash-empty py-4">
                    <p class="fw-medium mb-1">No enquiries yet</p>
                    <p class="small text-muted mb-0">Share your page link on WhatsApp or Instagram to start receiving enquiries.</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentEnquiries as $enq): ?>
                        <?php
                        $st = (string) $enq['status'];
                        $badgeClass = match ($st) {
                            'contacted' => 'mp-badge-contacted',
                            'closed' => 'mp-badge-closed',
                            default => 'mp-badge-new',
                        };
                        ?>
                        <div class="list-group-item bg-transparent px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <strong class="small"><?= $this->esc((string) $enq['customer_name']) ?></strong>
                                <span class="mp-badge <?= $badgeClass ?>"><?= $this->esc(ucfirst($st)) ?></span>
                            </div>
                            <p class="small text-muted mb-0 text-truncate"><?= $this->esc((string) $enq['message']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<div class="text-center">
    <div class="border rounded p-3 bg-white d-inline-block mb-3">
        <img src="/dashboard/share/qr.svg" alt="Store QR code" width="210" height="210">
    </div>
    <p class="small text-muted mb-3">Scan to open <strong><?= $this->esc($publicUrl) ?></strong></p>
    <div class="d-grid gap-2">
        <button type="button" class="btn mp-btn-primary btn-sm" data-mp-copy="<?= $this->esc($publicUrl) ?>"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Copy store link</button>
        <a href="<?= $this->esc($waShareUrl) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Share on WhatsApp</a>
        <a href="/dashboard/share/qr.svg?download=1" class="btn mp-btn-outline btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>Download QR (SVG)</a>
        <button type="button" class="btn mp-btn-outline btn-sm js-mp-share-png"
                data-store-name="<?= $this->esc((string) $business['name']) ?>"
                data-store-url="<?= $this->esc($publicUrl) ?>"
                data-tagline="<?= $this->esc((string) ($business['tagline'] ?? 'Browse products and order easily on WhatsApp.')) ?>"
                data-qr-url="/dashboard/share/qr.svg"><i class="bi bi-image me-1" aria-hidden="true"></i>Download share card (PNG)</button>
    </div>
</div>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-share',
    'title' => 'Share your page',
    'size' => 'sm',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
<script src="/assets/js/share_modal.js"></script>

