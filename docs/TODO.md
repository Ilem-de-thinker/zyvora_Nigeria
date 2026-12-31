# Zyvora Nigeria Upgrade — Task Checklist

## PART 1 — Rebrand to Zyvora Nigeria
- [x] 1.1 Create single brand config (`src/config/brand.ts` + synced `app/config/brand.php` reading `.env`) with name, shortName, domain, tagline, supportEmail, supportWhatsApp, legalName, socialLinks, themeColor
- [x] 1.2 Remove legacy release zip archive and update `metadata.json`, `index.html`, `composer.json`, `server.ts`, `.env.example`
- [x] 1.3 Replace EVERY case-insensitive occurrence of the old brand name across `app/`, `public/`, `src/`, `scripts/`, docs, and `storage/database.sqlite`
- [x] 1.4 Rename editor area label to `Page editor`, rename modal helper to `ZyvoraModal`, session cookie to `zyvora_sid`, and remove duplicate legacy routes
- [x] 1.5 Update marketing voice (Nigerian, warm, confident), wordmark, favicon, OG meta, 404/500 pages, email footers, legal pages, lawyer-review note in `README.md`
- [x] 1.6 Verify zero case-insensitive matches for the old brand outside `BRAND_AUDIT.md` and write audit to `BRAND_AUDIT.md`

## PART 2 — No Hardcoded URLs
- [x] 2.1 Derive `base_domain`, cookie `Secure` flag, CSP/CORS, canonical URLs, sitemaps, share links, QR codes, Paystack callbacks, Google OAuth redirect, and email links from `APP_URL`
- [x] 2.2 Fail startup clearly when `APP_URL` is missing in production (`app/config/app_settings.php` + `public/index.php`)
- [x] 2.3 Update `.env.example` with dev default (`APP_URL`), commented production example (`https://zyvora.com.ng`), Google OAuth vars, and Support vars
- [x] 2.4 Create `scripts/check_hardcoded_urls.ts`, add `"check:urls"` npm script, run it, fix all findings, record clean result in `BRAND_AUDIT.md`

## PART 3 — Google Sign-In
- [x] 3.1 Migration `031_add_user_identities_and_google_auth.php` creating `user_identities` table (`user_id`, `provider`, `provider_sub`, `email`, `created_at` with unique `(provider, provider_sub)`)
- [x] 3.2 Create `app/lib/security/google_oauth.php` with state cookie, PKCE S256, nonce, JWKS fetch + `Cache-Control`-aware cache, pure-PHP JWK-to-PEM + RS256 `openssl_verify`, `iss`/`aud`/`exp`/`nonce`/`email_verified` checks
- [x] 3.3 Create actions: `start_google_login.php` (`GET /auth/google`), `handle_google_callback.php` (`GET /auth/google/callback`), `unlink_google.php` (`POST /dashboard/settings/google/unlink`), and allow Google-only users to set a password in Settings
- [x] 3.4 Add **Continue with Google** button to login, register, and onboarding screens; enforce rate limits, admin existing-account-only + 2FA rules, and document Google Cloud OAuth setup in `README.md`

## PART 4 — Support System (3 Channels, One Shared Engine)
- [x] 4.1 Migration `032_create_support_system.php`: `support_threads`, `support_messages`, `support_attachments`, `support_events`, `help_articles`, `help_article_votes`, `canned_replies`, `dispute_cases`, `merchant_strikes`, seed 15 help articles, default canned replies, and support settings in `platform_settings`
- [x] 4.2 Create shared helpers: `app/lib/files/support_store_attachment.php` (magic bytes JPG/PNG/PDF, max 5 MB, random filename in `data/support/` outside `public/`) and `app/lib/database/support_engine.php` (threads, messages, status transitions, unread counters, response-time score, retaliation guard, audit log, email alerts)
- [x] 4.3 Channel A (Merchant to Zyvora): `/dashboard/support` (new ticket, categories, priority, attachments, filters, thread view, prefilled WhatsApp button), searchable Help Centre with live subject suggestions & helpful votes
- [x] 4.4 Channel B (Customer to Merchant): Storefront Contact store, order status `Need help with this order?`, product `Ask the seller`, service enquiry thread, random-token buyer thread page (reply + photo upload, no account), prefilled WhatsApp buttons, `/dashboard/customer-support` inbox (unread counts, order/booking sidebar, quick actions, canned replies), `Usually replies within X` badge, `scripts/remind_unanswered_support.php`
- [x] 4.5 Channel C (Customer to Zyvora Against Merchant): `Report this store` with evidence uploads, `Escalate to Zyvora` from order status (configurable 72h or anytime for non-delivery/wrong item/scam), merchant 72h response window, dispute outcomes, Paystack `/refund` via `call_api()` with reference check + confirmation modal + manual fallback, merchant strikes/reversible actions/repeated-dispute alert/admin-only Trust score, retaliation block, private-thread access guard + audit log, random-token buyer dispute timeline page, public `/buyer-protection` page linked in footer, checkout, and order status
- [x] 4.6 Unified Admin Support Area `/admin/support` with tabs (`Merchant tickets`, `Disputes`, `Reports`, `Help centre`, `Canned replies`, `Settings` incl. working hours, SLA targets, dispute windows) and metrics, internal notes, merge duplicates, SLA overdue badges, and working hours displayed across support screens

## PART 5 — Final Audit & Verification
- [x] 5.1 Create and run `scripts/test_zyvora_audit.php` verifying brand config, 15 seeded help articles, Google OAuth RS256/claim rejection cases, PHP-as-`.jpg` rejected, `<script>` escaped, Channel A/B lifecycle, cross-merchant 404, private-thread admin block & audit log, retaliation block, and escalated thread view (17/17 passed)
- [x] 5.2 Re-run `npm run check:urls` (0 issues across 494 files), PHP lint on modified files, `tsc --noEmit` (`lint_applet`), live HTTP checks on 9 routes, and zero-match brand grep
- [x] 5.3 Update `FILES.md`, `BRAND_AUDIT.md`, `PROGRESS.md`, `DECISIONS.md`, and send concise 15-line final report
