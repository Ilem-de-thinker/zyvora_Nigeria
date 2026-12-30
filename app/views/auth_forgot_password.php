<?php
declare(strict_types=1);

/**
 * Purpose: Restyled split-screen forgot-password view.
 * Inputs: $appName, $pageTitle, $csrfToken, $flashes, optional $brand, $baseDomain.
 * Outputs: Clean account recovery form injected into layouts/auth.
 * Security notes: Escapes all values with $this->esc(); CSRF token included; preserves POST /forgot-password contract.
 */

$brandShort = (string) ($appName ?? ($brand['shortName'] ?? 'Zyvora NG'));
$this->layout('layouts/auth', [
    'appName' => $brandShort,
    'pageTitle' => $pageTitle ?? 'Forgot password',
    'flashes' => $flashes ?? [],
    'brand' => $brand ?? null,
    'baseDomain' => $baseDomain ?? null,
    'authImage' => '/assets/img/auth-store.jpg',
    'authImageAlt' => 'Sunlit boutique interior with neatly arranged garments and ceramics',
    'authKicker' => 'Account recovery',
    'authHeadline' => 'Back into your account in <em>moments.</em>',
    'authLead' => 'Request a single-use reset link sent securely to the email address tied to your account.',
    'topSwitchHref' => '/login',
    'topSwitchLabel' => 'Sign in',
]);
?>
<p class="za-eyebrow">Account recovery</p>
<h1 class="za-title">Reset your password</h1>
<p class="za-subtitle">Enter your email address and we will send a reset link if an account exists.</p>

<form method="post" action="/forgot-password" novalidate data-za-form>
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">

    <div class="za-field-lg">
        <label class="za-label" for="forgot-email">Email address</label>
        <input
            class="za-input"
            type="email"
            id="forgot-email"
            name="email"
            placeholder="you@domain.com"
            required
            autocomplete="email"
            autofocus
        >
    </div>

    <button class="za-submit" type="submit" data-busy-text="Sending link...">Send reset link</button>
</form>

<p class="za-form-foot">Remembered your password? <a href="/login">Back to sign in</a></p>
