# Zyvora Nigeria — Brand & URL Audit

Date: 2026-12-24

## 1. Brand Grep Verification
Command:
```bash
grep -rnIiE 'mypage|my-page|my page' . \
  --exclude-dir=node_modules --exclude-dir=vendor --exclude-dir=.git \
  --exclude=database.sqlite --exclude=BRAND_AUDIT.md --exclude=mail.log
```
Result: **0 matches** (`ZERO_BRAND_MATCHES`).

Brand configuration source of truth:
- `src/config/brand.ts` (TypeScript/server layer)
- `app/config/brand.php` (PHP runtime, env-overridable via `.env`)

Brand values:
- Name (full): `Zyvora Nigeria`
- Short name: `Zyvora NG`
- Domain: `zyvora.com.ng`
- Editor area label: `Page editor`
- Session cookie: `zyvora_sid`
- Modal component: `ZyvoraModal`

Note: Database demo accounts (`demo@zyvora.com.ng`, `demo-services@zyvora.com.ng`) were updated cleanly in `storage/database.sqlite`, and legacy archive `mypage-release.zip` and unused redirect routes were removed.

## 2. Hardcoded URL / Host Audit
Command:
```bash
npm run check:urls
```
Result:
```
PASS: Zero hardcoded URL/host issues across 494 scanned file(s).
```
- All canonical URLs, sitemaps, share links, QR codes, OAuth redirect URIs, Paystack callbacks, CORS/CSP origins, cookie `Secure` flag, and email links derive from `APP_URL` and derived `base_domain`.
- Production startup fails loudly when `APP_URL` is missing or empty.
- All `'0.0.0.0'` `REMOTE_ADDR` fallbacks were replaced with `'unknown'`.

## 3. Automated Security & Lifecycle Verification
- `php scripts/test_zyvora_audit.php`: **SUMMARY: passed=17 failed=0**
- `tsc --noEmit` (`lint_applet`): **passed with zero errors**
- Live HTTP checks against `http://127.0.0.1:3000`:
  - `/` → `200`
  - `/help` → `200`
  - `/buyer-protection` → `200`
  - `/login` → `200`
  - `/register` → `200`
  - `/explore` → `200`
  - `/demo-store` → `200`
  - `/kyc-privacy` → `200`
  - `/support/case/00000000000000000000000000000000` → `404`
