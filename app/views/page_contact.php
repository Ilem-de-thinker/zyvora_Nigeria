<?php
declare(strict_types=1);

/**
 * Purpose: Public Contact form view for GET /contact.
 * Inputs: $appName, $pageTitle, $csrfToken, $errors, $old, $flashes.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all values via $this->esc() and includes CSRF hidden input.
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Contact',
    'flashes' => $flashes ?? [],
]);
?>
<section class="container mp-hero pb-5">
    <div class="row g-5">
        <div class="col-lg-5 mp-reveal">
            <p class="mp-eyebrow mb-3">Contact</p>
            <h1 class="mp-display mb-3">We are here to <em>help.</em></h1>
            <p class="mp-lead mb-4">Questions about plans, onboarding, or moving your page? Send us a note and our team will reply promptly.</p>
            <div class="card mp-card p-4">
                <p class="mp-meta text-uppercase fw-semibold mb-1">Hours</p>
                <p class="small mb-3">Monday &ndash; Friday, 9:00 AM &ndash; 6:00 PM WAT</p>
                <p class="mp-meta text-uppercase fw-semibold mb-1">Before you write</p>
                <p class="small mb-0">You may find a fast answer on our <a href="/faq">FAQ page</a>.</p>
            </div>
        </div>

        <div class="col-lg-7 mp-reveal">
            <form method="post" action="/contact" class="card mp-card p-4 p-md-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="contact-name">Your name</label>
                        <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" type="text" id="contact-name" name="name" value="<?= $this->esc((string) ($old['name'] ?? '')) ?>" required>
                        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['name']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-email">Email address</label>
                        <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="contact-email" name="email" value="<?= $this->esc((string) ($old['email'] ?? '')) ?>" required>
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['email']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-phone">Phone / WhatsApp (optional)</label>
                        <input class="form-control" type="tel" id="contact-phone" name="phone" value="<?= $this->esc((string) ($old['phone'] ?? '')) ?>" placeholder="08012345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-subject">Subject</label>
                        <input class="form-control<?= isset($errors['subject']) ? ' is-invalid' : '' ?>" type="text" id="contact-subject" name="subject" value="<?= $this->esc((string) ($old['subject'] ?? '')) ?>" required>
                        <?php if (isset($errors['subject'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['subject']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="contact-message">Message</label>
                        <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="contact-message" name="message" rows="5" required><?= $this->esc((string) ($old['message'] ?? '')) ?></textarea>
                        <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= $this->esc((string) $errors['message']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn mp-btn-primary px-4" type="submit">Send message</button>
                </div>
            </form>
        </div>
    </div>
</section>
