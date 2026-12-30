<?php
declare(strict_types=1);

/**
 * Purpose: Content checklist panel inside the Page Editor showing empty fields on the live page with direct edit links.
 * Inputs: $checklist (array from get_content_checklist()).
 * Outputs: Compact list of complete/missing items.
 * Security notes: Escapes all labels, hints, and hrefs with $this->esc().
 */

$items = is_array($checklist ?? null) ? $checklist : [];
$missingCount = count(array_filter($items, static fn (array $i): bool => empty($i['ok'])));
?>
<div class="d-grid gap-2">
    <div class="small text-muted mb-1">
        <?= $missingCount === 0 ? 'All essential fields are filled.' : $missingCount . ' field' . ($missingCount === 1 ? '' : 's') . ' still empty on your live page.' ?>
    </div>
    <?php foreach ($items as $item): ?>
        <?php $ok = !empty($item['ok']); ?>
        <div class="border rounded-3 p-2 d-flex align-items-start justify-content-between gap-2 bg-white">
            <div class="min-w-0">
                <div class="small fw-semibold">
                    <i class="bi <?= $ok ? 'bi-check-circle-fill text-success' : 'bi-circle text-warning' ?> me-1" aria-hidden="true"></i>
                    <?= $this->esc((string) $item['label']) ?>
                </div>
                <div class="text-muted" style="font-size:0.74rem;"><?= $this->esc((string) $item['hint']) ?></div>
            </div>
            <?php if (!$ok): ?>
                <a href="<?= $this->esc((string) $item['href']) ?>" class="btn mp-btn-outline btn-sm py-0 px-2 flex-shrink-0" style="font-size:0.74rem;">Edit</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
