# Testing & Quality Assurance Guide — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Automated Test Commands

### Backend (PHPUnit — Laravel 13)
```powershell
cd backend
php artisan test
```

To run the full backend suite against a disposable MySQL/MariaDB database (verified against XAMPP MariaDB `10.11.19`):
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

### Backend (`backend/tests/` — 23 Tests, 172 Assertions)
- `Unit/DonationStatusTest.php`: Verifies only `verified` counts toward totals and enforces valid state transitions (blocks double verification and terminal-state resurrection).
- `Feature/OwnerProvisioningTest.php`: Verifies `app:provision-owner` creates sole owner, audits creation, blocks a second user, supports `--reset`, rejects weak passwords, and confirms `/register`, `/api/register`, and `/api/auth/register` return `404`.
- `Feature/FundraisingProgressTest.php`: Verifies `pending`, `processing`, `rejected`, and `refunded` never count toward public progress; validates exact decimal math (`1000.55 + 250.45 = 1251.00`), zero-goal safety, over-goal cap (`100%` / `0.00` remaining), and side-effect-free `200 OK` on `/api/public/settings`.
- `Feature/OwnerAuthTest.php`: Verifies `401` on all private routes/receipt streams when unauthenticated, `403` for non-owners, stateful Sanctum SPA login/profile/password/logout, audit trail, and `429` rate limit after 5 failed attempts.
- `Feature/PublicDonationSubmissionTest.php`: Verifies PNG & PDF upload without account, random UUID storage on private `receipts` disk (zero files on `public` disk), client `status=verified` tampering ignored, disguised `<?php` script rejected (`422`), oversized `> 5 MB` file rejected (`422`), honeypot rejected (`422`), inactive channel rejected (`422`), anonymous consent forced off, and Mailables dispatched via `Mail::fake()`.
- `Feature/AdminVerificationWorkflowTest.php`: Verifies private receipt streaming (`nosniff`), single verification, `409 Conflict` blocking repeated verification, amount reconciliation requiring notes, rejection requiring reason, full refund separating gross vs. net in dashboard, duplicate reference flagging, `405` on donation delete, and strictly consented Supporters wall output with zero private field leakage.
- `Feature/AdminManagementTest.php`: Verifies settings/goal update, payment methods CRUD + QR upload + snapshot preservation on delete, expense categories (`409` if in use) & expenses (`422` if `paid` without `actual_amount`), and paginated audit logs.

### Frontend (`frontend/src/**/*.test.ts` — 6 Suites, 16 Tests)
- `utils/format.test.ts`: PHP currency formatting, progress clamping, and `Asia/Manila` date formatting.
- `components/StatusBadge.test.ts`: Accessible text labels + `aria-hidden="true"` icons across all 5 donation states.
- `components/FormErrorSummary.test.ts`: Focusable `role="alert" tabindex="-1"` error summary with anchor links to invalid fields.
- `pages/public/DonatePage.test.ts`: Default-unchecked display consent, anonymous forcing consent off/disabled, and full input preservation on submit failure.
- `pages/admin/AdminDonationDetailPage.test.ts`: Duplicate reference warning banner, reconciliation note enforcement, and refund visibility limited to `verified` donations.
- `router/index.test.ts`: Confirms zero public registration routes and `requiresOwnerAuth` protection on `/admin`.

## 3. Known Testing Gaps & Future Additions

- Automated end-to-end Playwright suite (e.g., scripted CI browser workflow) is not yet installed; interactive browser verification is performed manually across `375px`, `768px`, `1024px`, and `1440px` viewports.
- Email deliverability against a live production SMTP/transactional provider (Resend/Brevo/SMTP) must be verified during staging deployment (locally uses `MAIL_MAILER=log`).
