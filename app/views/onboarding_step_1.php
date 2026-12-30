<?php
declare(strict_types=1);

/**
 * Purpose: Editorial onboarding step 1 view — choose Store or Business.
 * Inputs: $appName, $pageTitle, $csrfToken, $selectedType, $errors, $flashes.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all values with $this->esc() and includes CSRF token.
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Step 1 of 3',
    'flashes' => $flashes ?? [],
]);
$selected = (string) ($selectedType ?? '');
?>
<section class="container mp-auth-shell">
    <div class="row justify-content-center">
        <div class="col-lg-8 mp-reveal">
            <div class="mp-step-track" aria-hidden="true">
                <span class="mp-step-bar is-done"></span>
                <span class="mp-step-bar"></span>
                <span class="mp-step-bar"></span>
            </div>
            <p class="mp-eyebrow mb-2">Step 1 of 3</p>
            <h1 class="mp-heading mb-2">What kind of business are you running?</h1>
            <p class="mp-lead mb-4">We tailor your public layout and dashboard checklist around how customers buy from you.</p>

            <?php if (isset($errors['type'])): ?>
                <div class="alert alert-danger" role="alert"><?= $this->esc((string) $errors['type']) ?></div>
            <?php endif; ?>

            <form method="post" action="/onboarding/step-1">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="card mp-card mp-card-lift h-100 p-4 d-block" for="type-store" style="cursor:pointer;">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="type-store" value="store" <?= $selected === 'store' ? 'checked' : '' ?> required>
                                <span class="form-check-label d-block ms-2">
                                    <span class="mp-badge d-inline-block mb-2">Products</span>
                                    <span class="h3 d-block mb-2" style="font-family:var(--mp-font-display);">Store</span>
                                    <span class="text-muted small d-block">I sell products. Showcase items with Naira prices and take orders straight on WhatsApp.</span>
                                </span>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="card mp-card mp-card-lift h-100 p-4 d-block" for="type-business" style="cursor:pointer;">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="type-business" value="business" <?= $selected === 'business' ? 'checked' : '' ?> required>
                                <span class="form-check-label d-block ms-2">
                                    <span class="mp-badge d-inline-block mb-2">Services</span>
                                    <span class="h3 d-block mb-2" style="font-family:var(--mp-font-display);">Business</span>
                                    <span class="text-muted small d-block">I offer services. Present your services, past work portfolio, and customer enquiries.</span>
                                </span>
                            </div>
                        </label>
                    </div>
                </div>
                <button class="btn mp-btn-primary px-4" type="submit">Continue to step 2</button>
            </form>
            <?php $this->insert('partials/google_signin_button', ['label' => 'Link or switch account with Google']); ?>
        </div>
    </div>
</section>
