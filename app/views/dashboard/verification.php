<?php
declare(strict_types=1);

/**
 * Purpose: 4-step merchant KYC verification wizard & status screen at GET /dashboard/verification.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $submission, $kycStatus,
 *         $isLocked, $activeStep, $requireCac, $retentionDays, $banks, $hasEncKey, $csrfToken, $flashes.
 * Security notes: Displays masked NIN only (last 3 digits); CSRF on every POST; never renders document paths.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$sub = is_array($submission) ? $submission : [];
$maskedNin = !empty($sub['nin_last3']) ? kyc_mask_nin((string) $sub['nin_last3']) : '';
$badgeClass = match ($kycStatus) {
    'approved' => 'bg-success-subtle text-success',
    'submitted', 'pending', 'in_review' => 'bg-warning-subtle text-dark',
    'rejected', 'revoked' => 'bg-danger-subtle text-danger',
    'needs_more_info' => 'bg-info-subtle text-info',
    default => 'bg-secondary-subtle text-secondary',
};
$statusLabel = ucwords(str_replace('_', ' ', $kycStatus));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Online payments unlock</p>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <h1 class="mp-heading h2 mb-0">Business verification (KYC)</h1>
        <span class="badge <?= $badgeClass ?>"><?= $this->esc($statusLabel) ?></span>
    </div>
    <p class="text-muted small mb-0 mt-1">Your store is already live for WhatsApp orders, enquiries, and bookings. Verify once to accept online payments.</p>
</div>

<?php if (!$hasEncKey): ?>
    <div class="alert alert-warning small">KYC encryption key is not configured in this environment yet. Set <code>KYC_ENCRYPTION_KEY</code> in <code>.env</code> before submitting NIN data.</div>
<?php endif; ?>

<?php if ($kycStatus === 'approved'): ?>
    <div class="card mp-card p-4">
        <h2 class="h5 fw-semibold text-success mb-1">Verification approved</h2>
        <p class="small text-muted mb-3">Your identity and business details are verified. You can now connect your payout bank account and switch on online payments.</p>
        <a href="/dashboard/payouts" class="btn mp-btn-primary btn-sm">Go to Payouts</a>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php if ($isLocked): ?>
    <div class="card mp-card p-4">
        <h2 class="h5 fw-semibold mb-1">Submission under review</h2>
        <p class="small text-muted mb-2">Submitted <?= $this->esc(substr((string) ($sub['submitted_at'] ?? $sub['updated_at'] ?? ''), 0, 10)) ?>. Our team reviews requests oldest-first and will email you when finished.</p>
        <ul class="small text-muted mb-0">
            <li>NIN: <strong><?= $this->esc($maskedNin ?: 'Saved securely') ?></strong></li>
            <li>Business: <strong><?= $this->esc((string) ($sub['business_name'] ?? $business['name'])) ?></strong></li>
            <li>Payout account: <strong><?= $this->esc((string) ($sub['payout_bank_name'] ?? '')) ?> · ••••<?= $this->esc((string) ($sub['payout_account_last4'] ?? '')) ?></strong></li>
        </ul>
    </div>
    <?php return; ?>
<?php endif; ?>

<?php if (in_array($kycStatus, ['rejected', 'revoked', 'needs_more_info'], true) && !empty($sub['reviewer_note'])): ?>
    <div class="alert alert-warning small mb-4">
        <strong>Reviewer message:</strong> <?= $this->esc((string) $sub['reviewer_note']) ?>
        <div class="mt-1">Please update the requested fields below and resubmit.</div>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ([1 => '1. Identity & NIN', 2 => '2. Business & CAC', 3 => '3. Payout account', 4 => '4. Review & submit'] as $n => $lbl): ?>
        <a href="/dashboard/verification?step=<?= $n ?>" class="btn btn-sm <?= $activeStep === $n ? 'mp-btn-primary' : 'mp-btn-outline' ?>"><?= $this->esc($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="card mp-card p-4">
    <?php if ($activeStep === 1): ?>
        <h2 class="h5 fw-semibold mb-1">Step 1 — Identity &amp; NIN</h2>
        <p class="small text-muted mb-3">Your NIN is encrypted at rest and never shown publicly. <a href="/kyc-privacy" target="_blank" rel="noopener">Read how we protect your ID</a>.</p>
        <form method="post" action="/dashboard/verification" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="step" value="1">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-fname">Legal full name</label>
                    <input id="kyc-fname" name="full_name" class="form-control" required value="<?= $this->esc((string) ($sub['full_name'] ?? $user['name'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-dob">Date of birth</label>
                    <input id="kyc-dob" name="dob" type="date" class="form-control" required value="<?= $this->esc((string) ($sub['dob'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-phone">Phone number</label>
                    <input id="kyc-phone" name="phone" class="form-control" required value="<?= $this->esc((string) ($sub['phone'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-nin">NIN (11 digits) <?= $maskedNin !== '' ? '— saved: ' . $this->esc($maskedNin) : '' ?></label>
                    <input id="kyc-nin" name="nin" inputmode="numeric" pattern="[0-9\s\-]{11,15}" maxlength="15" class="form-control" autocomplete="off" placeholder="<?= $maskedNin !== '' ? 'Leave blank to keep saved NIN' : '12345678901' ?>" <?= $maskedNin === '' ? 'required' : '' ?>>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="kyc-addr">Residential address</label>
                    <input id="kyc-addr" name="residential_address" class="form-control" required value="<?= $this->esc((string) ($sub['residential_address'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-nin-doc">NIN slip / ID card (JPG, PNG, or PDF, max 5 MB)</label>
                    <input id="kyc-nin-doc" name="nin_doc" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control" <?= empty($sub['nin_doc_path']) ? 'required' : '' ?>>
                    <?php if (!empty($sub['nin_doc_path'])): ?><div class="form-text text-success">Document uploaded.</div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-selfie-doc">Clear selfie holding ID (JPG or PNG, max 5 MB)</label>
                    <input id="kyc-selfie-doc" name="selfie_doc" type="file" accept=".jpg,.jpeg,.png" class="form-control" <?= empty($sub['selfie_doc_path']) ? 'required' : '' ?>>
                    <?php if (!empty($sub['selfie_doc_path'])): ?><div class="form-text text-success">Selfie uploaded.</div><?php endif; ?>
                </div>
            </div>
            <div class="mt-4"><button type="submit" class="btn mp-btn-primary">Save &amp; continue &rarr;</button></div>
        </form>
    <?php elseif ($activeStep === 2): ?>
        <h2 class="h5 fw-semibold mb-1">Step 2 — Business details<?= $requireCac ? ' &amp; CAC (required)' : ' &amp; CAC (optional)' ?></h2>
        <p class="small text-muted mb-3"><?= $requireCac ? 'Platform policy currently requires CAC registration details before enabling online payments.' : 'CAC registration is currently optional. Provide it if your business is registered.' ?></p>
        <form method="post" action="/dashboard/verification" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="step" value="2">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-btype">Business type</label>
                    <select id="kyc-btype" name="business_type" class="form-select">
                        <option value="individual" <?= ($sub['business_type'] ?? '') === 'individual' ? 'selected' : '' ?>>Individual / Sole seller</option>
                        <option value="registered" <?= ($sub['business_type'] ?? '') === 'registered' ? 'selected' : '' ?>>Registered business (CAC)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-bname">Registered or trading name</label>
                    <input id="kyc-bname" name="business_name" class="form-control" required value="<?= $this->esc((string) ($sub['business_name'] ?? $business['name'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-cac">CAC RC / BN number <?= $requireCac ? '(required)' : '(optional)' ?></label>
                    <input id="kyc-cac" name="cac_number" class="form-control" value="<?= $this->esc((string) ($sub['cac_number'] ?? '')) ?>" <?= $requireCac ? 'required' : '' ?>>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-cac-doc">CAC certificate (JPG, PNG, or PDF, max 5 MB)</label>
                    <input id="kyc-cac-doc" name="cac_doc" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control" <?= ($requireCac && empty($sub['cac_doc_path'])) ? 'required' : '' ?>>
                    <?php if (!empty($sub['cac_doc_path'])): ?><div class="form-text text-success">Certificate uploaded.</div><?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="kyc-baddr">Business address</label>
                    <input id="kyc-baddr" name="business_address" class="form-control" value="<?= $this->esc((string) ($sub['business_address'] ?? $business['address_text'] ?? '')) ?>">
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <a href="/dashboard/verification?step=1" class="btn mp-btn-outline">&larr; Back</a>
                <button type="submit" class="btn mp-btn-primary">Save &amp; continue &rarr;</button>
            </div>
        </form>
    <?php elseif ($activeStep === 3): ?>
        <h2 class="h5 fw-semibold mb-1">Step 3 — Payout bank account</h2>
        <p class="small text-muted mb-3">We store only your bank name, account holder name, and last 4 digits here. After approval, you will verify the account with Paystack in Payouts.</p>
        <form method="post" action="/dashboard/verification">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="step" value="3">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-bank">Bank</label>
                    <input id="kyc-bank" name="payout_bank_name" class="form-control" list="mp-banks-list" required value="<?= $this->esc((string) ($sub['payout_bank_name'] ?? '')) ?>" placeholder="e.g. GTBank, Access Bank, Zenith">
                    <datalist id="mp-banks-list">
                        <?php foreach ($banks as $bk): ?><option value="<?= $this->esc((string) $bk['name']) ?>"></option><?php endforeach; ?>
                    </datalist>
                    <input type="hidden" name="payout_bank_code" value="<?= $this->esc((string) ($sub['payout_bank_code'] ?? '000')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="kyc-acct-num">10-digit NUBAN <?= !empty($sub['payout_account_last4']) ? '(saved: ••••' . $this->esc((string) $sub['payout_account_last4']) . ')' : '' ?></label>
                    <input id="kyc-acct-num" name="payout_account_number" inputmode="numeric" maxlength="10" class="form-control" autocomplete="off" <?= empty($sub['payout_account_last4']) ? 'required' : '' ?>>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="kyc-acct-name">Account holder name</label>
                    <input id="kyc-acct-name" name="payout_account_name" class="form-control" required value="<?= $this->esc((string) ($sub['payout_account_name'] ?? '')) ?>">
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <a href="/dashboard/verification?step=2" class="btn mp-btn-outline">&larr; Back</a>
                <button type="submit" class="btn mp-btn-primary">Save &amp; review &rarr;</button>
            </div>
        </form>
    <?php else: ?>
        <h2 class="h5 fw-semibold mb-1">Step 4 — Review &amp; submit</h2>
        <div class="p-3 rounded-3 mb-3 small" style="background:var(--mp-bg-alt,#f5f2eb);border:1px solid var(--mp-border,#e2ddd3);">
            <div><strong>Identity:</strong> <?= $this->esc((string) ($sub['full_name'] ?? '—')) ?> · NIN <?= $this->esc($maskedNin ?: 'Missing') ?></div>
            <div><strong>Documents:</strong> ID <?= !empty($sub['nin_doc_path']) ? 'Uploaded' : 'Missing' ?> · Selfie <?= !empty($sub['selfie_doc_path']) ? 'Uploaded' : 'Missing' ?> · CAC <?= !empty($sub['cac_doc_path']) ? 'Uploaded' : ($requireCac ? 'Missing' : 'Optional') ?></div>
            <div><strong>Business:</strong> <?= $this->esc((string) ($sub['business_name'] ?? $business['name'])) ?> <?= !empty($sub['cac_number']) ? '(' . $this->esc((string) $sub['cac_number']) . ')' : '' ?></div>
            <div><strong>Payout:</strong> <?= $this->esc((string) ($sub['payout_bank_name'] ?? '—')) ?> · ••••<?= $this->esc((string) ($sub['payout_account_last4'] ?? '—')) ?> (<?= $this->esc((string) ($sub['payout_account_name'] ?? '—')) ?>)</div>
        </div>
        <form method="post" action="/dashboard/verification">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="step" value="4">
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="consent" value="1" id="kyc-consent" required>
                <label class="form-check-label small" for="kyc-consent">
                    I confirm these details belong to me and consent to Zyvora encrypting and reviewing my NIN and uploaded documents strictly for payout verification and fraud prevention. Rejected or abandoned records are purged after <?= (int) $retentionDays ?> days. See <a href="/kyc-privacy" target="_blank" rel="noopener">KYC privacy notice</a>.
                </label>
            </div>
            <div class="d-flex gap-2">
                <a href="/dashboard/verification?step=3" class="btn mp-btn-outline">&larr; Back</a>
                <button type="submit" class="btn mp-btn-primary">Submit for verification</button>
            </div>
        </form>
    <?php endif; ?>
</div>
