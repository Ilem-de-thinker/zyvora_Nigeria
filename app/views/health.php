<?php
declare(strict_types=1);

/**
 * Purpose: Read-only health check view displaying PHP, extension, database, and folder writability status.
 * Inputs: $appName (string), $pageTitle (string), $checks (array), $allOk (bool).
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all check labels, details, and fix messages via $this->esc().
 * Uses: app/views/layouts/platform.php.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Health check',
]);
?>
<section class="container py-5">
    <div class="mb-4">
        <p class="mp-eyebrow mb-2">System Check</p>
        <h1 class="mp-heading mb-2">
            <?= ($allOk ?? false) ? 'Everything looks healthy.' : 'Some checks need attention.' ?>
        </h1>
        <p class="text-muted mb-0">Confirming PHP version, required extensions, database setup, and writable folders.</p>
    </div>

    <div class="card mp-card">
        <div class="table-responsive">
            <table class="table mp-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th scope="col">Check</th>
                        <th scope="col">Result</th>
                        <th scope="col">Status</th>
                        <th scope="col">Fix</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($checks ?? []) as $check): ?>
                        <tr>
                            <td class="fw-medium"><?= $this->esc((string) $check['label']) ?></td>
                            <td class="text-muted"><?= $this->esc((string) $check['detail']) ?></td>
                            <td>
                                <?php if ($check['ok']): ?>
                                    <span class="mp-status-ok">Pass</span>
                                <?php else: ?>
                                    <span class="mp-status-fail">Fix needed</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <?= $check['fix'] !== '' ? $this->esc((string) $check['fix']) : '—' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
