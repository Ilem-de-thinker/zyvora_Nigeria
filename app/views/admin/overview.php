<?php
declare(strict_types=1);

/**
 * Purpose: Admin overview metrics view showing merchants, active subscriptions, MRR, signups, and review counts.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $totalMerchants, $activeMerchants, $activeSubscriptions,
 *         $monthlyRevenueDisplay, $newSignups, $pendingKyc, $unreadMessages, $recentMerchants, $csrfToken, $flashes.
 * Outputs: Renders inside layouts/admin.
 * Security notes: Escapes all dynamic text via $this->esc().
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Overview</p>
    <h1 class="mp-heading h2 mb-1">Platform summary</h1>
    <p class="text-muted small mb-0">Live counts across merchants, subscriptions, and pending reviews.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card mp-card p-3 h-100">
            <div class="small text-muted mb-1">Merchants</div>
            <div class="h2 mb-0"><?= $this->esc((string) $totalMerchants) ?></div>
            <div class="small text-muted mt-1"><?= $this->esc((string) $activeMerchants) ?> active</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card mp-card p-3 h-100">
            <div class="small text-muted mb-1">Active subscriptions</div>
            <div class="h2 mb-0"><?= $this->esc((string) $activeSubscriptions) ?></div>
            <div class="small text-muted mt-1">Paid &amp; current</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card mp-card p-3 h-100">
            <div class="small text-muted mb-1">Monthly revenue</div>
            <div class="h2 mb-0"><?= $this->esc((string) $monthlyRevenueDisplay) ?></div>
            <div class="small text-muted mt-1">Estimated MRR</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card mp-card p-3 h-100">
            <div class="small text-muted mb-1">New signups</div>
            <div class="h2 mb-0"><?= $this->esc((string) $newSignups) ?></div>
            <div class="small text-muted mt-1">Last 30 days</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <a href="/admin/kyc" class="card mp-card p-3 text-decoration-none d-flex flex-row justify-content-between align-items-center">
            <div>
                <div class="fw-semibold text-dark">KYC review queue</div>
                <div class="small text-muted">Pending identity submissions</div>
            </div>
            <span class="mp-badge"><?= $this->esc((string) $pendingKyc) ?> pending</span>
        </a>
    </div>
    <div class="col-md-6">
        <a href="/admin/messages" class="card mp-card p-3 text-decoration-none d-flex flex-row justify-content-between align-items-center">
            <div>
                <div class="fw-semibold text-dark">Contact messages</div>
                <div class="small text-muted">Unread enquiries from the platform site</div>
            </div>
            <span class="mp-badge"><?= $this->esc((string) $unreadMessages) ?> new</span>
        </a>
    </div>
    <div class="col-md-6">
        <a href="/admin/reports" class="card mp-card p-3 text-decoration-none d-flex flex-row justify-content-between align-items-center">
            <div>
                <div class="fw-semibold text-dark">Store reports</div>
                <div class="small text-muted">Reports submitted from public pages</div>
            </div>
            <span class="mp-badge">Review</span>
        </a>
    </div>
    <div class="col-md-6">
        <form method="post" action="/admin/reminders/run" class="card mp-card p-3 d-flex flex-row justify-content-between align-items-center">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <div>
                <div class="fw-semibold text-dark">Subscription expiry reminders</div>
                <div class="small text-muted">Send deduplicated 7-day &amp; 1-day email notices</div>
            </div>
            <button type="submit" class="btn mp-btn-outline btn-sm flex-shrink-0">Run now</button>
        </form>
    </div>
</div>

<div class="card mp-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold mb-0">Recent merchants</h2>
        <a href="/admin/merchants" class="small text-decoration-none">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Business</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentMerchants === []): ?>
                    <tr><td colspan="5" class="text-muted text-center py-4">No merchants yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentMerchants as $m): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= $this->esc((string) $m['name']) ?></div>
                                <div class="small text-muted">/<?= $this->esc((string) $m['slug']) ?> · <?= $this->esc((string) $m['email']) ?></div>
                            </td>
                            <td><span class="mp-badge"><?= $this->esc(ucfirst((string) $m['type'])) ?></span></td>
                            <td><span class="badge <?= (string) $m['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= $this->esc(ucfirst((string) $m['status'])) ?></span></td>
                            <td class="small text-muted"><?= $this->esc(substr((string) $m['created_at'], 0, 10)) ?></td>
                            <td class="text-end"><a href="/admin/merchants/<?= (int) $m['id'] ?>" class="btn mp-btn-outline btn-sm">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
