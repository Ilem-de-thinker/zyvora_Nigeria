<?php
declare(strict_types=1);

/**
 * Purpose: How I work section variant A (numbered 3-column cards).
 * Inputs: $section, $steps.
 * Outputs: Process steps HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($steps) && empty($isPreview)) {
    return;
}
$headline = (string) ($section['headline'] ?: 'How I work');
$text = (string) ($section['text'] ?? '');
?>
<section class="sf-section" data-mp-section="how_i_work">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Process</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="sf-steps-grid">
            <?php foreach (($steps ?? []) as $idx => $step): ?>
                <div class="sf-step-card">
                    <span class="sf-step-num"><?= $this->esc((string) ($idx + 1)) ?></span>
                    <h3><?= $this->esc((string) $step['title']) ?></h3>
                    <?php if (!empty($step['note'])): ?><p><?= $this->esc((string) $step['note']) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
