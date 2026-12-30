<?php
declare(strict_types=1);

/**
 * Purpose: Reusable Bootstrap FAQ accordion partial.
 * Inputs: $accordionId (string), $items (array of ['question' => string, 'answer' => string]).
 * Outputs: Styled Bootstrap accordion HTML.
 * Security notes: Escapes IDs, questions, and answers with $this->esc().
 * Uses: public/assets/css/platform.css, Bootstrap Collapse JS.
 */

$idPrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($accordionId ?? 'faq')) ?: 'faq';
?>
<div class="accordion mp-accordion mp-reveal" id="<?= $this->esc($idPrefix) ?>">
    <?php foreach (($items ?? []) as $idx => $item): ?>
        <?php $panelId = $idPrefix . '-item-' . $idx; ?>
        <div class="accordion-item">
            <h3 class="accordion-header">
                <button
                    class="accordion-button<?= $idx === 0 ? '' : ' collapsed' ?>"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#<?= $this->esc($panelId) ?>"
                    aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
                    aria-controls="<?= $this->esc($panelId) ?>"
                >
                    <?= $this->esc((string) $item['question']) ?>
                </button>
            </h3>
            <div
                id="<?= $this->esc($panelId) ?>"
                class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>"
                data-bs-parent="#<?= $this->esc($idPrefix) ?>"
            >
                <div class="accordion-body">
                    <?= $this->esc((string) $item['answer']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
