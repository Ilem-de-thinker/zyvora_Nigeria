<?php
declare(strict_types=1);

/**
 * Purpose: Editorial merchant dashboard landing view with ready /{slug} link and gentle setup checklist.
 * Inputs: $appName, $pageTitle, $user, $business, $publicUrl, $itemCount, $hasAbout, $csrfToken, $flashes.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all merchant and URL data with $this->esc().
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Dashboard',
    'flashes' => $flashes ?? [],
    'csrfToken' => $csrfToken ?? '',
]);
$isStore = (string) ($business['type'] ?? 'store') === 'store';
$itemLabel = $isStore ? 'product' : 'service';
$slug = (string) ($business['slug'] ?? '');
?>
<section class="container mp-section py-5">
    <div class="row g-4">
        <div class="col-lg-8 mp-reveal">
            <p class="mp-eyebrow mb-2"><?= $isStore ? 'Store Dashboard' : 'Business Dashboard' ?></p>
            <h1 class="mp-heading mb-2"><?= $this->esc((string) ($business['name'] ?? 'Your Business')) ?></h1>
            <p class="mp-lead mb-4">
                Your page is ready at
                <a class="fw-medium" href="/<?= $this->esc($slug) ?>"><?= $this->esc((string) ($publicUrl ?? ('/' . $slug))) ?></a>.
            </p>
            <div class="card mp-card p-4">
                <h2 class="h5 fw-semibold mb-3">Getting started checklist</h2>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center">
                        <span>Add your first <?= $this->esc($itemLabel) ?></span>
                        <span class="mp-badge"><?= ($itemCount ?? 0) > 0 ? 'Done' : 'Next step' ?></span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center">
                        <span>Add your about text</span>
                        <span class="mp-badge"><?= ($hasAbout ?? false) ? 'Done' : 'Next step' ?></span>
                    </li>
                    <li class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center">
                        <span>Share your link (<code>/<?= $this->esc($slug) ?></code>)</span>
                        <span class="small text-muted">Ready to share</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4 mp-reveal">
            <div class="card mp-card p-4">
                <p class="mp-meta text-uppercase fw-semibold mb-3">Profile snapshot</p>
                <?php if (!empty($business['logo_path'])): ?>
                    <img src="<?= $this->esc((string) $business['logo_path']) ?>" alt="<?= $this->esc((string) ($business['name'] ?? 'Logo')) ?>" class="rounded border mb-3" style="width:72px;height:72px;object-fit:cover;">
                <?php endif; ?>
                <dl class="small mb-0">
                    <dt class="text-muted">Category</dt>
                    <dd class="mb-2"><?= $this->esc((string) ($business['category'] ?? '—')) ?></dd>
                    <dt class="text-muted">WhatsApp</dt>
                    <dd class="mb-2">+<?= $this->esc((string) ($business['whatsapp_number'] ?? '')) ?></dd>
                    <dt class="text-muted">Brand colour</dt>
                    <dd class="d-flex align-items-center gap-2 mb-0">
                        <span class="d-inline-block rounded-circle border" style="width:14px;height:14px;background-color:<?= $this->esc((string) ($business['brand_color'] ?? '#1d352d')) ?>;"></span>
                        <span><?= $this->esc((string) ($business['brand_color'] ?? '#1d352d')) ?></span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</section>
