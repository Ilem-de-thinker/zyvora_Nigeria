<?php
declare(strict_types=1);

/**
 * Purpose: Public directory view at GET /explore using platform.css design system.
 * Inputs: $appName, $pageTitle, $activeNav, $seoDescription, $canonicalUrl, $merchants, $categories, $q, $selectedCategory, $selectedType.
 * Outputs: Editorial discovery grid linking each card directly to /{slug}.
 * Security notes: Escapes all merchant text, slugs, and query strings via $this->esc().
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Explore Nigerian businesses — Zyvora NG',
    'activeNav' => $activeNav ?? 'explore',
    'seoDescription' => $seoDescription ?? '',
    'canonicalUrl' => $canonicalUrl ?? '',
]);
?>
<section class="container mp-hero pb-4">
    <div class="row justify-content-between align-items-end g-4 mb-4">
        <div class="col-lg-7 mp-hero-stagger">
            <p class="mp-eyebrow mb-2">Directory</p>
            <h1 class="mp-display mb-3">Explore businesses on Zyvora</h1>
            <p class="text-muted mb-0" style="max-width:56ch;">
                Discover active Nigerian stores and service providers. Open any card to visit their own page and connect directly on WhatsApp.
            </p>
        </div>
    </div>

    <?php if (!empty($aiEnabled)): ?>
        <form method="post" action="/explore/ai-search" class="card mp-card p-3 p-md-4 mb-3">
            <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
            <label for="explore-ai-q" class="form-label small fw-semibold mb-2"><i class="bi bi-stars me-1" aria-hidden="true"></i>Help me find</label>
            <div class="input-group">
                <input type="text" id="explore-ai-q" name="ai_query" value="<?= $this->esc((string) ($aiQuery ?? '')) ?>" maxlength="240" class="form-control" placeholder="e.g. a Lagos skincare store or bridal makeup artist">
                <button type="submit" class="btn mp-btn-primary"><i class="bi bi-stars me-1" aria-hidden="true"></i>Ask AI</button>
            </div>
            <?php if (!empty($aiSummary)): ?>
                <div class="small text-muted mt-2"><?= $this->esc((string) $aiSummary) ?></div>
            <?php endif; ?>
        </form>
    <?php endif; ?>

    <form method="get" action="/explore" class="card mp-card p-3 p-md-4 mb-5 mp-reveal" data-mp-anim="curtain">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="explore-q" class="form-label small text-muted mb-1">Search</label>
                <input type="search" id="explore-q" name="q" value="<?= $this->esc((string) $q) ?>" class="form-control" placeholder="Search by business name, product, or service">
            </div>
            <div class="col-6 col-md-3">
                <label for="explore-category" class="form-label small text-muted mb-1">Category</label>
                <select id="explore-category" name="category" class="form-select">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $this->esc((string) $cat) ?>"<?= $selectedCategory === $cat ? ' selected' : '' ?>><?= $this->esc((string) $cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="explore-type" class="form-label small text-muted mb-1">Type</label>
                <select id="explore-type" name="type" class="form-select">
                    <option value="">All</option>
                    <option value="store"<?= $selectedType === 'store' ? ' selected' : '' ?>>Stores</option>
                    <option value="business"<?= $selectedType === 'business' ? ' selected' : '' ?>>Services</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn mp-btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i>Search</button>
            </div>
        </div>
    </form>

    <?php if ($merchants === []): ?>
        <div class="card mp-card p-5 text-center mb-5 mp-reveal" data-mp-anim="scale">
            <h2 class="h4 mb-2">No matching businesses yet</h2>
            <p class="text-muted mb-4">Try clearing your filters, or start your own Zyvora storefront today.</p>
            <div class="d-flex justify-content-center gap-2">
                <a href="/explore" class="btn mp-btn-outline btn-sm">Clear filters</a>
                <a href="/register" class="btn mp-btn-primary btn-sm">Create your page</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4 pb-5">
            <?php foreach ($merchants as $m): ?>
                <?php
                $slug = (string) $m['slug'];
                $logo = !empty($m['logo_path']) ? '/uploads/' . ltrim((string) $m['logo_path'], '/') : '';
                $cover = !empty($m['cover_path']) ? '/uploads/' . ltrim((string) $m['cover_path'], '/') : '';
                $initial = strtoupper(mb_substr((string) $m['name'], 0, 1));
                ?>
                <div class="col-md-6 col-lg-4">
                    <a href="/<?= $this->esc($slug) ?>" class="card mp-card mp-card-lift h-100 text-decoration-none overflow-hidden d-flex flex-column mp-reveal" data-mp-anim="scale">
                        <?php if ($cover !== ''): ?>
                            <img src="<?= $this->esc($cover) ?>" alt="<?= $this->esc((string) $m['name']) ?>" class="w-100" style="height:170px;object-fit:cover;">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center border-bottom" style="height:170px;background:var(--mp-accent-soft);">
                                <span class="mp-display text-dark opacity-50 mb-0"><?= $this->esc($initial) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <?php if ($logo !== ''): ?>
                                    <img src="<?= $this->esc($logo) ?>" alt="" class="rounded-circle border" style="width:28px;height:28px;object-fit:cover;">
                                <?php endif; ?>
                                <span class="mp-badge"><?= $this->esc((string) $m['type'] === 'store' ? 'Store' : 'Business') ?></span>
                                <?php if (!empty($m['is_verified'])): ?>
                                    <span class="badge bg-success-subtle text-success"><i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Verified</span>
                                <?php endif; ?>
                                <?php if (!empty($m['category'])): ?>
                                    <span class="small text-muted text-truncate"><?= $this->esc((string) $m['category']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="h5 text-dark fw-semibold mb-1"><?= $this->esc((string) $m['name']) ?></h2>
                            <p class="small text-muted mb-3 flex-grow-1"><?= $this->esc((string) ($m['tagline'] ?: 'Visit this page to browse and chat on WhatsApp.')) ?></p>
                            <span class="small fw-semibold" style="color:var(--mp-accent);">Visit /<?= $this->esc($slug) ?> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
