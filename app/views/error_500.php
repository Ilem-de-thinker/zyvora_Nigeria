<?php
declare(strict_types=1);

/**
 * Purpose: Friendly 500 error view shown when an unexpected server error occurs.
 * Inputs: $appName (string), $pageTitle (string), $debugHint (string).
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Never displays stack traces, file paths, or SQL error text.
 * Uses: app/views/layouts/platform.php.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Something went wrong',
]);
?>
<section class="container mp-hero">
    <div class="row">
        <div class="col-md-8 col-lg-6">
            <p class="mp-eyebrow mb-3">Error 500</p>
            <h1 class="mp-heading mb-3">Something went wrong on our side.</h1>
            <p class="mp-lead mb-4">
                We have logged the problem and are looking into it. Please try again in a moment.
            </p>
            <?php if (!empty($debugHint)): ?>
                <p class="small text-muted mb-4"><?= $this->esc((string) $debugHint) ?></p>
            <?php endif; ?>
            <a class="btn mp-btn-primary px-4 py-2" href="/">Return home</a>
        </div>
    </div>
</section>
