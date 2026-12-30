<?php
declare(strict_types=1);

/**
 * Purpose: Settings tab panel for the Page editor (SEO, share image, favicon, social links, announcement, WhatsApp template, footer note).
 * Inputs: $draft (array), $versions (array), $publicUrl (string).
 * Outputs: Clean form controls bound via js-pe-setting-input attributes.
 * Security notes: Escapes all current values via $this->esc(); server re-validates URLs and paths on save.
 * Uses: page_editor_autosave.js, page_editor_crop.js.
 */

$ps = is_array($draft['settings'] ?? null) ? $draft['settings'] : [];
?>
<div class="d-grid gap-3">
    <div>
        <label for="pe-set-seo-title" class="form-label small fw-semibold">SEO title</label>
        <input type="text" id="pe-set-seo-title" class="form-control form-control-sm js-pe-setting-input" data-setting-key="seo_title" maxlength="80" value="<?= $this->esc((string) ($ps['seo_title'] ?? '')) ?>">
    </div>
    <div>
        <label for="pe-set-seo-desc" class="form-label small fw-semibold">SEO description</label>
        <textarea id="pe-set-seo-desc" class="form-control form-control-sm js-pe-setting-input" data-setting-key="seo_description" rows="2" maxlength="170"><?= $this->esc((string) ($ps['seo_description'] ?? '')) ?></textarea>
    </div>
    <div>
        <label for="pe-set-announcement" class="form-label small fw-semibold">Announcement bar text</label>
        <input type="text" id="pe-set-announcement" class="form-control form-control-sm js-pe-setting-input" data-setting-key="announcement_text" maxlength="180" value="<?= $this->esc((string) ($ps['announcement_text'] ?? '')) ?>">
    </div>
    <div>
        <label for="pe-set-wa-tpl" class="form-label small fw-semibold">Default WhatsApp message</label>
        <textarea id="pe-set-wa-tpl" class="form-control form-control-sm js-pe-setting-input" data-setting-key="whatsapp_template" rows="2" maxlength="300"><?= $this->esc((string) ($ps['whatsapp_template'] ?? '')) ?></textarea>
    </div>
    <div>
        <label for="pe-set-footer" class="form-label small fw-semibold">Footer note</label>
        <input type="text" id="pe-set-footer" class="form-control form-control-sm js-pe-setting-input" data-setting-key="footer_note" maxlength="220" value="<?= $this->esc((string) ($ps['footer_note'] ?? '')) ?>">
    </div>
    <hr class="my-1">
    <div>
        <label class="form-label small fw-semibold">Share image (Open Graph)</label>
        <div class="d-flex gap-2 align-items-center">
            <input type="text" id="pe-set-share-image" class="form-control form-control-sm js-pe-setting-input" data-setting-key="share_image" value="<?= $this->esc((string) ($ps['share_image'] ?? '')) ?>" readonly placeholder="/uploads/page/...">
            <button type="button" class="btn mp-btn-outline btn-sm flex-shrink-0 js-pe-upload-trigger" data-target-type="setting" data-target-key="share_image">Upload</button>
        </div>
    </div>
    <div>
        <label class="form-label small fw-semibold">Favicon</label>
        <div class="d-flex gap-2 align-items-center">
            <input type="text" id="pe-set-favicon" class="form-control form-control-sm js-pe-setting-input" data-setting-key="favicon" value="<?= $this->esc((string) ($ps['favicon'] ?? '')) ?>" readonly placeholder="/uploads/page/...">
            <button type="button" class="btn mp-btn-outline btn-sm flex-shrink-0 js-pe-upload-trigger" data-target-type="setting" data-target-key="favicon">Upload</button>
        </div>
    </div>
    <hr class="my-1">
    <div>
        <label for="pe-set-ig" class="form-label small fw-semibold">Instagram link</label>
        <input type="url" id="pe-set-ig" class="form-control form-control-sm js-pe-setting-input" data-setting-key="instagram_url" placeholder="https://instagram.com/..." value="<?= $this->esc((string) ($ps['instagram_url'] ?? '')) ?>">
    </div>
    <div>
        <label for="pe-set-tt" class="form-label small fw-semibold">TikTok link</label>
        <input type="url" id="pe-set-tt" class="form-control form-control-sm js-pe-setting-input" data-setting-key="tiktok_url" placeholder="https://tiktok.com/@..." value="<?= $this->esc((string) ($ps['tiktok_url'] ?? '')) ?>">
    </div>
    <div>
        <label for="pe-set-fb" class="form-label small fw-semibold">Facebook link</label>
        <input type="url" id="pe-set-fb" class="form-control form-control-sm js-pe-setting-input" data-setting-key="facebook_url" placeholder="https://facebook.com/..." value="<?= $this->esc((string) ($ps['facebook_url'] ?? '')) ?>">
    </div>
    <hr class="my-1">
    <div class="d-grid gap-2">
        <div class="form-check form-switch">
            <?php $helpOn = !array_key_exists('show_help_me_buy', $ps) || !empty($ps['show_help_me_buy']); ?>
            <input class="form-check-input js-pe-setting-input" type="checkbox" id="pe-set-help-buy" data-setting-key="show_help_me_buy"<?= $helpOn ? ' checked' : '' ?>>
            <label class="form-check-label small fw-semibold" for="pe-set-help-buy">Show &ldquo;Help me buy&rdquo; assistant</label>
        </div>
        <div>
            <label for="pe-set-hmb-tone" class="form-label small fw-semibold">Assistant tone</label>
            <?php $hmbTone = (string) ($ps['help_me_buy_tone'] ?? 'warm'); ?>
            <select id="pe-set-hmb-tone" class="form-select form-select-sm js-pe-setting-input" data-setting-key="help_me_buy_tone">
                <option value="warm"<?= $hmbTone === 'warm' ? ' selected' : '' ?>>Warm &amp; helpful</option>
                <option value="concise"<?= $hmbTone === 'concise' ? ' selected' : '' ?>>Direct &amp; concise</option>
                <option value="luxury"<?= $hmbTone === 'luxury' ? ' selected' : '' ?>>Calm &amp; refined</option>
                <option value="friendly"<?= $hmbTone === 'friendly' ? ' selected' : '' ?>>Friendly &amp; playful</option>
            </select>
        </div>
        <div>
            <label for="pe-set-hmb-greeting" class="form-label small fw-semibold">Assistant greeting</label>
            <input type="text" id="pe-set-hmb-greeting" class="form-control form-control-sm js-pe-setting-input" data-setting-key="help_me_buy_greeting" maxlength="220" placeholder="Tell me what you are shopping for or your budget." value="<?= $this->esc((string) ($ps['help_me_buy_greeting'] ?? '')) ?>">
        </div>
        <?php if (($draft['type'] ?? 'store') === 'store'): ?>
            <?php $searchOn = !array_key_exists('show_header_search', $ps) || !empty($ps['show_header_search']); ?>
            <div class="form-check form-switch">
                <input class="form-check-input js-pe-setting-input" type="checkbox" id="pe-set-header-search" data-setting-key="show_header_search"<?= $searchOn ? ' checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="pe-set-header-search">Show catalog search in header</label>
            </div>
        <?php endif; ?>
    </div>
    <hr class="my-1">
    <div class="d-flex gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm flex-grow-1 js-pe-open-versions">Version history (<?= count($versions ?? []) ?>)</button>
        <a href="<?= $this->esc((string) $publicUrl) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm">Open live page</a>
    </div>
</div>
