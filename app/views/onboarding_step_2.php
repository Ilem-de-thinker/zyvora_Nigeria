<?php
declare(strict_types=1);

/**
 * Purpose: Editorial onboarding step 2 view — name, slug with live check, WhatsApp number, category.
 * Inputs: $appName, $pageTitle, $csrfToken, $draft, $categories, $errors, $flashes.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all values with $this->esc() and includes CSRF token.
 * Uses: layouts/platform, public/assets/js/onboarding.js.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Step 2 of 3',
    'flashes' => $flashes ?? [],
]);
$currentCategory = (string) ($draft['category'] ?? '');
?>
<section class="container mp-auth-shell">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-6 mp-reveal">
            <div class="mp-step-track" aria-hidden="true">
                <span class="mp-step-bar is-done"></span>
                <span class="mp-step-bar is-done"></span>
                <span class="mp-step-bar"></span>
            </div>
            <p class="mp-eyebrow mb-2">Step 2 of 3</p>
            <h1 class="mp-heading mb-2">Tell us about your business</h1>
            <p class="mp-lead mb-4">Choose your link name and add the WhatsApp number customers will message.</p>

            <form method="post" action="/onboarding/step-2" novalidate class="card mp-card p-4 p-md-5">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
                <div class="mb-3">
                    <label class="form-label" for="ob-name">Business name</label>
                    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" type="text" id="ob-name" name="name" value="<?= $this->esc((string) ($draft['name'] ?? '')) ?>" required>
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ob-slug">Your page link</label>
                    <div class="input-group">
                        <span class="input-group-text" style="background:var(--mp-bg-soft);border-color:var(--mp-border-strong);">/</span>
                        <input class="form-control<?= isset($errors['slug']) ? ' is-invalid' : '' ?>" type="text" id="ob-slug" name="slug" value="<?= $this->esc((string) ($draft['slug'] ?? '')) ?>" placeholder="your-business" required>
                        <?php if (isset($errors['slug'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['slug']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-text" id="slug-status" aria-live="polite">Letters, numbers, and hyphens only.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ob-whatsapp">WhatsApp number</label>
                    <input class="form-control<?= isset($errors['whatsapp_number']) ? ' is-invalid' : '' ?>" type="tel" id="ob-whatsapp" name="whatsapp_number" value="<?= $this->esc((string) ($draft['whatsapp_number'] ?? '')) ?>" placeholder="08012345678" required>
                    <div class="form-text">Saved in international 234 format for WhatsApp links.</div>
                    <?php if (isset($errors['whatsapp_number'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['whatsapp_number']) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="ob-category">Category</label>
                    <select class="form-select<?= isset($errors['category']) ? ' is-invalid' : '' ?>" id="ob-category" name="category" required>
                        <option value="">Choose a category</option>
                        <?php foreach (($categories ?? []) as $cat): ?>
                            <option value="<?= $this->esc((string) $cat) ?>" <?= $currentCategory === $cat ? 'selected' : '' ?>><?= $this->esc((string) $cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['category']) ?></div><?php endif; ?>
                </div>
                <div class="d-flex justify-content-between gap-2">
                    <a class="btn mp-btn-outline" href="/onboarding/step-1">Back</a>
                    <button class="btn mp-btn-primary" type="submit">Continue to step 3</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script src="/assets/js/onboarding.js"></script>
