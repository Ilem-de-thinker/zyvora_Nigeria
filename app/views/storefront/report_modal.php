<?php
declare(strict_types=1);

/**
 * Purpose: Shared "Report this store" modal partial for public merchant pages.
 * Inputs: $business (array), $csrfToken (optional string).
 * Outputs: Accessible modal dialog posting to POST /{slug}/report via storefront.js.
 * Security notes: CSRF token + honeypot field; escapes all merchant text via $this->esc().
 * Uses: public/assets/js/storefront.js, public/assets/css/storefront.css.
 */
$reportSlug = (string) ($business['slug'] ?? '');
$reportName = (string) ($business['name'] ?? 'this store');
$reportCsrf = (string) ($csrfToken ?? generate_csrf_token());
?>
<div id="sf-report-modal" class="sf-modal sf-hidden" aria-hidden="true" role="dialog" aria-labelledby="sf-report-title">
    <div class="sf-modal-card" style="max-width:460px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
            <h2 id="sf-report-title" style="font-family:var(--sf-font-display);font-size:1.3rem;margin:0;">Report <?= $this->esc($reportName) ?></h2>
            <button type="button" class="sf-btn sf-btn-sm js-sf-report-close" aria-label="Close">Close</button>
        </div>
        <p style="font-size:0.86rem;color:var(--sf-muted);margin:0 0 1rem;">If something looks misleading or unsafe, send a confidential report to the Zyvora NG team.</p>
        <div id="sf-report-error" class="sf-hidden" style="padding:0.65rem 0.85rem;border-radius:8px;border:1px solid #c94a4a;background:#fff4f4;color:#8a1f1f;font-size:0.86rem;margin-bottom:0.85rem;"></div>
        <div id="sf-report-success" class="sf-hidden" style="padding:0.85rem;border-radius:8px;border:1px solid #2c6e49;background:#f1f9f4;color:#1b4d32;font-size:0.9rem;">
            Thank you. Your report has been saved for admin review.
        </div>
        <form id="sf-report-form" method="post" action="/<?= $this->esc($reportSlug) ?>/report" style="display:grid;gap:0.75rem;">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($reportCsrf) ?>">
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
            <div>
                <label for="sf-report-reason" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.25rem;">Reason</label>
                <select id="sf-report-reason" name="reason" required style="width:100%;padding:0.55rem 0.7rem;border:1px solid var(--sf-border);border-radius:8px;font:inherit;background:#fff;">
                    <option value="scam">Suspected scam or fraud</option>
                    <option value="fake_products">Counterfeit or misleading items</option>
                    <option value="harassment">Abusive or unsafe conduct</option>
                    <option value="spam">Spam or impersonation</option>
                    <option value="other">Other concern</option>
                </select>
            </div>
            <div>
                <label for="sf-report-name" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.25rem;">Your name</label>
                <input id="sf-report-name" name="reporter_name" type="text" required maxlength="100" style="width:100%;padding:0.55rem 0.7rem;border:1px solid var(--sf-border);border-radius:8px;font:inherit;">
            </div>
            <div>
                <label for="sf-report-email" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.25rem;">Your email (optional)</label>
                <input id="sf-report-email" name="reporter_email" type="email" maxlength="160" style="width:100%;padding:0.55rem 0.7rem;border:1px solid var(--sf-border);border-radius:8px;font:inherit;">
            </div>
            <div>
                <label for="sf-report-details" style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.25rem;">Details</label>
                <textarea id="sf-report-details" name="details" rows="3" required minlength="10" maxlength="1000" style="width:100%;padding:0.55rem 0.7rem;border:1px solid var(--sf-border);border-radius:8px;font:inherit;"></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;margin-top:0.25rem;">
                <button type="button" class="sf-btn sf-btn-sm js-sf-report-close">Cancel</button>
                <button type="submit" id="sf-report-submit" class="sf-btn sf-btn-brand sf-btn-sm">Submit report</button>
            </div>
        </form>
    </div>
</div>
