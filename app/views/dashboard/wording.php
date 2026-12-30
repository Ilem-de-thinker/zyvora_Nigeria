<?php
declare(strict_types=1);

/**
 * Purpose: Simple Store Wording screen allowing merchants to override button and interface labels.
 * Inputs: $business, $defaults, $overrides, $csrfToken.
 * Outputs: Form posted to /dashboard/wording.
 * Security notes: Escapes all labels and override values with $this->esc().
 */

$this->layout('layouts/dashboard', [
    'appName' => $appName,
    'pageTitle' => $pageTitle,
    'activeSection' => 'wording',
    'user' => $user,
    'business' => $business,
    'csrfToken' => $csrfToken,
    'flashes' => $flashes,
]);
?>
<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1">Store wording</h1>
    <p class="text-muted small mb-0">Personalize the main button and navigation labels shown to customers. Leave any field blank to use the default text.</p>
</div>

<form method="post" action="/dashboard/wording" class="card border-0 shadow-sm">
    <div class="card-body">
        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
        <div class="row g-3">
            <?php foreach ($defaults as $key => $defLabel): ?>
                <?php $val = (string) ($overrides[$key] ?? ''); ?>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1"><?= $this->esc(ucwords(str_replace('_', ' ', (string) $key))) ?></label>
                    <input type="text"
                           name="wording[<?= $this->esc((string) $key) ?>]"
                           class="form-control form-control-sm"
                           maxlength="120"
                           placeholder="<?= $this->esc((string) $defLabel) ?>"
                           value="<?= $this->esc($val) ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn mp-btn-primary px-4">Save wording</button>
        </div>
    </div>
</form>
