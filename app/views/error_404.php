<?php
declare(strict_types=1);

/**
 * Purpose: Friendly 404 / 405 error view for missing pages or unsupported methods.
 * Inputs: $appName (string), $pageTitle (string), $errorCode (string), $errorHeading (string), $errorMessage (string).
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Shows no internal paths or stack traces; escapes all output via $this->esc().
 * Uses: app/views/layouts/platform.php.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Page not found',
]);
?>
<section class="container mp-hero">
    <div class="row">
        <div class="col-md-8 col-lg-6">
            <p class="mp-eyebrow mb-3">Error <?= $this->esc($errorCode ?? '404') ?></p>
            <h1 class="mp-heading mb-3"><?= $this->esc($errorHeading ?? 'Page not found') ?></h1>
            <p class="mp-lead mb-4">
                <?= $this->esc($errorMessage ?? 'The page you requested could not be found.') ?>
            </p>
            <a class="btn mp-btn-primary px-4 py-2" href="/">Return home</a>
        </div>
    </div>
</section>
