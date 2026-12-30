<?php
declare(strict_types=1);

/**
 * Purpose: Reusable editorial testimonial quote card.
 * Inputs: $quote (string), $name (string), $business (string), $city (string).
 * Outputs: Blockquote card HTML.
 * Security notes: Escapes all values via $this->esc().
 * Uses: public/assets/css/platform.css.
 */
?>
<figure class="card mp-card h-100 p-4 mb-0 mp-reveal">
    <blockquote class="mb-4" style="font-family:var(--mp-font-display);font-size:1.22rem;line-height:1.45;">
        &ldquo;<?= $this->esc((string) ($quote ?? '')) ?>&rdquo;
    </blockquote>
    <figcaption class="mt-auto small">
        <strong class="d-block"><?= $this->esc((string) ($name ?? '')) ?></strong>
        <span class="text-muted"><?= $this->esc((string) ($business ?? '')) ?> &middot; <?= $this->esc((string) ($city ?? '')) ?></span>
    </figcaption>
</figure>
