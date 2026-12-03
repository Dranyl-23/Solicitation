# Deployment & Operations Guide — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Environments & Secret Isolation

Maintain separate `.env` files, databases, `APP_KEY`s, and mail credentials for **local**, **staging**, and **production**. Never commit `.env`, private keys, SQL dumps, or `backend/storage/app/private/receipts/*` (all excluded by root `.gitignore` and `backend/.gitignore`).

## 2. Production Environment Requirements

Target deployment topology (ADR-006): **same root domain** (e.g., `yourdomain.com` serving the static Vue SPA and `api.yourdomain.com` or `/api` reverse-proxied to Laravel) over **HTTPS only**.

Key production `backend/.env` settings:
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.yourdomain.com
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Asia/Manila

FRONTEND_URL=https://yourdomain.com
CORS_ALLOWED_ORIGINS=https://yourdomain.com
SANCTUM_STATEFUL_DOMAINS=yourdomain.com

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_DOMAIN=.yourdomain.com
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
RECEIPTS_DISK=receipts
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
```

Configure `frontend/.env.production` with `VITE_API_BASE_URL=https://api.yourdomain.com` (or leave empty if reverse-proxying `/api` and `/sanctum` on the exact same origin).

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

## 4. Server Hardening & Backup / Restore

- **Web Root Isolation:** Point the PHP/web server document root strictly to `backend/public/`. Never expose `backend/.env`, `backend/storage/`, `backend/vendor/`, or `storage/app/private/receipts/`.
- **Security Headers (Nginx / Apache / Reverse Proxy):** Serve `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.
- **Database & Private Receipt Backups:**
  - Schedule encrypted daily backups of both MySQL (`mysqldump --single-transaction --routines`) and `backend/storage/app/private/receipts/`.
  - **Always take and verify a backup before running any production migration.**
  - **Never run `migrate:fresh`, `migrate:reset`, or `TRUNCATE` on production.**
  - Periodically test restoring both the SQL dump and private receipts onto a disposable staging instance.

## 5. Pre-Launch Handover Checklist

- [ ] Production HTTPS URLs and DNS verified (`APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`).
- [ ] Sole owner provisioned privately via `php artisan app:provision-owner` with a unique `>= 12`-char passphrase.
- [ ] Real story, goal, contact email, Privacy Policy, and Donation/Refund Policy published in `/admin/settings`.
- [ ] Actual GCash, Maya, and/or bank transfer instructions and QR assets added and tested from a mobile device.
- [ ] End-to-end test transfer verified (submit proof -> inspect receipt in `/admin/donations` -> verify -> check public total -> verify audit log).
- [ ] Production mail transport tested (owner alert + optional donor email).
- [ ] Automated encrypted backups and restore drill verified.
