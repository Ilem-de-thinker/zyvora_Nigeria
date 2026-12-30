<?php
declare(strict_types=1);

/**
 * Purpose: Merchant Settings view covering business details, WhatsApp, socials, password, KYC upload, and account deletion.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $kyc, $csrfToken, $flashes.
 * Outputs: Spacious settings sections + stacked delete account confirmation modal.
 * Security notes: CSRF on every POST form; never shows password hashes or private KYC file paths.
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Account</p>
    <h1 class="mp-heading h2 mb-1">Settings</h1>
    <p class="text-muted small mb-0">Update business details, WhatsApp contact, security, and verification.</p>
</div>

<div class="d-grid gap-4">
    <!-- Business details & socials -->
    <form method="post" action="/dashboard/settings/profile" class="card mp-card p-4">
        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
        <h2 class="h5 fw-semibold mb-3">Business details &amp; social links</h2>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label" for="set-name">Business name</label>
                <input id="set-name" name="name" type="text" class="form-control" required value="<?= $this->esc((string) $business['name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="set-cat">Category</label>
                <input id="set-cat" name="category" type="text" class="form-control" value="<?= $this->esc((string) ($business['category'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="set-wa">WhatsApp number (optional)</label>
                <input id="set-wa" name="whatsapp_number" type="tel" class="form-control" value="<?= $this->esc((string) ($business['whatsapp_number'] ?? '')) ?>">
                <div class="form-text">Leave blank to hide WhatsApp buttons on your public page.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="set-email">Public contact email</label>
                <input id="set-email" name="contact_email" type="email" class="form-control" value="<?= $this->esc((string) ($business['contact_email'] ?? '')) ?>">
            </div>
            <?php
            $initialLocations = function_exists('get_business_locations') ? get_business_locations($business) : [];
            $isOnlineOnly = function_exists('is_business_online_only') ? is_business_online_only($business) : ((int) ($business['is_online_only'] ?? 0) === 1);
            ?>
            <div class="col-12">
                <div class="border rounded p-3 bg-body-tertiary">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="is_online_only" value="0">
                        <input id="set-online-only" name="is_online_only" type="checkbox" value="1" class="form-check-input" <?= $isOnlineOnly ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="set-online-only">Online only</label>
                    </div>
                    <p class="small text-muted mb-0">When enabled, physical addresses, branch locations, service areas, and map links are hidden everywhere on your live site.</p>

                    <div id="mp-locations-wrap" class="mt-3 <?= $isOnlineOnly ? 'd-none' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small">Locations &amp; branches</span>
                            <button type="button" id="mp-add-location" class="btn mp-btn-outline btn-sm">+ Add location</button>
                        </div>
                        <input type="hidden" id="mp-locations-json" name="locations_json" value="<?= $this->esc((string) json_encode($initialLocations, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
                        <div id="mp-locations-list" class="d-grid gap-2"></div>
                        <div class="mt-3">
                            <label class="form-label small fw-semibold" for="set-service-areas">Service areas (optional, comma-separated)</label>
                            <input id="set-service-areas" name="service_areas_text" type="text" class="form-control form-control-sm" value="<?= $this->esc((string) ($business['service_areas_text'] ?? '')) ?>" placeholder="Add towns, districts, or cities you serve">
                            <div class="form-text">Only areas you enter here will appear on your live site.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="set-ig">Instagram URL</label>
                <input id="set-ig" name="instagram_url" type="url" class="form-control" value="<?= $this->esc((string) ($business['instagram_url'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="set-tt">TikTok URL</label>
                <input id="set-tt" name="tiktok_url" type="url" class="form-control" value="<?= $this->esc((string) ($business['tiktok_url'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="set-fb">Facebook URL</label>
                <input id="set-fb" name="facebook_url" type="url" class="form-control" value="<?= $this->esc((string) ($business['facebook_url'] ?? '')) ?>">
            </div>
        </div>
        <div><button type="submit" class="btn mp-btn-primary btn-sm">Save details</button></div>
    </form>
    <script>
    (function () {
        var onlineBox = document.getElementById('set-online-only');
        var wrap = document.getElementById('mp-locations-wrap');
        var listEl = document.getElementById('mp-locations-list');
        var hiddenEl = document.getElementById('mp-locations-json');
        var addBtn = document.getElementById('mp-add-location');
        if (!onlineBox || !wrap || !listEl || !hiddenEl || !addBtn) return;

        var items = [];
        try {
            var parsed = JSON.parse(hiddenEl.value || '[]');
            if (Array.isArray(parsed)) items = parsed;
        } catch (e) { items = []; }

        function sync() {
            hiddenEl.value = JSON.stringify(items);
        }

        function makeInput(labelText, key, value, placeholder, idx, type) {
            var col = document.createElement('div');
            col.className = key === 'address' ? 'col-12' : 'col-md-6';
            var lbl = document.createElement('label');
            lbl.className = 'form-label small mb-1';
            lbl.textContent = labelText;
            var inp = document.createElement('input');
            inp.type = type || 'text';
            inp.className = 'form-control form-control-sm';
            inp.value = value || '';
            inp.placeholder = placeholder || '';
            inp.addEventListener('input', function () {
                items[idx][key] = inp.value;
                sync();
            });
            col.appendChild(lbl);
            col.appendChild(inp);
            return col;
        }

        function render() {
            listEl.innerHTML = '';
            if (items.length === 0) {
                var empty = document.createElement('div');
                empty.className = 'small text-muted py-1';
                empty.textContent = 'No physical locations added. Leave empty to hide location sections on your live site.';
                listEl.appendChild(empty);
                sync();
                return;
            }
            items.forEach(function (loc, idx) {
                var card = document.createElement('div');
                card.className = 'border rounded p-2 bg-body';
                var head = document.createElement('div');
                head.className = 'd-flex justify-content-between align-items-center mb-2';
                var title = document.createElement('span');
                title.className = 'small fw-semibold';
                title.textContent = 'Location ' + (idx + 1) + (loc.label ? ': ' + loc.label : '');
                var actions = document.createElement('div');
                actions.className = 'd-flex gap-1';

                var upBtn = document.createElement('button');
                upBtn.type = 'button';
                upBtn.className = 'btn btn-outline-secondary btn-sm py-0 px-2';
                upBtn.textContent = '↑';
                upBtn.disabled = idx === 0;
                upBtn.addEventListener('click', function () {
                    var tmp = items[idx - 1]; items[idx - 1] = items[idx]; items[idx] = tmp; render();
                });

                var dnBtn = document.createElement('button');
                dnBtn.type = 'button';
                dnBtn.className = 'btn btn-outline-secondary btn-sm py-0 px-2';
                dnBtn.textContent = '↓';
                dnBtn.disabled = idx === items.length - 1;
                dnBtn.addEventListener('click', function () {
                    var tmp = items[idx + 1]; items[idx + 1] = items[idx]; items[idx] = tmp; render();
                });

                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-outline-danger btn-sm py-0 px-2';
                delBtn.textContent = 'Remove';
                delBtn.addEventListener('click', function () {
                    items.splice(idx, 1); render();
                });

                actions.appendChild(upBtn);
                actions.appendChild(dnBtn);
                actions.appendChild(delBtn);
                head.appendChild(title);
                head.appendChild(actions);

                var row = document.createElement('div');
                row.className = 'row g-2';
                row.appendChild(makeInput('Branch / label (optional)', 'label', loc.label, 'e.g. Main branch', idx));
                row.appendChild(makeInput('Phone (optional)', 'phone', loc.phone, '', idx, 'tel'));
                row.appendChild(makeInput('Street address', 'address', loc.address, 'Full address', idx));
                row.appendChild(makeInput('Opening hours (optional)', 'hours', loc.hours, '', idx));
                row.appendChild(makeInput('Map URL (optional, https://)', 'map_url', loc.map_url, 'https://maps.google.com/...', idx, 'url'));

                card.appendChild(head);
                card.appendChild(row);
                listEl.appendChild(card);
            });
            sync();
        }

        addBtn.addEventListener('click', function () {
            if (items.length >= 20) return;
            items.push({ label: '', address: '', hours: '', phone: '', map_url: '' });
            render();
        });

        onlineBox.addEventListener('change', function () {
            wrap.classList.toggle('d-none', onlineBox.checked);
        });

        render();
    })();
    </script>

    <!-- Connected Google account -->
    <div class="card mp-card p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <h2 class="h5 fw-semibold mb-1"><i class="bi bi-google me-2" aria-hidden="true"></i>Google sign-in</h2>
                <?php if (!empty($googleIdentity)): ?>
                    <p class="small text-muted mb-0">Linked to <strong><?= $this->esc((string) $googleIdentity['email']) ?></strong>.</p>
                <?php else: ?>
                    <p class="small text-muted mb-0">Sign in faster with your verified Google account.</p>
                <?php endif; ?>
            </div>
            <?php if (!empty($googleIdentity)): ?>
                <?php if (!empty($hasPassword)): ?>
                    <form method="post" action="/dashboard/settings/google/unlink">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                        <button type="submit" class="btn mp-btn-outline btn-sm">Unlink Google</button>
                    </form>
                <?php else: ?>
                    <span class="small text-muted">Set a password below before unlinking.</span>
                <?php endif; ?>
            <?php elseif (!empty($googleEnabled)): ?>
                <a href="/auth/google" class="btn mp-btn-outline btn-sm flex-shrink-0"><i class="bi bi-google me-1" aria-hidden="true"></i>Connect Google</a>
            <?php else: ?>
                <span class="small text-muted">Not configured</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Change or add password -->
    <form method="post" action="/dashboard/settings/password" class="card mp-card p-4">
        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
        <h2 class="h5 fw-semibold mb-3"><?= !empty($hasPassword ?? true) ? 'Change password' : 'Add a password' ?></h2>
        <?php if (empty($hasPassword ?? true)): ?>
            <p class="small text-muted mb-3">You currently sign in with Google. Add a password so you can also sign in with email and unlink Google anytime.</p>
        <?php endif; ?>
        <div class="row g-3 mb-3">
            <?php if (!empty($hasPassword ?? true)): ?>
                <div class="col-md-4">
                    <label class="form-label" for="pw-cur">Current password</label>
                    <input id="pw-cur" name="current_password" type="password" class="form-control" required>
                </div>
            <?php endif; ?>
            <div class="col-md-4">
                <label class="form-label" for="pw-new">New password</label>
                <input id="pw-new" name="new_password" type="password" class="form-control" minlength="8" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pw-conf">Confirm new password</label>
                <input id="pw-conf" name="confirm_password" type="password" class="form-control" minlength="8" required>
            </div>
        </div>
        <div><button type="submit" class="btn mp-btn-primary btn-sm"><?= !empty($hasPassword ?? true) ? 'Update password' : 'Save password' ?></button></div>
    </form>

    <!-- KYC Verification -->
    <form method="post" action="/dashboard/settings/kyc" enctype="multipart/form-data" class="card mp-card p-4">
        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-semibold mb-0">Business verification (KYC)</h2>
            <?php if ($kyc !== null): ?>
                <span class="mp-badge"><?= $this->esc(ucfirst((string) $kyc['status'])) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($kyc !== null): ?>
            <p class="small text-muted mb-3">Latest submission: <?= $this->esc(strtoupper((string) $kyc['document_type'])) ?> (<?= $this->esc(substr((string) $kyc['created_at'], 0, 10)) ?>).</p>
        <?php endif; ?>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label" for="kyc-type">ID type</label>
                <select id="kyc-type" name="document_type" class="form-select" required>
                    <option value="nin">NIN Slip / Card</option>
                    <option value="drivers_licence">Driver&apos;s licence</option>
                    <option value="voters_card">Voter&apos;s card</option>
                    <option value="passport">International passport</option>
                    <option value="cac">CAC Certificate</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kyc-num">ID number</label>
                <input id="kyc-num" name="id_number" type="text" class="form-control" required maxlength="60">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kyc-photo">ID photo (stored privately)</label>
                <input id="kyc-photo" name="document_photo" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" required data-mp-resize>
            </div>
        </div>
        <div><button type="submit" class="btn mp-btn-primary btn-sm">Submit verification</button></div>
    </form>

    <?php if ((string) ($business['type'] ?? 'store') === 'store'): ?>
        <div class="card mp-card p-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">Payments &amp; payouts</h2>
                <p class="small text-muted mb-0">Connect your Nigerian bank account via Paystack and switch online checkout on or off once KYC is approved.</p>
            </div>
            <a href="/dashboard/payouts" class="btn mp-btn-outline btn-sm flex-shrink-0">Manage payouts</a>
        </div>
    <?php endif; ?>

    <!-- Data export -->
    <div class="card mp-card p-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
        <div>
            <h2 class="h5 fw-semibold mb-1">Download my data</h2>
            <p class="small text-muted mb-0">Download a portable JSON copy of your business profile, catalogue, enquiries, orders, and daily analytics.</p>
        </div>
        <a href="/dashboard/settings/download-data" class="btn mp-btn-outline btn-sm flex-shrink-0"><i class="bi bi-download me-1" aria-hidden="true"></i>Download JSON</a>
    </div>

    <!-- Delete account -->
    <div class="card mp-card p-4 border-danger-subtle">
        <h2 class="h5 fw-semibold text-danger mb-2">Delete account</h2>
        <?php if (!empty($deletionScheduledAt)): ?>
            <div class="alert alert-warning small mb-3">
                <strong>Deletion scheduled for <?= $this->esc(substr((string) $deletionScheduledAt, 0, 10)) ?>.</strong>
                You are in a 7-day cooldown period. Cancel below if you changed your mind.
            </div>
            <form method="post" action="/dashboard/settings/cancel-deletion">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                <button type="submit" class="btn mp-btn-primary btn-sm">Cancel scheduled deletion</button>
            </form>
        <?php else: ?>
            <p class="small text-muted mb-3">Request deletion of your account, business page, products, services, and enquiries. A <strong>7-day cooldown</strong> applies so you can cancel before permanent removal.</p>
            <div>
                <button type="button" class="btn btn-outline-danger btn-sm" data-mp-modal-open="mp-modal-delete-account">Delete my account</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php ob_start(); ?>
<form method="post" action="/dashboard/settings/delete-account">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <p class="small text-muted mb-3">To start the 7-day deletion cooldown, enter your current password and type <strong>DELETE</strong> below.</p>
    <div class="mb-3">
        <label class="form-label" for="del-pw">Password</label>
        <input id="del-pw" name="confirm_password" type="password" class="form-control" required data-mp-autofocus>
    </div>
    <div class="mb-4">
        <label class="form-label" for="del-phrase">Type DELETE to confirm</label>
        <input id="del-phrase" name="confirm_phrase" type="text" class="form-control" required pattern="DELETE" placeholder="DELETE" autocomplete="off">
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn btn-danger btn-sm">Schedule deletion (7 days)</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-delete-account',
    'title' => 'Delete account',
    'size' => 'sm',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
