<?php
declare(strict_types=1);

/**
 * Purpose: Reusable editorial section heading partial (eyebrow, title, optional lead copy).
 * Inputs: $eyebrow (string), $title (string), optional $lead (string), optional $centered (bool).
 * Outputs: Styled heading block HTML.
 * Security notes: Escapes all text via $this->esc().
 * Uses: public/assets/css/platform.css.
 */

$isCentered = !empty($centered);
?>
<div class="<?= $isCentered ? 'text-center mx-auto ' : '' ?>mb-4 mb-md-5 mp-reveal" data-mp-anim="curtain" style="<?= $isCentered ? 'max-width:62ch;' : 'max-width:60ch;' ?>">
    <?php if (!empty($eyebrow)): ?>
        <p class="mp-eyebrow mb-2"><?= $this->esc((string) $eyebrow) ?></p>
    <?php endif; ?>
    <h2 class="mp-heading mb-3"><?= $this->esc((string) ($title ?? '')) ?></h2>
    <?php if (!empty($lead)): ?>
        <p class="mp-lead mb-0<?= $isCentered ? ' mx-auto' : '' ?>"><?= $this->esc((string) $lead) ?></p>
    <?php endif; ?>
</div>
