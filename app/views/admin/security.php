<?php
declare(strict_types=1);

/**
 * Purpose: Admin two-factor authentication (TOTP) settings view inside layouts/admin.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $totpEnabled, $setupSecret, $otpauthUri, $csrfToken, $flashes.
 * Outputs: Setup key + verification form when off; status + disable form (requiring password) when on.
 * Security notes: Escapes all values with $this->esc(); CSRF on every POST form.
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Account safety</p>
    <h1 class="mp-heading h2 mb-1">Two-factor authentication (2FA)</h1>
    <p class="text-muted small mb-0">Protect your admin login with 6-digit time-based codes from any authenticator app.</p>
</div>

<div class="card mp-card p-4" style="max-width:560px;">
    <?php if (!empty($totpEnabled)): ?>
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">2FA is active</h2>
                <p class="small text-muted mb-0">A 6-digit code is required each time you sign in.</p>
            </div>
            <span class="badge bg-success-subtle text-success">Enabled</span>
        </div>
        <form method="post" action="/admin/security/2fa" class="border-top pt-3">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="mode" value="disable">
            <div class="mb-3">
                <label class="form-label small" for="disable-pw">Confirm current password to turn off 2FA</label>
                <input id="disable-pw" name="password" type="password" class="form-control" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-outline-danger btn-sm">Disable 2FA</button>
        </form>
    <?php else: ?>
        <h2 class="h5 fw-semibold mb-2">Enable authenticator app</h2>
        <p class="small text-muted mb-3">Add this setup key to Google Authenticator, Authy, or 1Password (Time-based, 6 digits, 30s):</p>
        <div class="p-3 rounded border bg-light mb-3">
            <div class="small text-muted mb-1">Manual setup key</div>
            <code class="fs-6 fw-semibold text-dark user-select-all"><?= $this->esc((string) $setupSecret) ?></code>
            <div class="small text-muted mt-2 text-break">URI: <code class="small"><?= $this->esc((string) $otpauthUri) ?></code></div>
        </div>
        <form method="post" action="/admin/security/2fa">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="mode" value="enable">
            <div class="mb-3">
                <label class="form-label small" for="totp-code">Enter 6-digit code from your app</label>
                <input id="totp-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control" placeholder="123456" required autocomplete="one-time-code">
            </div>
            <button type="submit" class="btn mp-btn-primary btn-sm">Verify &amp; enable 2FA</button>
        </form>
    <?php endif; ?>
</div>
