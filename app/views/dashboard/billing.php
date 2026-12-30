<?php
declare(strict_types=1);

/**
 * Purpose: Merchant Billing & plan overview showing current plan, renewal date, usage, and upgrade button (wired in Prompt 7).
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $plan, $usage, $resourceLabel, $plans, $csrfToken, $flashes.
 * Outputs: Current plan card + plan comparison cards inside layouts/dashboard.
 * Security notes: Prices come strictly from server-side app/config/plans.php.
 * Uses: layouts/dashboard.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$pct = $usage['limit'] > 0 ? min(100, (int) round(($usage['current'] / $usage['limit']) * 100)) : 0;
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Subscription</p>
    <h1 class="mp-heading h2 mb-1">Billing</h1>
    <p class="text-muted small mb-0">Manage your Zyvora subscription and item allowance.</p>
</div>

<div class="card mp-card p-4 mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-md-5">
            <div class="small text-muted mb-1">Current plan</div>
            <div class="h3 mb-1"><?= $this->esc((string) $plan['name']) ?></div>
            <span class="mp-badge"><?= $this->esc(ucfirst((string) $plan['status'])) ?></span>
        </div>
        <div class="col-md-4">
            <div class="small text-muted mb-1">Renewal date</div>
            <div class="fw-semibold"><?= !empty($plan['ends_at']) ? $this->esc(substr((string) $plan['ends_at'], 0, 10)) : 'No renewal (Starter)' ?></div>
            <div class="small text-muted mt-1"><?= $this->esc((string) $usage['current']) ?> / <?= $this->esc((string) $usage['limit']) ?> <?= $this->esc($resourceLabel) ?> used</div>
            <div class="progress mt-2" style="height:6px;">
                <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--mp-accent);"></div>
            </div>
        </div>
        <div class="col-md-3 text-md-end">
            <a href="#plans" class="btn mp-btn-primary btn-sm">Upgrade plan</a>
        </div>
    </div>
</div>

<div id="plans" class="row g-3">
    <?php foreach ($plans as $p): ?>
        <?php $isCurrent = (string) $p['code'] === (string) $plan['code']; ?>
        <div class="col-md-4">
            <div class="card mp-card p-4 h-100<?= $isCurrent ? ' mp-card-featured' : '' ?>">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 fw-semibold mb-0"><?= $this->esc((string) $p['name']) ?></h2>
                    <?php if ($isCurrent): ?><span class="mp-badge">Current</span><?php endif; ?>
                </div>
                <div class="h3 mb-1"><?= $this->esc((string) $p['monthly_display']) ?><span class="small text-muted fw-normal"> / month</span></div>
                <?php if (empty($p['is_free'])): ?>
                    <div class="small text-muted mb-1">or <?= $this->esc((string) $p['yearly_display']) ?> / year</div>
                <?php endif; ?>
                <p class="small text-muted mb-3">Up to <?= $this->esc((string) $p['max_items']) ?> items · <?= $this->esc((string) ($p['max_images'] ?? 6)) ?> images per product</p>
                <div class="mt-auto">
                    <?php if ($isCurrent && ($plan['status'] ?? '') === 'active'): ?>
                        <button type="button" class="btn mp-btn-outline btn-sm w-100" disabled>Active plan</button>
                    <?php elseif (!empty($p['is_free'])): ?>
                        <button type="button" class="btn mp-btn-outline btn-sm w-100" disabled>Free tier</button>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <form method="post" action="/billing/checkout">
                                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
                                <input type="hidden" name="plan_code" value="<?= $this->esc((string) $p['code']) ?>">
                                <input type="hidden" name="billing_cycle" value="monthly">
                                <button type="submit" class="btn mp-btn-primary btn-sm w-100"><?= $isCurrent ? 'Renew monthly' : 'Choose monthly' ?></button>
                            </form>
                            <form method="post" action="/billing/checkout">
                                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
                                <input type="hidden" name="plan_code" value="<?= $this->esc((string) $p['code']) ?>">
                                <input type="hidden" name="billing_cycle" value="yearly">
                                <button type="submit" class="btn mp-btn-outline btn-sm w-100"><?= $isCurrent ? 'Renew yearly' : 'Choose yearly' ?></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
