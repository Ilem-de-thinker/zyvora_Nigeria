# Zyvora Nigeria

Online storefronts, service pages, buyer protection, and WhatsApp commerce built for Nigerian businesses (`STORE` and `BUSINESS`). Built with **PHP 8.3**, **SQLite (PDO)**, custom CSS, vanilla JavaScript, and local **Bootstrap 5.3.9**.

> **Legal review notice:** Before launching publicly in Nigeria, have a qualified Nigerian lawyer review all legal and policy pages (`/terms`, `/privacy`, `/refund-policy`, `/kyc-privacy`, and `/buyer-protection`), including NDPA 2023 disclosures and CAC legal entity details.

## Requirements

- PHP 8.3+
- Extensions: `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`, `gd`, `curl`, `openssl`, `json`
- Writable directories: `storage/`, `public/uploads/`, `data/kyc/`, and `data/support/`

## Quick Start

1. Copy `.env.example` to `.env` and fill in your environment variables.
2. Point your web server document root to `public/` (Apache `.htaccess` files are included; Nginx snippet is below).
3. Visit `/` or `/health` — `storage/database.sqlite`, all migrations, default subscription plans, help centre articles, and the initial admin account (from `ADMIN_EMAIL`) are created automatically on the first request.

## Local development

For local testing only (never use in production):

```bash
cp .env.example .env
# Set APP_URL="http://localhost:3000" and APP_ENV="local"
php -S 127.0.0.1:8000 -t public
```

Run the hardcoded URL audit before deploying:

```bash
npm run check:urls
```

## Google Cloud OAuth Setup (Sign in with Google)

1. Open Google Cloud Console → **APIs & Services** → **OAuth consent screen**.
2. Choose **External**, enter **Zyvora Nigeria** as the app name, add your support email, and include scopes `openid`, `email`, and `profile`.
3. Open **Credentials** → **Create Credentials** → **OAuth client ID** → **Web application**.
4. Add your authorized redirect URIs:
   - Production: `https://zyvora.com.ng/auth/google/callback`
   - Local development: set to `${APP_URL}/auth/google/callback` (using your local `APP_URL` value).
