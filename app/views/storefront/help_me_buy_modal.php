<?php
declare(strict_types=1);

/**
 * Purpose: Guided "Help me buy" / "Help me choose" interactive concierge dialog for Storefront and Business pages.
 * Inputs: $business (array), $categories (array).
 * Outputs: Modal dialog HTML with budget/occasion/category quick chips, query input, and dynamic recommendations slot.
 * Security notes: Static chips + escaped labels only; fetch posts CSRF token cleanly; results rendered safely in JS via textContent.
 * Uses: public/assets/css/storefront.css, public/assets/js/storefront.js.
 */

$isBiz = (string) ($business['type'] ?? 'store') === 'business';
$bizName = (string) ($business['name'] ?? 'Store');
$cats = is_array($categories ?? null) ? array_slice($categories, 0, 6) : [];
?>
<div id="sf-help-modal" class="sf-modal sf-hidden" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="sf-help-title">
    <div class="sf-modal-dialog sf-modal-dialog-wide">
        <div class="sf-modal-head">
            <div>
                <strong id="sf-help-title" style="font-family:var(--sf-font-display);font-size:1.3rem;font-weight:500;">
                    <?= $isBiz ? 'Help me choose the right service' : 'Help me buy' ?>
                </strong>
            </div>
            <button type="button" class="sf-btn sf-btn-sm js-sf-help-close" aria-label="Close concierge">Close</button>
        </div>
        <div class="sf-modal-body">
            <p class="sf-modal-sub">
                <?= $isBiz
                    ? 'Tell us your brief or budget and we will suggest the best service package from ' . $this->esc($bizName) . '.'
                    : 'Pick a budget or occasion below and get tailored picks from ' . $this->esc($bizName) . '.' ?>
            </p>

            <form id="sf-help-form" novalidate>
                <div class="sf-concierge-group">
                    <span class="sf-concierge-label">1. Budget</span>
                    <div class="sf-concierge-chips" data-group="budget">
                        <button type="button" class="sf-concierge-chip is-active" data-val="">Any budget</button>
                        <button type="button" class="sf-concierge-chip" data-val="under_25k">Under &#8358;25,000</button>
                        <button type="button" class="sf-concierge-chip" data-val="25k_50k">&#8358;25,000 – &#8358;50,000</button>
                        <button type="button" class="sf-concierge-chip" data-val="over_50k">Above &#8358;50,000</button>
                    </div>
                </div>

                <?php if (!$isBiz && $cats !== []): ?>
                    <div class="sf-concierge-group">
                        <span class="sf-concierge-label">2. Collection</span>
                        <div class="sf-concierge-chips" data-group="category">
                            <button type="button" class="sf-concierge-chip is-active" data-val="">All</button>
                            <?php foreach ($cats as $c): ?>
                                <button type="button" class="sf-concierge-chip" data-val="<?= $this->esc((string) $c['slug']) ?>"><?= $this->esc((string) $c['name']) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="sf-concierge-group">
                    <span class="sf-concierge-label"><?= (!$isBiz && $cats !== []) ? '3.' : '2.' ?> Occasion or priority</span>
                    <div class="sf-concierge-chips" data-group="occasion">
                        <button type="button" class="sf-concierge-chip is-active" data-val="">Any</button>
                        <button type="button" class="sf-concierge-chip" data-val="gift">Gift</button>
                        <button type="button" class="sf-concierge-chip" data-val="everyday">Everyday</button>
                        <button type="button" class="sf-concierge-chip" data-val="event">Special event</button>
                        <button type="button" class="sf-concierge-chip" data-val="urgent">Fast / urgent</button>
                    </div>
                </div>

                <div class="sf-field">
                    <label for="sf-help-query">What are you looking for? (optional)</label>
                    <div style="display:flex;gap:0.55rem;">
                        <input id="sf-help-query" type="text" class="sf-input" maxlength="200" placeholder="<?= $isBiz ? 'Describe what you need...' : 'Search by item, style, or budget...' ?>">
                        <button id="sf-help-submit" type="submit" class="sf-btn sf-btn-brand">Find picks</button>
                    </div>
                </div>
            </form>

            <div id="sf-help-error" class="sf-alert sf-alert-error sf-hidden" role="alert"></div>
            <div id="sf-help-advice" class="sf-alert sf-alert-success sf-hidden"></div>
            <div id="sf-help-results" class="sf-concierge-results"></div>
        </div>
    </div>
</div>
