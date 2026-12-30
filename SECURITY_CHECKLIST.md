# Zyvora Security Checklist

Last audited: December 2026 against every rule in `BUILD_RULES.md`.

## Summary of Audit Fixes
- **Fixed**: `public/assets/js/storefront.js` — replaced `innerHTML` string interpolation in the basket drawer with safe DOM node creation (`document.createElement`, `textContent`) and URL scheme checks (`/` or `http(s)://`) to prevent tampered `localStorage` attribute breakout XSS.
- **Removed unused file**: `app/actions/onboarding/show_dashboard.php` (replaced by `app/actions/dashboard/show_overview.php`).
- **Verified**: All 254 PHP files pass `php -l`, contain `declare(strict_types=1);`, start with a docblock, and contain zero hardcoded API keys or raw SQL interpolation.

## Rule-by-Rule Enforcement

| Security Rule (`BUILD_RULES.md`) | Enforcing Files | Verified Result |
|---|---|---|
| Only `public/` web-reachable; block `app/`, `storage/`, `vendor/`, dotfiles | `.htaccess`, `app/.htaccess`, `storage/.htaccess`, `vendor/.htaccess`, `public/.htaccess`, `README.md` (Nginx snippet) | Pass — direct requests to `/storage/database.sqlite`, `/app/config/app_settings.php`, `/vendor/autoload.php`, and `/.env` return non-200 |
| PDO prepared statements everywhere; no concatenated SQL | All `app/actions/*`, `app/lib/database/*` (`check_plan_limit.php` strictly allowlists `$table` via ternary) | Pass — SQLi payloads on `/explore?q=`, `/demo-store/products?q=`, and `/onboarding/check-slug?slug=` handled safely with zero errors |
| `password_hash(PASSWORD_DEFAULT)` & `password_verify` only | `app/actions/auth/register_user.php`, `login_user.php`, `reset_password.php`, `app/actions/dashboard/save_settings_password.php`, `app/lib/database/ensure_first_admin.php` | Pass — no weak hashes (`md5`/`sha1`) found |
| Escape all output with `escape_html` / `$this->esc()` | `app/lib/security/escape_html.php`, `app/lib/http/render_view.php`, all `app/views/*` | Pass — XSS payloads in product names and enquiry messages escaped; basket drawer DOM construction hardened |
| CSRF token on every form & POST; state changes POST only | `app/lib/security/generate_csrf_token.php`, `verify_csrf_token.php`, `verify_post_csrf.php`, all POST actions | Pass — POST without CSRF token returns `403` |
| Hardened sessions (`HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, regenerate on login/logout) | `app/lib/security/start_secure_session.php`, `app/actions/auth/login_user.php`, `logout_user.php` | Pass |
| Rate limit login, register, reset, contact, enquiry, AI explore search | `app/lib/security/check_rate_limit.php`, auth actions, `submit_contact.php`, `submit_business_enquiry.php`, `search_explore_ai.php` | Pass — brute-force login attempts trigger rate-limit block |
| Uploads: `finfo` MIME check, size limit, random filename, deny PHP execution | `app/lib/files/resize_image.php`, `public/uploads/.htaccess`, `app/actions/dashboard/submit_kyc.php`, `app/actions/admin/serve_kyc_document.php` | Pass — PHP script renamed to `.jpg` rejected by `finfo` MIME verification |
| Multi-tenancy: scope queries by `business_id`, return `404` on foreign records | `app/lib/database/require_merchant.php`, all `app/actions/dashboard/*`, all `app/actions/ai/*` | Pass — cross-merchant product and AI draft requests return `404` |
| Money stored as integer kobo (never floats) | `app/config/plans.php`, `app/lib/text/format_naira.php`, `parse_naira_to_kobo.php`, `app/actions/billing/*`, `app/actions/admin/save_plan.php` | Pass |
| Secrets only in `.env`, never hardcoded or logged | `app/config/app_settings.php`, `app/lib/security/load_env.php`, `write_audit_log.php`, `call_api.php`, `call_gemini_json.php` | Pass — zero secrets in codebase; `store: false` sent to Gemini; PII stripped before AI calls |
| Security headers on every response | `app/lib/security/send_security_headers.php` (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`) | Pass |
| Friendly error pages; write details to `storage/logs/`; hide traces in prod | `app/lib/security/handle_error.php`, `app/views/error_404.php`, `app/views/error_500.php` | Pass |
| Paystack webhook HMAC SHA512 + idempotency | `app/actions/billing/handle_paystack_webhook.php`, `app/lib/database/activate_subscription.php`, `paystack_events` table | Pass — missing/invalid signature `401`, valid `200`, replay ignored |
| Private KYC file serving confined to `storage/kyc/` | `app/actions/dashboard/submit_kyc.php`, `app/actions/admin/serve_kyc_document.php` | Pass — `200` admin, `403` merchant, `realpath` prefix confinement |