5. Copy the Client ID and Client Secret into `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
6. Restart the app. Leave them blank to hide the Google button cleanly without breaking email/password login.

## Environment Variables (`.env`)

- `APP_URL` (**required in production** — startup fails loudly if missing when `APP_ENV=production`), `APP_ENV` (`production` or `local`)
- `APP_NAME`, `BRAND_NAME`, `BRAND_DOMAIN`, `BRAND_TAGLINE`, `BRAND_LEGAL_NAME`, `BRAND_THEME_COLOR`, `SUPPORT_EMAIL`, `SUPPORT_WHATSAPP`
- `ADMIN_EMAIL` — email promoted/created as the first admin account on initial boot
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` — Google Sign-In OAuth 2.0 credentials
- `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY` — required for merchant subscription checkout, split checkout, dispute refunds, and webhooks (`POST /webhooks/paystack`)
- `GROQ_API_KEY` — optional; when empty, AI buttons stay cleanly hidden
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` — SMTP settings for order receipts, password resets, and support notifications

## First Admin Login

Set `ADMIN_EMAIL` in `.env` before the first request. If no admin exists yet:
- If an account with that email already exists, it is promoted to `admin`.
- Otherwise, an admin row is created with a random unguessable password hash. Use `/forgot-password` (with SMTP configured) to set your password and sign in at `/admin`.

## Backups & Restore (`storage/database.sqlite` and `public/uploads/`)

Run the included one-command backup script (creates a consistent SQLite backup plus a compressed uploads archive inside `storage/backups/`, and records `storage/backups/last_backup.json` for `/admin/health`):

```bash
chmod +x scripts/backup.sh
./scripts/backup.sh
```

You can also pass a custom destination directory or override paths via `DB_PATH` and `UPLOADS_PATH` (for example if your server mounts a separate data volume). For daily automated backups, add a cron job:

```cron
0 2 * * * /path/to/zyvora/scripts/backup.sh >> /path/to/zyvora/storage/logs/backup.log 2>&1
```

### Restoring from a backup

1. Pause incoming traffic (or stop the PHP server) so SQLite is not actively written to.
2. Keep a safety copy of the current database, then restore the backup `.sqlite` file (remove stale `-wal`/`-shm` files if present):
   ```bash
   cp storage/database.sqlite storage/database.sqlite.before-restore
   rm -f storage/database.sqlite-wal storage/database.sqlite-shm
   cp storage/backups/zyvora-db-YYYYMMDD-HHMMSS.sqlite storage/database.sqlite
   ```
3. Restore uploaded merchant media:
   ```bash
   rm -rf public/uploads
   tar -xzf storage/backups/zyvora-uploads-YYYYMMDD-HHMMSS.tar.gz -C public/
   ```
4. Fix ownership/permissions for your web server user, restart PHP, and check `/admin/health`.


## Deploying on a VPS (Apache / Nginx) or Railway

- **Apache**: Upload the project, set `DocumentRoot` to `.../public`, keep `.htaccess` enabled (`AllowOverride All`), and ensure `storage/` and `public/uploads/` are owned by the web server user.
- **Nginx**: Use the configuration snippet below.
- **Railway / Docker VPS**: Run a PHP 8.3 container with the listed extensions serving `public/` on `$PORT` and mount persistent volumes at `/app/storage`, `/app/public/uploads`, `/app/data/kyc`, and `/app/data/support`. Schedule `php scripts/remind_unanswered_support.php` hourly via cron for 24-hour unanswered customer thread reminders.

## Demo Seed Files (Remove Before Production Launch)

Two optional sample-seed scripts are included for previewing:
- `app/lib/database/seed_demo_store.php` (creates `/demo-store` and `public/uploads/demo/`)
- `app/lib/database/seed_demo_business.php` (creates `/demo-services` and `public/uploads/demo-business/`)

Delete those two files and the demo folders inside `public/uploads/` before launching publicly if you do not want demo pages.

## How to Add a New Action File (Step by Step)

1. Create a single-purpose file in `app/actions/<area>/<verb_noun>.php` starting with `<?php declare(strict_types=1);` and a docblock explaining purpose, inputs, outputs, security notes, and dependencies.
2. Return a closure: `return static function (array $settings, PDO $pdo, array $params = []): void { ... };`.
3. Guard protected actions with `require_login($pdo)`, `require_merchant($pdo)`, or `require_admin($pdo, $settings)`, verify CSRF with `verify_post_csrf($settings)` on every POST, and scope every merchant query by `business_id`.
4. Add one entry to `app/config/routes.php` (above the wildcard `/{slug}` routes).
5. Create the matching view in `app/views/...` escaping every dynamic value with `$this->esc()`.
6. Run `php -l` on the new files and test both valid and unauthorized requests.

## Design System

- **Palette**: Warm alabaster (`#f7f5f0`), deep ink (`#171614`), warm stone muted text (`#5b5852`), muted border (`#e3ded5`), botanical green accent (`#1b3d33`) with soft tint (`#e7eee9`).
- **Fonts (self-hosted in `public/assets/fonts/`, zero CDN)**: **Newsreader** and **Plus Jakarta Sans** (plus **Lora** and **Manrope** for isolated storefronts).
- **Separation**: Platform styles live in `public/assets/css/platform.css`; merchant storefronts and business pages live strictly in `public/assets/css/storefront.css`.

## Nginx Configuration Snippet

```nginx
server {
    listen 80;
    server_name yourdomain.ng;
    root /var/www/zyvora/public;
    index index.php;

    client_max_body_size 10M;

    location ~ /\. {
        deny all;
    }

    location ~ ^/(app|storage|vendor|composer\.(json|lock)|BUILD_RULES\.md|PROGRESS\.md|FILES\.md|README\.md|SECURITY_CHECKLIST\.md) {
        deny all;
        return 404;
    }

    location ~* ^/uploads/.*\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh)$ {
        deny all;
        return 403;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
}
```

## KYC, Encryption & NDPA 2023 Compliance Note
- Set a strong 32-byte `KYC_ENCRYPTION_KEY` (64 hex chars or base64, e.g. `openssl rand -hex 32`) in `.env` before accepting merchant NIN submissions. Never commit `.env` to version control.
- Merchant identity documents are stored outside `public/` in `data/kyc/` with random filenames and served only to authenticated admins with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
- Schedule `php scripts/purge_kyc.php` daily via cron to delete rejected, revoked, and abandoned verification drafts past `kyc_retention_days` (default 90 days, editable in `/admin/kyc`).
- **Legal review note:** Before launching to live merchants in Nigeria, have a qualified Nigerian data-protection lawyer review your NIN collection notice (`/kyc-privacy`), lawful basis/consent wording, retention period, and cross-border processor disclosures under the **Nigeria Data Protection Act (NDPA) 2023**.
