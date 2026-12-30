You are building Zyvora, a platform where Nigerian businesses get a simple, premium-looking online presence. There are two business types. STORE: product-based, with a storefront, WhatsApp ordering, and (for KYC-approved stores with a Paystack subaccount) online checkout with platform fee splits. BUSINESS: service-based, with services, portfolio and enquiries. A merchant gets a public page at /{slug}. The main platform also has marketing pages, a public directory, a merchant dashboard and an admin panel. Platform income comes from merchant subscriptions and configured platform fees on verified-store Paystack orders. Customers can order via Paystack (when enabled) or WhatsApp deep links.

FIRST ACTION: save this entire message into the project as BUILD_RULES.md. Re-read it at the start of every later prompt. Also create PROGRESS.md and FILES.md.

STACK (fixed, do not change it):
- PHP 8.3 with modern syntax: declare(strict_types=1) in every file, typed parameters and return types, enums, match, named arguments. No full-stack framework (no Laravel, no Symfony full-stack). No npm, no build step. Composer is allowed with ONLY the approved packages below.
- SQLite through PDO, database file in storage/, outside public/. APPROVED COMPOSER PACKAGES (nothing else without asking me): nikic/fast-route (routing), vlucas/phpdotenv (.env), league/plates (templates), respect/validation (validation), phpmailer/phpmailer (email), guzzlehttp/guzzle (HTTP calls to Paystack and Gemini), intervention/image (image resizing with GD). Run composer install once and keep the vendor/ folder INSIDE the project and the final zip, so the app runs after upload with no extra commands.
- Bootstrap 5.3.9 (css and js bundle) saved locally in public/assets/vendor/. If you cannot download it, leave a clear TODO in README.md and use the files I supply. Never use a CDN in production code.
- Custom CSS and vanilla JavaScript only. No Tailwind. No React. No Alpine.
- The finished app must work immediately after the project is exported as a zip and uploaded: it creates its own database and tables on first run, with no installer wizard and no terminal commands.

CODE RULES (strict):
1. ONE FILE = ONE ACTION. Each file does exactly one job and is named by that job (verb_noun.php). If a file does two things, split it.
2. NO DDD. No classes for repositories, services, DTOs, entities or controllers. Use plain functions and plain files. No interfaces, no abstract classes, no dependency injection containers.
3. EVERY file begins with a docblock stating: purpose, inputs, outputs, security notes, and which other files it uses. EVERY function has a docblock with @param and @return. EVERY block of logic has a short comment explaining why, not only what.
4. Keep every file under about 150 lines. Small, readable, boring code is the goal. Use simple names and simple language. I must be able to read all of it.
5. No clever tricks, no magic, no hidden globals. Pass values in, return values out.
6. Never invent extra APIs or features I did not ask for. Do not add files that no route or page uses.
7. All URLs go through ONE route table: app/config/routes.php, which maps a method and path to exactly one action file.

FOLDER LAYOUT:
- public/ : index.php (front controller), .htaccess, assets/ (css, js, img, vendor), uploads/
- app/config/ : routes.php, app_settings.php, plans.php
- app/actions/ : one folder per area (auth, onboarding, products, services, portfolio, enquiries, billing, admin, ai), one file per action
- app/views/ : page templates, layouts, partials, modals
- app/lib/ : database/, security/, http/, files/, text/, mail/, ai/ , one job per file
- storage/ : database.sqlite, logs/, cache/, rate_limits/ (never web accessible)
- composer.json, composer.lock, vendor/ (shipped in the zip), .env.example and README.md at the root

SECURITY RULES (non-negotiable):
- Only public/ is web-reachable. Block everything else, and add deny rules for storage/, app/ and vendor/ plus a protective .htaccess.
- PDO prepared statements for every query. No concatenated SQL.
- password_hash(PASSWORD_DEFAULT) and password_verify only.
- Escape all output with one escape_html function. CSRF token on every form and every POST. State changes are POST only.
- Hardened sessions: HttpOnly, SameSite=Lax, Secure on HTTPS, session_regenerate_id on login and logout.
- Rate limit login, register, password reset, contact and enquiry forms.
- Uploads: check real MIME type with finfo, size limit, allowed image types only, save under a random name, never trust the client filename, never execute uploads (deny PHP in uploads/).
- Multi-tenancy: every merchant query includes the logged-in business_id. Check ownership before every update or delete. Return 404 for another merchant's record.
- Money is stored as integer kobo. Never floats.
- Secrets live only in .env, never in code. Never log passwords, tokens or API keys.
- Send security headers on every response: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy.
- Show friendly error pages to visitors and write details to storage/logs/. Never show stack traces in production.

DESIGN RULES:
- Premium, calm, editorial look that feels expensive. Light-first, with strong typography, generous whitespace, layered layouts, subtle purposeful motion. Not a generic SaaS template, no floating-icon flop, no purple-gradient AI look, no random bright colours.
- Use Bootstrap's own components (navbar, cards, modals, offcanvas, carousel, accordion, forms) as they are, restyled with custom CSS variables. Do not rebuild them from scratch.
- Mobile-first. Mobile layouts are designed separately, not squeezed desktop layouts.
- The platform (marketing, dashboard, admin) and the storefront use SEPARATE CSS files and share no styles. The storefront colours come only from merchant settings, applied as CSS variables. No hard-coded brand colours in storefront CSS.
- No inline editing. Tables and lists are read-only. All create and edit actions open in modals: centred dialog on desktop, slide-up sheet on mobile. Modals can stack, and closing dismisses one layer at a time with its exit animation.
- Motion: IntersectionObserver reveals and simple transitions. Respect prefers-reduced-motion.

WORKING PROTOCOL (to stop you running out of tokens):
- Work in small steps. Finish and save one file fully before starting the next. Never leave a half-written file.
- After EVERY step, append one line to PROGRESS.md: done, in progress, next.
- After every prompt, update FILES.md with one line per file.
- If you sense you are running low on output budget, STOP at a clean checkpoint, update PROGRESS.md with exact next steps, and tell me. I will paste Prompt R.
- Never paste whole files back in chat unless asked. Write them to disk, and report briefly.
