<?php
declare(strict_types=1);

/**
 * Purpose: Reusable closing call-to-action band partial.
 * Inputs: $heading (string), $body (string), $primaryLabel (string), $primaryHref (string).
 * Outputs: Deep botanical green editorial CTA section HTML.
 * Security notes: Escapes all text and URLs via $this->esc().
 * Uses: public/assets/css/platform.css.
 */
?>
<section class="container mp-section pt-2">
    <div class="mp-cta-band mp-reveal" data-mp-anim="curtain">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h2 class="mp-heading mb-3" style="color:#f7f5f0;"><?= $this->esc((string) ($heading ?? 'Ready to share your business link?')) ?></h2>
                <p class="mb-0" style="color:rgba(247,245,240,0.82);max-width:54ch;">
                    <?= $this->esc((string) ($body ?? 'Set up a polished Store or Business page in minutes and receive orders or enquiries right on WhatsApp.')) ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a class="btn btn-light px-4 py-2 fw-semibold" style="color:#1b3d33;border-radius:8px;" href="<?= $this->esc((string) ($primaryHref ?? '/register')) ?>">
                    <?= $this->esc((string) ($primaryLabel ?? 'Create your page')) ?>
                </a>
            </div>
        </div>
    </div>
</section>
