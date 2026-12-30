<?php
declare(strict_types=1);

/**
 * Purpose: Interactive HTML/CSS live-looking merchant page preview for the Home hero (no stock images).
 * Inputs: None (static editorial demo switching between Store and Business views via platform.js).
 * Outputs: Layered browser-frame preview HTML with Store/Business switcher.
 * Security notes: Static trusted markup; zero external image requests.
 * Uses: public/assets/css/platform.css, public/assets/js/platform.js.
 */
?>
<div class="mp-preview-shell">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="mp-meta text-uppercase fw-semibold">Live page preview</span>
        <div class="mp-mode-switch" role="group" aria-label="Switch preview type">
            <button type="button" class="mp-mode-btn is-active js-preview-mode" data-mode="store" aria-pressed="true">Store</button>
            <button type="button" class="mp-mode-btn js-preview-mode" data-mode="business" aria-pressed="false">Business</button>
        </div>
    </div>

    <div class="mp-preview-frame">
        <div class="mp-preview-bar">
            <span class="d-flex gap-1" aria-hidden="true">
                <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:#d6d0c5;"></span>
                <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:#d6d0c5;"></span>
                <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:#d6d0c5;"></span>
            </span>
            <div class="mp-preview-url" id="hero-preview-url">zyvora.com.ng/zuri-linen</div>
        </div>

        <div data-preview-panel="store">
            <div class="mp-preview-banner">
                <p class="small text-uppercase mb-1" style="letter-spacing:0.1em;opacity:0.78;">Lagos &middot; Ready to wear</p>
                <p class="h4 mb-1" style="font-family:var(--mp-font-display);">Zuri Linen House</p>
                <p class="small mb-0" style="opacity:0.86;">Hand-finished resort shirts and tailored sets delivered nationwide.</p>
            </div>
            <div class="p-3 p-sm-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="mp-preview-tile">
                            <div class="mp-preview-swatch" style="background:linear-gradient(145deg,#e4dfd5,#c9bfae);"></div>
                            <p class="small fw-semibold mb-1">Adire Resort Shirt</p>
                            <p class="small text-muted mb-2">&#8358;28,500</p>
                            <span class="d-block text-center small py-1 rounded" style="background:#e7eee9;color:#1b3d33;font-weight:600;">Order on WhatsApp</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="mp-preview-tile">
                            <div class="mp-preview-swatch" style="background:linear-gradient(145deg,#dce4de,#9eb5a6);"></div>
                            <p class="small fw-semibold mb-1">Palm Linen Trousers</p>
                            <p class="small text-muted mb-2">&#8358;34,000</p>
                            <span class="d-block text-center small py-1 rounded" style="background:#e7eee9;color:#1b3d33;font-weight:600;">Order on WhatsApp</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div data-preview-panel="business" class="d-none">
            <div class="mp-preview-banner is-business">
                <p class="small text-uppercase mb-1" style="letter-spacing:0.1em;opacity:0.78;">Abuja &middot; Interior Architecture</p>
                <p class="h4 mb-1" style="font-family:var(--mp-font-display);">Ade &amp; Partners Studio</p>
                <p class="small mb-0" style="opacity:0.86;">Calm residential interiors, space planning, and custom millwork.</p>
            </div>
            <div class="p-3 p-sm-4 d-grid gap-2">
                <div class="mp-preview-tile d-flex justify-content-between align-items-center">
                    <div>
                        <p class="small fw-semibold mb-0">Living Space Consultation</p>
                        <p class="small text-muted mb-0">90-minute walkthrough &amp; moodboard</p>
                    </div>
                    <span class="small fw-semibold">&#8358;75,000</span>
                </div>
                <div class="mp-preview-tile d-flex justify-content-between align-items-center">
                    <div>
                        <p class="small fw-semibold mb-0">Full Apartment Styling</p>
                        <p class="small text-muted mb-0">Concept to final handover</p>
                    </div>
                    <span class="small fw-semibold">Custom quote</span>
                </div>
                <div class="pt-1">
                    <span class="d-block text-center small py-2 rounded" style="background:#2d3b46;color:#fff;font-weight:600;">Send an enquiry</span>
                </div>
            </div>
        </div>
    </div>

    <div class="mp-preview-note" id="hero-preview-note">
        Buyers tap one item and open WhatsApp with the order ready.
    </div>
</div>
