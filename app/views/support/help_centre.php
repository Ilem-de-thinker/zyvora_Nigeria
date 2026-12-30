<?php
declare(strict_types=1);

/**
 * Purpose: Searchable public Help Centre view for GET /help.
 * Inputs: $articles, $selectedArticle, $categories, $activeCategory, $searchQuery, $supportCfg, $csrfToken.
 * Outputs: Clean calm article browser with category filters and "Was this helpful?" vote buttons.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Help Centre',
    'baseDomain' => $baseDomain ?? '',
    'brand' => $brand ?? [],
    'csrfToken' => $csrfToken ?? '',
    'flashes' => $flashes ?? [],
]);
?>
<section class="container mp-section">
    <div class="row justify-content-between align-items-end g-3 mb-4">
        <div class="col-lg-7">
            <p class="mp-eyebrow mb-2">Help centre</p>
            <h1 class="mp-heading mb-2">Clear answers for stores and shoppers.</h1>
            <p class="text-muted small mb-0">Support hours: <?= $this->esc((string) ($supportCfg['support_hours'] ?? 'Mon–Sat, 9:00am–6:00pm WAT')) ?></p>
        </div>
        <div class="col-lg-5">
            <form method="get" action="/help" class="d-flex gap-2">
                <input type="search" name="q" class="form-control" placeholder="Search guides (e.g. KYC, payouts, WhatsApp)..." value="<?= $this->esc((string) ($searchQuery ?? '')) ?>">
                <button type="submit" class="btn mp-btn-primary">Search</button>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="/help" class="btn btn-sm <?= ($activeCategory ?? '') === '' ? 'mp-btn-primary' : 'mp-btn-outline' ?>">All topics</a>
        <?php foreach (($categories ?? []) as $key => $label): ?>
            <a href="/help?category=<?= $this->esc((string) $key) ?>" class="btn btn-sm <?= ($activeCategory ?? '') === $key ? 'mp-btn-primary' : 'mp-btn-outline' ?>"><?= $this->esc((string) $label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($selectedArticle)): ?>
        <div class="card mp-card p-4 p-md-5 mb-4">
            <a href="/help" class="small text-muted text-decoration-none d-inline-block mb-3">&larr; Back to all articles</a>
            <p class="mp-eyebrow mb-2"><?= $this->esc((string) ($categories[$selectedArticle['category']] ?? 'Guide')) ?></p>
            <h2 class="h3 mb-3" style="font-family:var(--mp-font-display);"><?= $this->esc((string) $selectedArticle['title']) ?></h2>
            <p class="lead fs-6 text-muted mb-4"><?= $this->esc((string) $selectedArticle['summary']) ?></p>
            <div class="mb-4" style="white-space:pre-line;line-height:1.7;"><?= $this->esc((string) $selectedArticle['body']) ?></div>
            <div class="pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="small text-muted">Was this helpful? (<?= (int) $selectedArticle['helpful_yes'] ?> yes &middot; <?= (int) $selectedArticle['helpful_no'] ?> no)</span>
                <div class="d-flex gap-2">
                    <form method="post" action="/help/vote">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
                        <input type="hidden" name="article_id" value="<?= (int) $selectedArticle['id'] ?>">
                        <input type="hidden" name="helpful" value="1">
                        <button type="submit" class="btn mp-btn-outline btn-sm">Yes, helpful</button>
                    </form>
                    <form method="post" action="/help/vote">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
                        <input type="hidden" name="article_id" value="<?= (int) $selectedArticle['id'] ?>">
                        <input type="hidden" name="helpful" value="0">
                        <button type="submit" class="btn mp-btn-outline btn-sm">Not quite</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php if (empty($articles)): ?>
            <div class="col-12">
                <div class="card mp-card p-5 text-center">
                    <p class="text-muted mb-3">No matching articles found.</p>
                    <a href="/contact" class="btn mp-btn-outline btn-sm">Contact support</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($articles as $art): ?>
                <div class="col-md-6 col-lg-4">
                    <a href="/help?article=<?= $this->esc((string) $art['slug']) ?>" class="card mp-card mp-card-lift h-100 p-4 text-decoration-none text-reset">
                        <p class="small text-muted mb-1"><?= $this->esc((string) ($categories[$art['category']] ?? 'Guide')) ?></p>
                        <h3 class="h6 fw-semibold mb-2"><?= $this->esc((string) $art['title']) ?></h3>
                        <p class="small text-muted mb-0"><?= $this->esc((string) $art['summary']) ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
