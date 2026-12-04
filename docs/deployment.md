# Deployment & Operations Guide — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Environments & Secret Isolation

Maintain separate `.env` files, databases, `APP_KEY`s, and mail credentials for **local**, **staging**, and **production**. Never commit `.env`, private keys, SQL dumps, or `backend/storage/app/private/receipts/*` (all excluded by root `.gitignore` and `backend/.gitignore`).

## 2. Production Environment Requirements

### Recommended Topology: Single-Origin Reverse Proxy (Simplest & Most Reliable)

Serve the static Vue SPA (`frontend/dist/`) and reverse-proxy `/api`, `/sanctum`, and `/storage` to Laravel under **one HTTPS origin** (e.g., `https://solicitation.yourdomain.com`). This avoids cross-subdomain cookie edge cases, CORS preflights, and cross-origin iframe restrictions.

Key single-origin `backend/.env` settings:
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://solicitation.yourdomain.com
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Asia/Manila

FRONTEND_URL=https://solicitation.yourdomain.com
CORS_ALLOWED_ORIGINS=https://solicitation.yourdomain.com
SANCTUM_STATEFUL_DOMAINS=solicitation.yourdomain.com

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_DOMAIN=solicitation.yourdomain.com
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Required: shared cache store (database or redis; NEVER array) so donation
# duplicate locks (Cache::lock) and rate limiters synchronize across PHP-FPM workers.
CACHE_STORE=database

FILESYSTEM_DISK=local
RECEIPTS_DISK=receipts
# Phase 1 sends transactional emails synchronously (ADR-009). In Phase 2, switch to
# QUEUE_CONNECTION=database and run `php artisan queue:work` under systemd/Supervisor.
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
```
Leave `VITE_API_BASE_URL` empty in `frontend/.env.production` for single-origin deployments.

### Alternative Topology: Split Subdomain (`yourdomain.com` + `api.yourdomain.com`)

If you host the API on a dedicated subdomain (`APP_URL=https://api.yourdomain.com`, `FRONTEND_URL=https://yourdomain.com`, `SESSION_DOMAIN=.yourdomain.com`, `SANCTUM_STATEFUL_DOMAINS=yourdomain.com`), set `VITE_API_BASE_URL=https://api.yourdomain.com` in `frontend/.env.production`:
- All frontend API calls and relative media/stream URLs (`/api/admin/donations/{id}/receipt`, `/api/public/expenses/{id}/proof`, `/api/admin/expenses/{id}/proof`, `/storage/...`) are automatically prefixed with `VITE_API_BASE_URL` via `buildApiUrl()`.
- Streamed receipt and expense proof responses automatically allowlist `FRONTEND_URL` in `Content-Security-Policy: frame-ancestors 'self' <frontend-origin>` and omit conflicting `X-Frame-Options: DENY` headers so PDF previews render inside the SPA iframe.
- **Nginx note for split-subdomain API servers:** Do **not** add a blanket `add_header X-Frame-Options "DENY" always;` or `"SAMEORIGIN"` on `/api/*` at the reverse-proxy layer, or Nginx will override Laravel's `frame-ancestors` policy and block PDF `<iframe>` previews. Let Laravel's `SecurityHeaders` middleware + `ReceiptStorageService` control framing headers per endpoint.

## 3. Reproducible Build & Release Steps

### Backend (`backend/`)
```bash
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=SiteSettingsSeeder --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Provision the sole private owner account once on the server via SSH (never via a public web route):
```bash
php artisan app:provision-owner
```

### Frontend (`frontend/`)
```bash
cd frontend
npm ci
npm run typecheck
npm run test
npm run build
```
Deploy `frontend/dist/` to your static web root with SPA history fallback (`try_files $uri $uri/ /index.html;`).

## 4. Scalable Object Storage (Cloudflare R2 + Signed URLs + CDN)

For production scalability, store uploaded media in **two isolated Cloudflare R2 buckets** instead of relying on VPS local disk:

1. **Create two R2 buckets in the Cloudflare Dashboard:**
   - **Private bucket** (e.g., `mgj-private-receipts`): keep **Public Access OFF** (zero public URLs). Stores donor payment receipts and private/public expense proofs. Served via short-lived S3/R2 pre-signed URLs (`302` redirect from Laravel after auth/visibility checks, zero PHP-FPM byte streaming).
   - **Public bucket** (e.g., `mgj-public-media`): attach a **Custom Domain** (recommended, e.g. `https://media.lynard-dev.website`) or enable the `r2.dev` public URL. Stores owner portrait photos and payment QR codes with immutable edge caching (`Cache-Control: public, max-age=31536000, immutable`).
