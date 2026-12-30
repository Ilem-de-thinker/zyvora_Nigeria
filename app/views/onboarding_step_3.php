<?php
declare(strict_types=1);

/**
 * Purpose: Editorial onboarding step 3 view — brand colour swatches, custom picker, and logo upload.
 * Inputs: $appName, $pageTitle, $csrfToken, $draft, $swatches, $errors, $flashes.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all values with $this->esc() and includes CSRF token.
 * Uses: layouts/platform, public/assets/js/onboarding.js.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Step 3 of 3',
    'flashes' => $flashes ?? [],
]);
$currentColor = (string) ($draft['brand_color'] ?? '#1d352d');
?>
<section class="container mp-auth-shell">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-6 mp-reveal">
            <div class="mp-step-track" aria-hidden="true">
                <span class="mp-step-bar is-done"></span>
                <span class="mp-step-bar is-done"></span>
                <span class="mp-step-bar is-done"></span>
            </div>
            <p class="mp-eyebrow mb-2">Step 3 of 3</p>
            <h1 class="mp-heading mb-2">Style your page</h1>
            <p class="mp-lead mb-4">Pick a calm brand colour and optionally upload your logo.</p>

            <form method="post" action="/onboarding/step-3" enctype="multipart/form-data" class="card mp-card p-4 p-md-5">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
                <div class="mb-4">
                    <label class="form-label d-block">Brand colour</label>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach (($swatches ?? []) as $hex => $label): ?>
                            <button type="button" class="btn btn-sm mp-btn-outline py-1 px-2 d-flex align-items-center gap-2 js-color-swatch" data-color="<?= $this->esc((string) $hex) ?>">
                                <span class="d-inline-block rounded-circle border" style="width:14px;height:14px;background-color:<?= $this->esc((string) $hex) ?>;"></span>
                                <span class="small"><?= $this->esc((string) $label) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <input class="form-control form-control-color" type="color" id="ob-brand-color" name="brand_color" value="<?= $this->esc($currentColor) ?>" aria-label="Custom brand colour">
                        <span class="small text-muted" id="brand-color-label"><?= $this->esc($currentColor) ?></span>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="ob-logo">Logo (optional)</label>
                    <input class="form-control<?= isset($errors['logo']) ? ' is-invalid' : '' ?>" type="file" id="ob-logo" name="logo" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPEG, PNG, or WebP. Maximum 5 MB.</div>
                    <?php if (isset($errors['logo'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['logo']) ?></div><?php endif; ?>
                </div>
                <div class="d-flex justify-content-between gap-2">
                    <a class="btn mp-btn-outline" href="/onboarding/step-2">Back</a>
                    <button class="btn mp-btn-primary" type="submit">Finish setup</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script src="/assets/js/onboarding.js"></script>
