<?php
declare(strict_types=1);

/**
 * Purpose: Polite isolated storefront unavailable view when a merchant's subscription has lapsed or paused.
 * Inputs: $business, $theme, $reason.
 * Outputs: Minimal isolated HTML5 page (HTTP 503).
 * Security notes: Escapes all merchant text with $this->esc(); shares no CSS with platform.
 * Uses: public/assets/css/storefront.css.
 */

$t = $theme ?? [];
$name = (string) ($business['name'] ?? 'This store');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc($name) ?> — Temporarily unavailable</title>
    <link rel="stylesheet" href="/assets/css/storefront.css">
    <style>
        :root {
            --sf-brand: <?= $this->esc((string) ($t['brand'] ?? '#1f2933')) ?>;
            --sf-brand-ink: <?= $this->esc((string) ($t['brand_ink'] ?? '#ffffff')) ?>;
            --sf-bg: <?= $this->esc((string) ($t['bg'] ?? '#f7f5f0')) ?>;
            --sf-bg-alt: <?= $this->esc((string) ($t['bg_alt'] ?? '#efece5')) ?>;
            --sf-surface: <?= $this->esc((string) ($t['surface'] ?? '#ffffff')) ?>;
            --sf-ink: <?= $this->esc((string) ($t['ink'] ?? '#171614')) ?>;
            --sf-muted: <?= $this->esc((string) ($t['muted'] ?? '#5b5852')) ?>;
            --sf-border: <?= $this->esc((string) ($t['border'] ?? '#e2ddd3')) ?>;
            --sf-font-display: <?= (string) ($t['font_display'] ?? '"Newsreader", Georgia, serif') ?>;
            --sf-font-body: <?= (string) ($t['font_body'] ?? '"Plus Jakarta Sans", sans-serif') ?>;
        }
    </style>
</head>
<body class="sf-body" style="justify-content:center;align-items:center;padding:2rem;text-align:center;">
    <div style="max-width:460px;">
        <p class="sf-eyebrow"><?= ($business['type'] ?? 'store') === 'business' ? 'Page unavailable' : 'Store unavailable' ?></p>
        <h1 class="sf-h1" style="font-size:2.1rem;"><?= $this->esc($name) ?></h1>
        <p class="sf-lead" style="margin-inline:auto;">
            <?= $this->esc((string) ($reason ?? 'This page is currently unavailable. Please check back later.')) ?>
        </p>
        <a class="sf-btn" href="/">Back to Zyvora NG</a>
    </div>
</body>
</html>
