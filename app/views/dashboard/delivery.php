<?php
declare(strict_types=1);

/**
 * Purpose: Merchant dashboard form for pickup/delivery fees and editable store policies (delivery, refund, contact).
 * Inputs: $business, $delivery, $csrfToken, $flashes.
 * Outputs: Dashboard HTML form using platform.css only.
 * Security notes: Escapes all values with $this->esc(); includes CSRF token.
 * Uses: app/views/layouts/dashboard.php.
 */

$this->layout('layouts/dashboard', get_defined_vars());
$areasLines = [];
foreach (($delivery['areas'] ?? []) as $a) {
    $areasLines[] = (string) $a['name'] . ': ' . number_format(((int) $a['fee_kobo']) / 100, 0, '.', '');
}
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Delivery &amp; policies</h1>
        <p class="text-muted small mb-0">Set pickup, delivery fees, and the notes shown on your storefront footer and checkout.</p>
    </div>
</div>

<form method="post" action="/dashboard/delivery" class="mp-card p-4" style="max-width:720px;">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">

    <h2 class="h5 mb-3">Pickup &amp; delivery fees</h2>
    <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" id="dl-pickup" name="pickup_enabled" value="1"<?= !empty($delivery['pickup_enabled']) ? ' checked' : '' ?>>
        <label class="form-check-label" for="dl-pickup">Allow free in-store pickup</label>
    </div>

    <div class="mb-3">
        <label for="dl-mode" class="form-label small fw-semibold">Delivery pricing</label>
        <select id="dl-mode" name="delivery_mode" class="form-select form-select-sm" style="max-width:300px;">
            <option value="flat"<?= ($delivery['mode'] ?? 'flat') === 'flat' ? ' selected' : '' ?>>Flat fee for all orders</option>
            <option value="area"<?= ($delivery['mode'] ?? '') === 'area' ? ' selected' : '' ?>>Fee per area (list below)</option>
            <option value="none"<?= ($delivery['mode'] ?? '') === 'none' ? ' selected' : '' ?>>No delivery (pickup only)</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="dl-flat" class="form-label small fw-semibold">Flat delivery fee (&#8358;)</label>
        <input type="text" id="dl-flat" name="flat_fee_naira" class="form-control form-control-sm" style="max-width:220px;" value="<?= $this->esc(number_format(((int) ($delivery['flat_fee_kobo'] ?? 0)) / 100, 0, '.', '')) ?>" placeholder="2500">
    </div>

    <div class="mb-4">
        <label for="dl-areas" class="form-label small fw-semibold">Area fees (one per line: Area: Fee in &#8358;)</label>
        <textarea id="dl-areas" name="areas_text" class="form-control form-control-sm" rows="4" placeholder="Lekki: 2500&#10;Ikeja: 3000&#10;Abuja: 5000"><?= $this->esc(implode("\n", $areasLines)) ?></textarea>
        <div class="form-text">Buyers choose their area at checkout and the server adds the exact fee automatically.</div>
    </div>

    <hr class="my-4">
    <h2 class="h5 mb-3">Store policies</h2>
    <div class="mb-3">
        <label for="pol-delivery" class="form-label small fw-semibold">Delivery note</label>
        <textarea id="pol-delivery" name="delivery_note" class="form-control form-control-sm" rows="2" maxlength="400" placeholder="Same-day Lagos dispatch before 2pm; 2–4 days nationwide."><?= $this->esc((string) ($business['delivery_note'] ?? '')) ?></textarea>
    </div>
    <div class="mb-3">
        <label for="pol-refund" class="form-label small fw-semibold">Refund &amp; exchange note</label>
        <textarea id="pol-refund" name="refund_note" class="form-control form-control-sm" rows="2" maxlength="400" placeholder="Exchanges accepted within 7 days in unused condition."><?= $this->esc((string) ($business['refund_note'] ?? '')) ?></textarea>
    </div>
    <div class="mb-4">
        <label for="pol-contact" class="form-label small fw-semibold">Contact email (optional)</label>
        <input type="email" id="pol-contact" name="contact_email" class="form-control form-control-sm" style="max-width:340px;" value="<?= $this->esc((string) ($business['contact_email'] ?? '')) ?>" placeholder="orders@yourstore.ng">
    </div>

    <button type="submit" class="btn mp-btn-primary px-4">Save delivery &amp; policies</button>
</form>
