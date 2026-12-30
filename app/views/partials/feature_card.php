<?php
declare(strict_types=1);

/**
 * Purpose: Reusable editorial feature card partial (numbered label, heading, concise body).
 * Inputs: $index (string), $title (string), $body (string), optional $tag (string).
 * Outputs: Card HTML block.
 * Security notes: Escapes all values with $this->esc().
 * Uses: public/assets/css/platform.css.
 */
?>
<article class="card mp-card mp-card-lift h-100 p-4 mp-reveal" data-mp-anim="scale">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="mp-meta text-uppercase fw-semibold"><?= $this->esc((string) ($index ?? '')) ?></span>
        <?php if (!empty($tag)): ?>
            <span class="mp-badge"><?= $this->esc((string) $tag) ?></span>
        <?php endif; ?>
    </div>
    <h3 class="h5 fw-semibold mb-2"><?= $this->esc((string) ($title ?? '')) ?></h3>
    <p class="text-muted small mb-0"><?= $this->esc((string) ($body ?? '')) ?></p>
</article>
