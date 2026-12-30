<?php
declare(strict_types=1);

/**
 * Purpose: Merchant approval page for AI-suggested category regrouping.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $jobId, $suggested, $productMap, $csrfToken, $flashes.
 * Outputs: Proposed category groups with approve POST form.
 * Security notes: Escapes all AI-suggested category names and product names; CSRF protected POST.
 * Uses: layouts/dashboard.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <a href="/dashboard/categories" class="small text-muted text-decoration-none">&larr; Back to categories</a>
    <h1 class="mp-heading h2 mt-1 mb-1">Review suggested categories</h1>
    <p class="text-muted small mb-0">Nothing changes in your store until you approve below.</p>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($suggested as $group): ?>
        <div class="col-md-6">
            <div class="card mp-card p-4 h-100">
                <h2 class="h5 fw-semibold mb-2"><?= $this->esc((string) ($group['name'] ?? '')) ?></h2>
                <ul class="small text-muted mb-0 ps-3">
                    <?php foreach ($group['product_ids'] ?? [] as $pid): ?>
                        <?php if (isset($productMap[(int) $pid])): ?>
                            <li><?= $this->esc($productMap[(int) $pid]) ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form method="post" action="/dashboard/ai/categories/apply" class="d-flex gap-2">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
    <input type="hidden" name="job_id" value="<?= (int) $jobId ?>">
    <button type="submit" class="btn mp-btn-primary btn-sm px-4">Approve &amp; apply categories</button>
    <a href="/dashboard/categories" class="btn mp-btn-outline btn-sm">Cancel</a>
</form>
