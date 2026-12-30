<?php
declare(strict_types=1);

/**
 * Purpose: Storefront About page view.
 * Inputs: $business, $theme, $categories, SEO vars.
 * Outputs: HTML section injected into storefront/layout.
 * Security notes: Escapes all merchant content with $this->esc().
 * Uses: app/views/storefront/layout.php.
 */

$this->layout('storefront/layout', get_defined_vars());
?>
<?php
$aboutText = trim((string) ($business['about_text'] ?? ''));
$deliveryNote = trim((string) ($business['delivery_note'] ?? ''));
$paymentNote = trim((string) ($business['payment_note'] ?? ''));
$previewMode = !empty($isPreview);
?>
<section class="sf-section">
    <div class="sf-container" style="max-width:780px;">
        <p class="sf-eyebrow">About</p>
        <h1 class="sf-h1"><?= $this->esc((string) ($business['name'] ?? 'Store')) ?></h1>
        <?php if ($aboutText !== ''): ?>
            <p class="sf-lead" style="white-space:pre-line;"><?= $this->esc($aboutText) ?></p>
        <?php elseif ($previewMode): ?>
            <?= editor_prompt_html('Add your About text in Dashboard → Content.', true) ?>
        <?php endif; ?>
        <?php if ($deliveryNote !== '' || $paymentNote !== ''): ?>
            <div class="sf-trust" style="margin-top:2rem;grid-template-columns:1fr;">
                <?php if ($deliveryNote !== ''): ?>
                    <div class="sf-trust-item">
                        <strong>Delivery details</strong>
                        <p><?= $this->esc($deliveryNote) ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($paymentNote !== ''): ?>
                    <div class="sf-trust-item">
                        <strong>Payment information</strong>
                        <p><?= $this->esc($paymentNote) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
