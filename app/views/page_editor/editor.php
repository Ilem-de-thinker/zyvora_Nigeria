<?php
declare(strict_types=1);

/**
 * Purpose: Full-screen Page editor layout at /dashboard/page (uses platform.css ONLY).
 * Inputs: $appName, $pageTitle, $business, $type, $draft, $revision, $allowedSections, $presets, $versions, $previewUrl, $publicUrl, $csrfToken.
 * Outputs: Full-screen HTML5 editor with top bar, left 3-tab panel, centered preview iframe, mobile bottom sheet, and modals.
 * Security notes: Embeds escaped initial JSON state; CSRF token included; preview iframe points to owner-only route.
 * Uses: panel_style.php, panel_sections.php, panel_settings.php, version_modal.php, page_editor_*.js.
 */

$initialPayload = json_encode([
    'businessId' => (int) $business['id'],
    'type' => $type,
    'revision' => (int) $revision,
    'csrfToken' => (string) $csrfToken,
    'previewUrl' => (string) $previewUrl,
    'draft' => $draft,
    'allowedSections' => $allowedSections,
    'versions' => $versions,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc((string) $pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Barlow+Condensed:wght@600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,400&family=Inter+Tight:wght@500;600;700&family=Libre+Baskerville:wght@400;700&family=Lora:wght@500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&family=Source+Sans+3:wght@400;600;700&family=Space+Grotesk:wght@400;500;700&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#1b3d33">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= $this->esc((string) ($appName ?? 'Zyvora NG')) ?>">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/platform.css">
</head>
<body class="mp-pe-body" data-csrf-token="<?= $this->esc((string) $csrfToken) ?>">
    <header class="mp-pe-topbar">
        <div class="mp-pe-topbar-group">
            <a href="/dashboard" class="btn mp-btn-outline btn-sm"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Dashboard</a>
            <button type="button" id="mp-pe-sidebar-toggle" class="btn mp-btn-outline btn-sm" aria-pressed="false" title="Toggle editor sidebar"><i class="bi bi-layout-sidebar" aria-hidden="true"></i></button>
            <span class="fw-semibold text-truncate d-none d-sm-inline" style="max-width:160px;"><?= $this->esc((string) $business['name']) ?></span>
            <span id="mp-pe-autosave" class="mp-pe-status" aria-live="polite">Saved</span>
        </div>

        <div class="mp-pe-topbar-group mp-pe-device-group" role="group" aria-label="Preview device size">
            <button type="button" class="btn btn-sm mp-btn-outline is-active js-pe-device" data-device="desktop"><i class="bi bi-display me-1" aria-hidden="true"></i>Desktop</button>
            <button type="button" class="btn btn-sm mp-btn-outline js-pe-device" data-device="tablet"><i class="bi bi-tablet me-1" aria-hidden="true"></i>Tablet</button>
            <button type="button" class="btn btn-sm mp-btn-outline js-pe-device" data-device="mobile"><i class="bi bi-phone me-1" aria-hidden="true"></i>Mobile</button>
        </div>

        <div class="mp-pe-topbar-group">
            <button type="button" id="mp-pe-undo" class="btn mp-btn-outline btn-sm" title="Undo (Ctrl+Z)" disabled><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Undo</button>
            <button type="button" id="mp-pe-redo" class="btn mp-btn-outline btn-sm" title="Redo (Ctrl+Y)" disabled><i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Redo</button>
            <button type="button" class="btn mp-btn-outline btn-sm d-none d-md-inline-flex align-items-center js-pe-open-versions"><i class="bi bi-clock-history me-1" aria-hidden="true"></i>History</button>
            <a href="<?= $this->esc((string) $previewUrl) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm d-none d-md-inline-flex align-items-center"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Preview</a>
            <button type="button" id="mp-pe-publish" class="btn mp-btn-primary btn-sm px-3"><i class="bi bi-send me-1" aria-hidden="true"></i>Publish</button>
        </div>
    </header>

    <div id="mp-pe-second-tab-banner" class="mp-pe-tab-banner d-none" role="alert">
        This page editor is open in another tab. Changes saved there may conflict with this tab — reload to stay in sync.
    </div>

    <div id="mp-pe-error-banner" class="alert alert-danger rounded-0 mb-0 py-2 px-3 small d-none" role="alert"></div>

    <main id="mp-pe-workspace" class="mp-pe-workspace">
        <aside id="mp-pe-panel" class="mp-pe-panel" aria-label="Page editor controls">
            <button type="button" id="mp-pe-sheet-toggle" class="mp-pe-mobile-toggle" aria-expanded="false">
                Edit page style &amp; sections &uarr;
            </button>
            <div class="mp-pe-tabs" role="tablist">
                <button type="button" class="mp-pe-tab is-active js-pe-tab" data-tab="style" role="tab" aria-selected="true"><i class="bi bi-palette me-1" aria-hidden="true"></i>Style</button>
                <button type="button" class="mp-pe-tab js-pe-tab" data-tab="sections" role="tab" aria-selected="false"><i class="bi bi-layout-text-window-reverse me-1" aria-hidden="true"></i>Sections</button>
                <button type="button" class="mp-pe-tab js-pe-tab" data-tab="settings" role="tab" aria-selected="false"><i class="bi bi-sliders me-1" aria-hidden="true"></i>Settings</button>
                <button type="button" class="mp-pe-tab js-pe-tab" data-tab="checklist" role="tab" aria-selected="false"><i class="bi bi-check2-square me-1" aria-hidden="true"></i>Check</button>
            </div>
            <div class="mp-pe-panel-body">
                <div id="mp-pe-pane-style" class="js-pe-pane">
                    <?php $this->insert('page_editor/panel_style', ['draft' => $draft, 'presets' => $presets, 'business' => $business, 'previewItems' => $previewItems ?? []]); ?>
                </div>
                <div id="mp-pe-pane-sections" class="js-pe-pane d-none">
                    <?php $this->insert('page_editor/panel_sections', ['draft' => $draft, 'allowedSections' => $allowedSections]); ?>
                </div>
                <div id="mp-pe-pane-settings" class="js-pe-pane d-none">
                    <?php $this->insert('page_editor/panel_settings', ['draft' => $draft, 'versions' => $versions, 'publicUrl' => $publicUrl]); ?>
                </div>
                <div id="mp-pe-pane-checklist" class="js-pe-pane d-none">
                    <?php $this->insert('page_editor/panel_checklist', ['checklist' => $checklist ?? []]); ?>
                </div>
            </div>
        </aside>

        <section class="mp-pe-stage" aria-label="Live page preview">
            <div id="mp-pe-frame-wrap" class="mp-pe-frame-wrap" data-device="desktop">
                <iframe id="mp-pe-iframe" class="mp-pe-iframe" src="<?= $this->esc((string) $previewUrl) ?>" title="Live draft preview"></iframe>
            </div>
        </section>
    </main>

    <?php $this->insert('page_editor/version_modal', ['versions' => $versions, 'csrfToken' => $csrfToken]); ?>

    <script id="mp-pe-initial-state" type="application/json"><?= (string) $initialPayload ?></script>
    <script src="/assets/vendor/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/modals.js"></script>
    <script src="/assets/js/page_editor_autosave.js"></script>
    <script src="/assets/js/page_editor_preview.js"></script>
    <script src="/assets/js/page_editor_crop.js"></script>
    <script src="/assets/js/page_editor_slides.js"></script>
    <script src="/assets/js/page_editor_sections.js"></script>
    <script src="/assets/js/pwa.js" defer></script>
</body>
</html>
