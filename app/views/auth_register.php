<?php
declare(strict_types=1);

/**
 * Purpose: Restyled split-screen account registration view.
 * Inputs: $appName, $pageTitle, $csrfToken, $errors, $old, $flashes, optional $brand, $baseDomain.
 * Outputs: Clean registration form injected into layouts/auth.
 * Security notes: Escapes all values with $this->esc(); CSRF token included; preserves POST /register contract.
 */

$brandShort = (string) ($appName ?? ($brand['shortName'] ?? 'Zyvora NG'));
$domainLabel = (string) ($baseDomain ?? ($brand['domain'] ?? 'zyvora.com.ng'));
$this->layout('layouts/auth', [
    'appName' => $brandShort,
    'pageTitle' => $pageTitle ?? 'Create account',
    'flashes' => $flashes ?? [],
    'brand' => $brand ?? null,
    'baseDomain' => $domainLabel,
    'authImage' => '/assets/img/auth-studio.jpg',
    'authImageAlt' => 'Sunlit creative workspace with notebook, fabric swatches, and greenery',
    'authKicker' => 'Start free',
    'authHeadline' => 'Claim your link and welcome buyers on <em>WhatsApp.</em>',
    'authLead' => 'Set up a product store or service page in three calm steps. No card required.',
    'authHighlights' => [
        'Custom link at ' . $domainLabel . '/your-name',
        'Product stores and booking-ready service pages',
        'Designed mobile-first for customers across Nigeria',
    ],
    'topSwitchHref' => '/login',
    'topSwitchLabel' => 'Sign in',
]);
?>
<p class="za-eyebrow">Create your account</p>
<h1 class="za-title">Get started with <?= $this->esc($brandShort) ?></h1>
<p class="za-subtitle">Enter your details below to begin setting up your page.</p>

<?php $this->insert('partials/google_signin_button', [
    'label' => 'Continue with Google',
    'variant' => 'auth',
    'dividerAfter' => true,
]); ?>

<form method="post" action="/register" novalidate data-za-form>
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">

    <div class="za-field">
        <label class="za-label" for="reg-name">Full name</label>
        <input
            class="za-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
            type="text"
            id="reg-name"
            name="name"
            value="<?= $this->esc((string) ($old['name'] ?? '')) ?>"
            placeholder="Your full name"
            required
            autocomplete="name"
            autofocus
        >
        <?php if (isset($errors['name'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['name']) ?></p>
        <?php endif; ?>
    </div>

    <div class="za-field">
        <label class="za-label" for="reg-email">Email address</label>
        <input
            class="za-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
            type="email"
            id="reg-email"
            name="email"
            value="<?= $this->esc((string) ($old['email'] ?? '')) ?>"
            placeholder="you@domain.com"
            required
            autocomplete="email"
        >
        <?php if (isset($errors['email'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['email']) ?></p>
        <?php endif; ?>
    </div>

    <div class="za-field">
        <label class="za-label" for="reg-password">Password</label>
        <div class="za-input-wrap">
            <input
                class="za-input has-toggle<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                type="password"
                id="reg-password"
                name="password"
                minlength="8"
                placeholder="Minimum 8 characters"
                required
                autocomplete="new-password"
            >
            <button type="button" class="za-pw-toggle" data-za-pw-toggle="reg-password" aria-label="Show password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <div class="za-strength" data-za-strength-for="reg-password" data-level="0" aria-live="polite">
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

    <div class="za-field">
        <label class="za-label" for="reg-password-confirm">Confirm password</label>
        <div class="za-input-wrap">
            <input
                class="za-input has-toggle<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                type="password"
                id="reg-password-confirm"
                name="password_confirmation"
                minlength="8"
                placeholder="Re-enter password"
                required
                autocomplete="new-password"
            >
            <button type="button" class="za-pw-toggle" data-za-pw-toggle="reg-password-confirm" aria-label="Show password" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
        <p class="za-match-note" data-za-match-a="reg-password" data-za-match-b="reg-password-confirm" aria-live="polite"></p>
        <?php if (isset($errors['password_confirmation'])): ?>
            <p class="za-error" role="alert"><?= $this->esc((string) $errors['password_confirmation']) ?></p>
        <?php endif; ?>
    </div>

    <div class="za-check">
        <input
            type="checkbox"
            id="reg-terms"
            name="terms_accepted"
            value="1"<?= !empty($old['terms_accepted']) ? ' checked' : '' ?>
            required
        >
        <label for="reg-terms">
            I agree to the <a href="/terms" target="_blank" rel="noopener">Terms of Service</a> and <a href="/privacy" target="_blank" rel="noopener">Privacy Policy</a>.
        </label>
    </div>
    <?php if (isset($errors['terms_accepted'])): ?>
        <p class="za-error" role="alert" style="margin-top:-0.95rem;margin-bottom:1.1rem;"><?= $this->esc((string) $errors['terms_accepted']) ?></p>
    <?php endif; ?>

    <button class="za-submit" type="submit" data-busy-text="Creating account...">Create account</button>
</form>

<p class="za-form-foot">Already have an account? <a href="/login">Sign in</a></p>
