<?php
declare(strict_types=1);

/**
 * Purpose: Restyled split-screen sign-in form view.
 * Inputs: $appName, $pageTitle, $csrfToken, $errors, $old, $flashes, optional $brand, $baseDomain.
 * Outputs: Clean sign-in form injected into layouts/auth.
 * Security notes: Escapes all values with $this->esc(); CSRF token included; preserves POST /login contract.
 */

$brandShort = (string) ($appName ?? ($brand['shortName'] ?? 'Zyvora NG'));
$this->layout('layouts/auth', [
    'appName' => $brandShort,
    'pageTitle' => $pageTitle ?? 'Sign in',
    'flashes' => $flashes ?? [],
    'brand' => $brand ?? null,
    'baseDomain' => $baseDomain ?? null,
    'authImage' => '/assets/img/auth-store.jpg',
    'authImageAlt' => 'Sunlit boutique interior with neatly arranged garments and ceramics',
    'authKicker' => 'Merchant portal',
    'authHeadline' => 'Run your store with <em>quiet clarity.</em>',
    'authLead' => 'Sign in to update your products, manage orders, review enquiries, and edit your live page.',
    'authHighlights' => [
        'One dashboard for products, services, and orders',
        'Direct WhatsApp customer messaging built in',
        'Instant updates across your live storefront',
    ],
    'topSwitchHref' => '/register',
    'topSwitchLabel' => 'Create account',
]);
?>
<p class="za-eyebrow">Welcome back</p>
<h1 class="za-title">Sign in to <?= $this->esc($brandShort) ?></h1>
<p class="za-subtitle">Manage your business link, catalogue, and customer enquiries.</p>

<?php $this->insert('partials/google_signin_button', [
    'label' => 'Continue with Google',
    'variant' => 'auth',
    'dividerAfter' => true,
]); ?>

<form method="post" action="/login" novalidate data-za-form>
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">

    <div class="za-field">
        <label class="za-label" for="login-email">Email address</label>
        <input
            class="za-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
            type="email"
            id="login-email"
            name="email"
            value="<?= $this->esc((string) ($old['email'] ?? '')) ?>"
            placeholder="you@domain.com"
            required
            autocomplete="email"
            autofocus
        >
        <?php if (isset($errors['email'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <div class="za-field-lg">
        <div class="za-label-row">
            <label class="za-label" for="login-password">Password</label>
            <a class="za-inline-link" href="/forgot-password">Forgot password?</a>
        </div>
        <div class="za-input-wrap">
            <input
                class="za-input has-toggle<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                type="password"
                id="login-password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >
            <button type="button" class="za-pw-toggle" data-za-pw-toggle="login-password" aria-label="Show password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <?php if (isset($errors['password'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['password']) ?></p>
        <?php endif; ?>
    </div>

    <button class="za-submit" type="submit" data-busy-text="Signing in...">Sign in</button>
</form>

<p class="za-form-foot">New to <?= $this->esc($brandShort) ?>? <a href="/register">Create a free account</a></p>
