<?php
declare(strict_types=1);

/**
 * Purpose: Render the "Continue with Google" button partial on login, register, and onboarding screens.
 * Inputs: $label (optional string), $googleEnabled (optional bool), $variant (optional 'auth'|'default'), $dividerAfter (optional bool).
 * Outputs: Accessible link styled consistently with auth.css or platform.css pointing to /auth/google.
 * Security notes: Zero inline JS or secrets; links only to local server route /auth/google.
 */

$btnLabel = (string) ($label ?? 'Continue with Google');
$variant = (string) ($variant ?? 'default');
$dividerAfter = !empty($dividerAfter);
$enabled = isset($googleEnabled) ? (bool) $googleEnabled : (trim((string) ($_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '')) !== '' && trim((string) ($_ENV['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: '')) !== '');
if ($enabled):
    if ($variant === 'auth'):
?>
<div class="za-google-wrap">
    <?php if (!$dividerAfter): ?>
        <div class="za-divider">or</div>
    <?php endif; ?>
    <a href="/auth/google" class="za-google-btn">
        <i class="bi bi-google" aria-hidden="true"></i>
        <span><?= $this->esc($btnLabel) ?></span>
    </a>
    <?php if ($dividerAfter): ?>
        <div class="za-divider">or continue with email</div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="my-3">
    <div class="d-flex align-items-center gap-2 mb-3">
        <hr class="flex-grow-1 my-0">
        <span class="small text-muted">or</span>
        <hr class="flex-grow-1 my-0">
    </div>
    <a href="/auth/google" class="btn mp-btn-outline w-100 d-flex align-items-center justify-content-center gap-2">
        <i class="bi bi-google" aria-hidden="true"></i>
        <span><?= $this->esc($btnLabel) ?></span>
    </a>
</div>
<?php
    endif;
endif;
?>