2. **Create a scoped R2 API Token:**
   - Permission: **Object Read & Write** scoped strictly to those two buckets (`mgj-private-receipts` and `mgj-public-media`).
   - Copy the **Access Key ID**, **Secret Access Key**, and **S3 API Endpoint** (`https://<ACCOUNT_ID>.r2.cloudflarestorage.com`).
3. **Add R2 credentials to `backend/.env`** (keep `RECEIPTS_DISK=receipts` and `PUBLIC_MEDIA_DISK=public` until Step 4 completes):
   ```dotenv
   R2_ACCESS_KEY_ID=your-r2-access-key-id
   R2_SECRET_ACCESS_KEY=your-r2-secret-access-key
   R2_REGION=auto
   R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
   R2_PRIVATE_BUCKET=mgj-private-receipts
   R2_PUBLIC_BUCKET=mgj-public-media
   R2_PUBLIC_URL=https://media.lynard-dev.website
   R2_USE_PATH_STYLE_ENDPOINT=true
   RECEIPTS_USE_SIGNED_URLS=true
   RECEIPTS_SIGNED_URL_TTL=300
   ```
4. **Migrate existing local VPS media safely (zero downtime):**
   ```bash
   cd /var/www/solicitation.lynard-dev.website/backend
   php artisan config:cache
   # Preview what will be uploaded (no changes made)
   php artisan app:migrate-media-to-cloud
   # Upload files, verify byte-for-byte SHA-256 parity, and update DB disk pointers
   php artisan app:migrate-media-to-cloud --execute
   ```
5. **Switch active disks to Cloudflare R2 in `backend/.env` and rebuild config cache:**
   ```dotenv
   RECEIPTS_DISK=r2_private
   PUBLIC_MEDIA_DISK=r2_public
   ```
   ```bash
   php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   *(After verifying portraits, QR codes, receipts, and expense proofs load cleanly on the live site, you may optionally delete the duplicated local copies with `php artisan app:migrate-media-to-cloud --execute --delete-local`.)*

## 5. Server Hardening & Backup / Restore

- **Web Root Isolation:** Point the PHP/web server document root strictly to `backend/public/`. Never expose `backend/.env`, `backend/storage/`, `backend/vendor/`, or `storage/app/private/receipts/`.
- **Security Headers (Nginx / Apache / Reverse Proxy):** Serve `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.
- **Database & Private Receipt Backups:**
  - Schedule encrypted daily backups of both MySQL (`mysqldump --single-transaction --routines`) and `backend/storage/app/private/receipts/`.
  - **Always take and verify a backup before running any production migration.**
  - **Never run `migrate:fresh`, `migrate:reset`, or `TRUNCATE` on production.**
  - Periodically test restoring both the SQL dump and private receipts onto a disposable staging instance.

## 6. Pre-Launch Handover Checklist

- [ ] Production HTTPS URLs and DNS verified (`APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`).
- [ ] Sole owner provisioned privately via `php artisan app:provision-owner` with a unique `>= 12`-char passphrase.
- [ ] Real story, goal, contact email, Privacy Policy, and Donation/Refund Policy published in `/admin/settings`.
- [ ] Actual GCash, Maya, and/or bank transfer instructions and QR assets added and tested from a mobile device.
- [ ] End-to-end test transfer verified (submit proof -> inspect receipt in `/admin/donations` -> verify -> check public total -> verify audit log).
- [ ] Production mail transport tested (owner alert + optional donor email).
- [ ] Automated encrypted backups and restore drill verified.
