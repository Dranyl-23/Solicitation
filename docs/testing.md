# Testing & Quality Assurance Guide — My Graduation Journey

- **Version:** 1.2 (Phase 1 MVP + Security Hardening)
- **Date:** 2026-12-05

---

## 1. Automated CI & Local Verification Commands

Root GitHub Actions CI (`.github/workflows/ci.yml`) runs both suites automatically on pushes and pull requests to `main`:

### Backend (Laravel Pint + PHPUnit — Laravel 13 / PHP 8.4)
```powershell
cd backend
php vendor/bin/pint --test
php artisan test
```

To run the full backend suite against a disposable MySQL/MariaDB database:
```powershell
cd backend
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='solicitations_test'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test
```

### Frontend (TypeScript, Vitest, Production Build)
```powershell
cd frontend
npm run typecheck
npm run test
npm run build
```

## 2. Automated Test Coverage Summary

### Backend (`backend/tests/` — 49 Tests, 538 Assertions)
- `Feature/CloudStorageIntegrationTest.php`: Verifies Cloudflare R2 private signed-URL `302` redirects (with auth + `nosniff` + `no-referrer` + `frame-ancestors`), public CDN URL generation on `r2_public`, and `app:migrate-media-to-cloud` dry-run, `--execute` SHA-256 verification, soft-deleted expense proof migration, and `--delete-local`.
- `Unit/DonationStatusTest.php`: Verifies only `verified` counts toward totals and enforces valid state transitions (blocks double verification and terminal-state resurrection).
- `Feature/OwnerProvisioningTest.php`: Verifies `app:provision-owner` creates the sole owner, audits creation, blocks a second user, supports `--reset`, rejects weak passwords, and confirms `/register`, `/api/register`, and `/api/auth/register` return `404`.
- `Feature/FundraisingProgressTest.php`: Verifies `pending`, `processing`, `rejected`, and `refunded` never count toward public progress; validates exact decimal math (`1000.55 + 250.45 = 1251.00`), zero-goal safety, over-goal cap (`100%` / `0.00` remaining), and side-effect-free `200 OK` on `/api/public/settings`.
- `Feature/OwnerAuthTest.php`: Verifies `401` on all private routes/receipt streams when unauthenticated, `403` for non-owners, fail-closed `is_owner = false` DB/model/factory defaults, stateful Sanctum SPA login/profile/password/logout, `current_password` enforcement + previous-email security alerts on email change, audit trail, and `429` rate limit after 5 failed login attempts.
- `Feature/PublicDonationSubmissionTest.php`: Verifies PNG & PDF upload without account, random UUID storage on private `receipts` disk (zero files on `public` disk), `Asia/Manila` `transaction_date` validation across the `00:00–07:59 PHT` window, client `status=verified` tampering ignored, disguised `<?php` script rejected (`422`), oversized `> 5 MB` file rejected (`422`), honeypot rejected (`422`), inactive channel rejected (`422`), anonymous consent forced off, and Mailables dispatched via `Mail::fake()`.
- `Feature/DonationSecurityAndDeduplicationTest.php`: Verifies normalized reference & global SHA-256 receipt deduplication before touching disk, hashed visitor IP logging in blocked-duplicate audits, resubmission allowed after rejection, `409 Conflict` blocking double-verification of legacy duplicates, per-IP rate-limit isolation (cross-IP junk POSTs cannot lock out real donors), binary-safe polyglot/scripted-PDF rejection without false positives on compressed image/PDF bytes, and session revocation on password change.
- `Feature/DonationCategoryTrackingTest.php`: Verifies public/private category scoping, donor category selection + owner reassignment auditing, and Supporters Wall privacy (consented verified donors only, zero `reference_code` or draft-category leakage).
- `Feature/ExpenseProofAttachmentTest.php`: Verifies private-by-default expense proofs, visibility toggling, cleanup on replace/remove, malicious upload rejection, and same-origin vs. split-subdomain PDF `frame-ancestors` / `X-Frame-Options` headers.
- `Feature/AdminVerificationWorkflowTest.php`: Verifies private receipt streaming (`nosniff`), single verification, `409 Conflict` blocking repeated verification, amount reconciliation requiring notes, rejection requiring reason, full refund separating gross vs. net in dashboard, duplicate reference flagging, and `405` on donation delete.
- `Feature/AdminManagementTest.php`: Verifies full before/after audit snapshots (including QR/portrait SHA-256 hashes) and owner security alert emails on payment method and sensitive settings changes, `409` blocking category deletion when expenses or donations reference it, soft-deletion of `fundraising_expenses`, and paginated audit logs.
- `Feature/MailTemplateRenderingTest.php`: Verifies branded HTML + plain-text rendering and XSS escaping across all owner and donor mailables (including `OwnerSecurityChangeAlertMail`).

### Frontend (`frontend/src/**/*.test.ts` — 14 Suites, 44 Tests)
- `api/http.test.ts`: `buildApiUrl()` resolution across single-origin relative paths, split-subdomain `VITE_API_BASE_URL` prefixes, and absolute/blob URLs.
- `utils/format.test.ts`: PHP currency formatting, progress clamping, and `Asia/Manila` date formatting.
- `composables/useGsapMotion.test.ts`: Reduced-motion-safe GSAP animation guards and scoping.
- `components/StatusBadge.test.ts`: Accessible text labels + `aria-hidden="true"` icons across all 5 donation states.
- `components/FormErrorSummary.test.ts`: Focusable `role="alert" tabindex="-1"` error summary with anchor links to invalid fields.
- `components/DocumentPreviewModal.test.ts`: Mobile bottom-sheet preview modal metadata chips, Fit/Zoom toggle, PDF mode, error fallback, body-scroll lock, and `Escape` close.
- `components/DonationThankYouModal.test.ts`: Post-submission gratitude modal accessibility and PII-free behavior.
- `components/HowToDonateGuide.test.ts`: Multi-route transfer guide channel switching and brand logos.
- `components/UiControls.test.ts`: Custom select and date picker keyboard and selection behavior.
- `pages/public/HomePage.test.ts`: Live verified progress, interactive tabs/wheel, portrait placement, public expense proof modal, and Supporters Wall rendering.
- `pages/public/DonatePage.test.ts`: Default-unchecked display consent, anonymous forcing consent off/disabled, channel switching + copy buttons, input preservation on error, and clean in-memory confirmation handoff.
- `pages/public/DonationConfirmedPage.test.ts`: Rejects spoofed URL query strings when no in-memory confirmation exists and renders genuine session confirmations.
- `pages/admin/AdminDonationDetailPage.test.ts`: Duplicate reference/receipt warning banner, reconciliation note enforcement, and refund visibility limited to `verified` donations.
- `router/index.test.ts`: Confirms zero public registration routes, `requiresOwnerAuth` protection on `/admin`, and lazy dynamic imports for all admin routes.

## 3. Known Testing Gaps & Future Additions

- **MySQL concurrency:** Automated CI runs on SQLite `:memory:`; `lockForUpdate` row-locking under concurrent writes should also be verified periodically against MySQL 8.
- **Browser E2E:** No automated Playwright E2E suite is wired into CI yet; visual/responsive checks are run manually across `375px`, `768px`, `1024px`, and `1440px`.
- **Dependency vulnerability scans:** Run `composer audit` (backend) and `npm audit` (frontend) regularly in networked environments.
- **Live email deliverability:** Verify SPF/DKIM/DMARC and actual inbox delivery through your configured SMTP/Resend provider on staging/production.
