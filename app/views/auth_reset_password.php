<?php
declare(strict_types=1);

/**
 * Purpose: Restyled split-screen reset-password view.
 * Inputs: $appName, $pageTitle, $csrfToken, $token, $errors, $flashes, optional $brand, $baseDomain.
 * Outputs: Clean new-password form injected into layouts/auth.
 * Security notes: Escapes token and errors with $this->esc(); CSRF token included; preserves POST /reset-password contract.
 */

$brandShort = (string) ($appName ?? ($brand['shortName'] ?? 'Zyvora NG'));
$this->layout('layouts/auth', [
    'appName' => $brandShort,
    'pageTitle' => $pageTitle ?? 'Reset password',
    'flashes' => $flashes ?? [],
    'brand' => $brand ?? null,
    'baseDomain' => $baseDomain ?? null,
    'authImage' => '/assets/img/auth-studio.jpg',
    'authImageAlt' => 'Sunlit creative workspace with notebook, fabric swatches, and greenery',
    'authKicker' => 'Security update',
    'authHeadline' => 'Choose a strong <em>new password.</em>',
    'authLead' => 'Use at least 8 characters with a mix of letters, numbers, or symbols to keep your account protected.',
    'topSwitchHref' => '/login',
    'topSwitchLabel' => 'Sign in',
]);
?>
<p class="za-eyebrow">New password</p>
<h1 class="za-title">Choose a new password</h1>
<p class="za-subtitle">Use at least 8 characters to keep your merchant account protected.</p>

<form method="post" action="/reset-password" novalidate data-za-form>
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
    <input type="hidden" name="token" value="<?= $this->esc((string) ($token ?? '')) ?>">

    <div class="za-field">
        <label class="za-label" for="reset-password">New password</label>
        <div class="za-input-wrap">
            <input
                class="za-input has-toggle<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                type="password"
                id="reset-password"
                name="password"
                minlength="8"
                placeholder="Minimum 8 characters"
                required
                autocomplete="new-password"
                autofocus
            >
            <button type="button" class="za-pw-toggle" data-za-pw-toggle="reset-password" aria-label="Show password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <div class="za-strength" data-za-strength-for="reset-password" data-level="0" aria-live="polite">
            <div class="za-strength-bars" aria-hidden="true">
                <span class="za-strength-seg"></span>
                <span class="za-strength-seg"></span>
                <span class="za-strength-seg"></span>
                <span class="za-strength-seg"></span>
            </div>
            <span class="za-strength-label"></span>
        </div>
        <?php if (isset($errors['password'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['password']) ?></p>
        <?php endif; ?>
    </div>

    <div class="za-field-lg">
        <label class="za-label" for="reset-password-confirm">Confirm new password</label>
        <div class="za-input-wrap">
            <input
                class="za-input has-toggle<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                type="password"
                id="reset-password-confirm"
                name="password_confirmation"
                minlength="8"
                placeholder="Re-enter new password"
                required
                autocomplete="new-password"
            >
            <button type="button" class="za-pw-toggle" data-za-pw-toggle="reset-password-confirm" aria-label="Show password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <p class="za-match-note" data-za-match-a="reset-password" data-za-match-b="reset-password-confirm" aria-live="polite"></p>
        <?php if (isset($errors['password_confirmation'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['password_confirmation']) ?></p>
        <?php endif; ?>
    </div>

    <button class="za-submit" type="submit" data-busy-text="Updating password...">Update password</button>
</form>

<p class="za-form-foot"><a href="/login">Back to sign in</a></p>
