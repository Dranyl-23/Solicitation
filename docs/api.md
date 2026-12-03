# REST API Reference — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP — 38 Registered Routes)
- **Date:** 2026-12-03
- **Base Prefix:** `/api` (plus `/sanctum/csrf-cookie` for SPA CSRF initialization)
- **Content Format:** JSON (`Accept: application/json`), with `multipart/form-data` for file upload endpoints.

---

## 1. Public Endpoints (No Authentication Required)

| Method | Path | Rate Limit | Description & Response Shape |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/public/settings` | Default | Returns `{ data: PublicSiteSettings }` (title, tagline, story, portrait URL, goal, contact, policies). Side-effect-free (`200 OK`). |
| `GET` | `/api/public/progress` | Default | Returns `{ data: { goal_amount, total_raised, remaining_goal, progress_percent, verified_count, currency } }` computed via `bcmath` over `status = 'verified'` only. |
| `GET` | `/api/public/payment-methods` | Default | Returns `{ data: PublicPaymentMethod[] }` containing **only** `is_active = true` channels ordered by `sort_order`. |
| `GET` | `/api/public/expenses` | Default | Returns `{ data: PublicExpenseItem[], summary: { planned_total, actual_paid_total, currency } }` containing **only** `is_public = true` expenses. |
| `GET` | `/api/public/supporters` | Default | Returns `{ data: PublicSupporter[] }` (`reference_code`, `display_name`, `verified_amount`, `currency`, `verified_at`) containing **only** verified, non-anonymous, explicitly consented donations. Zero emails, messages, reference numbers, or receipts exposed. |
| `POST` | `/api/public/donations` | `6/min`, `20/hr` per IP | `multipart/form-data`. Validates `submitted_amount` (`>= 1`, up to 2 decimals), active `payment_method_id`, `donor_reference_number` (`3..120` chars), `receipt` (`JPG/PNG/WebP/PDF <= 5 MB`, magic-byte verified), optional `donor_name`/`donor_email`/`donor_message`, `is_anonymous`, `public_display_consent`, and empty honeypot `website`. Ignores any client-supplied `status` or `verified_amount`. Returns `201 Created` with `{ data: { reference_code, status: "processing", status_label: "Awaiting Verification", submitted_amount, currency, payment_method_name, submitted_at } }`. |

---

## 2. Private Owner Authentication (`/api/auth/*`)

> Public registration endpoints (`/register`, `/api/register`, `/api/auth/register`) do **not** exist (`404`).

| Method | Path | Middleware | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/sanctum/csrf-cookie` | `web` | Sets `XSRF-TOKEN` cookie prior to stateful mutating SPA requests. |
| `POST` | `/api/auth/login` | `throttle:owner-login` (`5/min` per email+IP) | Validates `{ email, password }`, verifies `is_owner = true`, regenerates session, logs `auth.login_succeeded` / `auth.login_failed`. Returns `{ data: { id, name, email } }` (`200`) or `422` / `403` / `429`. |
| `GET` | `/api/auth/me` | `auth:sanctum`, `owner` | Returns authenticated owner `{ data: { id, name, email } }`. |
| `POST` | `/api/auth/logout` | `auth:sanctum`, `owner` | Invalidates session, regenerates CSRF token, logs `auth.logout`. |
| `PATCH` | `/api/auth/profile` | `auth:sanctum`, `owner` | Updates owner `name` and `email`; logs `auth.profile_updated`. |
| `PATCH` | `/api/auth/password` | `auth:sanctum`, `owner` | Validates `current_password:web` and `password` (`min:12`, mixed case, numbers, `confirmed`); logs `auth.password_changed` without password values. |

---

## 3. Private Owner Administration (`/api/admin/*`)

All routes below enforce `auth:sanctum` and `EnsureOwner` (`401` if unauthenticated, `403` if non-owner).

### Dashboard & Donations
| Method | Path | Description |
| :--- | :--- | :--- |
| `GET` | `/api/admin/dashboard` | Returns `{ data: { summary, recent_processing } }` with separated `verified_net_raised`, `verified_gross_total`, `processing_total`, `pending_total`, `refunded_total`, `rejected_total`, `expenses_planned_total`, `expenses_actual_paid_total`, and latest 5 `processing` donations. |
| `GET` | `/api/admin/donations` | Paginated (`per_page` `1..100`, default `20`). Query params: `status`, `search` (matches `reference_code`, `donor_name`, `donor_email`, `donor_reference_number`). |
| `GET` | `/api/admin/donations/{donation}` | Full admin record including `has_duplicate_reference` warning flag and authenticated `submission.receipt_stream_url` (never internal file paths). |
| `GET` | `/api/admin/donations/{donation}/receipt` | Streams private receipt file with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`. Pass `?download=1` for attachment download. |
| `PATCH` | `/api/admin/donations/{donation}/verify` | Body: `{ verified_amount?, owner_notes? }`. Row-locked transaction. Requires `owner_notes` when `verified_amount != submitted_amount`. Returns `409 Conflict` on repeated/invalid transition. |
| `PATCH` | `/api/admin/donations/{donation}/reject` | Body: `{ rejection_reason (min 5), owner_notes? }`. Row-locked transaction; returns `409 Conflict` if not rejectable. |
| `PATCH` | `/api/admin/donations/{donation}/refund` | Body: `{ refund_reason (min 5) }`. Allowed strictly from `verified -> refunded`; preserves `verified_amount` history while removing from net total; returns `409` otherwise. |

*(No `DELETE /api/admin/donations/{donation}` route exists — returns `405 Method Not Allowed`.)*

### Settings, Payment Methods, Expenses & Audit Logs
| Method | Path | Description |
| :--- | :--- | :--- |
| `GET` | `/api/admin/settings` | Fetch current site & fundraising settings. |
| `PUT` / `POST` | `/api/admin/settings` | Update site settings, goal (`DECIMAL`), story, policies, contact, and optional `portrait` image (`<= 2 MB` JPG/PNG/WebP) or `remove_portrait`. Audited. |
| `GET` / `POST` | `/api/admin/payment-methods` | List or create manual GCash/Maya/bank channels (optional `qr_image <= 2 MB`). Audited. |
| `PATCH` / `POST` / `DELETE` | `/api/admin/payment-methods/{paymentMethod}` | Update or remove a channel (past submissions preserve snapshots). Audited. |
| `GET` / `POST` | `/api/admin/expense-categories` | List (with `expenses_count`) or create expense categories. Audited. |
| `PATCH` / `DELETE` | `/api/admin/expense-categories/{expenseCategory}` | Update or delete category (returns `409 Conflict` if expenses still reference it). Audited. |
| `GET` / `POST` | `/api/admin/expenses` | List or create graduation expenses (requires `actual_amount` if `status = 'paid'`). Audited. |
| `PATCH` / `DELETE` | `/api/admin/expenses/{expense}` | Update or delete an expense item. Audited. |
| `GET` | `/api/admin/audit-logs` | Paginated read-only audit log (`page`, `per_page`, optional `action` filter). |
