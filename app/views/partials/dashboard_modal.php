<?php
declare(strict_types=1);

/**
 * Purpose: Reusable stackable modal partial (centred dialog on desktop, slide-up sheet on mobile).
 * Inputs: $id (string), $title (string), $size ('sm'|'md'|'lg'), $bodyHtml (string), optional $titleId (string).
 * Outputs: Accessible modal layer controlled by public/assets/js/modals.js.
 * Security notes: $id, $title, and $size are escaped; callers MUST escape all user values inside $bodyHtml.
 * Uses: public/assets/js/modals.js, public/assets/css/platform.css.
 */

$modalSize = in_array(($size ?? 'md'), ['sm', 'md', 'lg'], true) ? (string) $size : 'md';
$headingId = (string) ($titleId ?? ($id . '-title'));
?>
<div id="<?= $this->esc((string) $id) ?>" class="mp-modal-layer mp-modal-<?= $this->esc($modalSize) ?>" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="<?= $this->esc($headingId) ?>" hidden>
    <div class="mp-modal-panel">
        <div class="mp-modal-head">
            <h2 id="<?= $this->esc($headingId) ?>" class="h5 mb-0 fw-semibold"><?= $this->esc((string) $title) ?></h2>
            <button type="button" class="btn-close" data-mp-modal-close aria-label="Close"></button>
        </div>
        <div class="mp-modal-body">
            <?= $bodyHtml ?>
        </div>
    </div>
</div>
