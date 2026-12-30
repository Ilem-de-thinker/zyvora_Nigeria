<?php
declare(strict_types=1);

/**
 * Purpose: Reusable platform footer with marketing, support, and legal policy links.
 * Inputs: $appName (string).
 * Outputs: Footer HTML element.
 * Security notes: Escapes app name with $this->esc().
 * Uses: public/assets/css/platform.css.
 */
?>
<footer class="mp-footer border-top py-5 mt-auto">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom">
            <div class="col-lg-4">
                <a class="mp-brand text-decoration-none d-inline-flex align-items-center mb-2" href="/">
                    <img
                        src="/assets/img/zyvora-nigeria-logo-light.png"
                        alt="<?= $this->esc($appFullName ?? ($appName ?? 'Zyvora Nigeria')) ?>"
                        class="mp-brand-logo mp-brand-logo-footer"
                        width="158"
                        height="42"
                        referrerpolicy="no-referrer"
                    >
                </a>
                <p class="small text-muted mb-0" style="max-width:34ch;">
                    Online storefronts and service pages built for Nigerian businesses—with direct WhatsApp chat, verified stores, and buyer protection.
                </p>
                <button type="button" class="btn mp-btn-outline btn-sm mt-3" data-pwa-install hidden>
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Install Zyvora app
                </button>
            </div>
            <div class="col-6 col-md-4 col-lg-2 offset-lg-2">
                <p class="small fw-semibold text-uppercase mp-meta mb-3">Product</p>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="mp-footer-link" href="/explore">Explore</a></li>
                    <li><a class="mp-footer-link" href="/features">Features</a></li>
                    <li><a class="mp-footer-link" href="/how-it-works">How it works</a></li>
                    <li><a class="mp-footer-link" href="/examples">Examples</a></li>
                    <li><a class="mp-footer-link" href="/pricing">Pricing</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <p class="small fw-semibold text-uppercase mp-meta mb-3">Support</p>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="mp-footer-link" href="/buyer-protection">Buyer protection</a></li>
                    <li><a class="mp-footer-link" href="/help">Help centre</a></li>
                    <li><a class="mp-footer-link" href="/faq">FAQ</a></li>
                    <li><a class="mp-footer-link" href="/contact">Contact</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <p class="small fw-semibold text-uppercase mp-meta mb-3">Legal</p>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="mp-footer-link" href="/terms">Terms of service</a></li>
                    <li><a class="mp-footer-link" href="/privacy">Privacy policy</a></li>
                    <li><a class="mp-footer-link" href="/refund-policy">Refund policy</a></li>
                    <li><a class="mp-footer-link" href="/kyc-privacy">KYC privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 pt-4 small text-muted">
            <span>&copy; <?= date('Y') ?> <?= $this->esc($appFullName ?? 'Zyvora Nigeria') ?>. Built for Nigerian businesses.</span>
            <span>Verified sellers &middot; Protected orders &middot; Direct WhatsApp.</span>
        </div>
    </div>
</footer>
