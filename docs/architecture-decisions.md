# Architecture & Design Decisions — My Graduation Journey

- **Document Version:** 1.1
- **Date:** 2026-12-05
- **Project Status:** Phase 1 MVP implemented, security-hardened, and deployed to production (`backend/`, `frontend/`). Phase 2 enhancements remain planned and unimplemented.

> This document records the authoritative technical and product decisions for the project. Phase 1 decisions are implemented in `backend/` and `frontend/`; Phase 2 items listed below remain planned future work.

---

## ADR-001: Single-Owner Scope & Phased Delivery

- **Status:** Accepted
- **Decision:** Build **My Graduation Journey** strictly as a single-owner personal graduation solicitation website (starting goal: PHP 30,000, owner-configurable) in two phases:
  - **Phase 1 (Launch-Ready MVP):**
    - **Public pages:** Landing / Home, Story & Solicitation Letter, Fundraising Progress, Itemized Planned vs. Actual Expense Breakdown, Donate (GCash / Maya / Bank Transfer instructions + atomic proof submission), Submission Confirmation (opaque reference code), minimal opt-in verified Supporters list, Contact, Privacy Policy, and Donation & Refund Policy.
    - **Private Owner Admin (`/admin`):** Login, Dashboard (financial overview + verification queue summary), Donation Submissions & Verification Queue (approve/reconcile/reject/refund + authenticated receipt viewer), Fundraising & Site Settings, Payment Methods & QR Management, Expenses & Expense Categories CRUD, Profile & Password Settings, and Audit Logs.
  - **Phase 2 (Post-Launch Enhancements):**
    - Campaign Updates blog/timeline (`campaign_updates`), donor message moderation workflow, CSV/PDF financial reports & exports, queued asynchronous email notifications, and optional TOTP two-factor authentication.
- **Non-Negotiable Exclusions:** No donor accounts, no public admin registration, no multi-tenant crowdfunding/marketplace features, and no claims of automated payment gateway integration.

---

## ADR-002: Repository Layout & Tech Stack

- **Status:** Accepted
- **Decision:**
  - `backend/` — **Laravel REST API** + **MySQL** + **Laravel Sanctum**. Owns validation, authentication/authorization, financial state transitions, server-side totals, private receipt storage, and audit logging.
  - `frontend/` — Standalone **Vue 3 + TypeScript + Vite + Tailwind CSS v4 + Pinia + Vue Router + Vitest** SPA, independently runnable via `cd frontend && npm install && npm run dev`. Frontend code must not be placed inside Laravel `resources/js`.
  - `docs/` — Living technical, API, database, security, deployment, and operations documentation.
- **Consequences:** Clean trust boundary between UI and financial business logic; frontend never asserts payment verification or computes authoritative totals.

---

## ADR-003: Single-Step Atomic Public Donation Submission

- **Status:** Accepted
- **Decision:** Public donors follow a single-step atomic submission flow:
  1. Visitor views active GCash, Maya, or bank transfer instructions and optional QR code loaded from the public API.
  2. Visitor transfers funds externally through their own banking/e-wallet app.
  3. Visitor submits one form containing amount, selected payment method, transfer reference number, receipt file, and optional donor details (name, email, message, `anonymous`, `public_display_consent` defaulting to `false`).
  4. Backend validates inputs and receipt file, generates an opaque confirmation code (e.g., `MGJ-XXXX-XXXX`), stores the receipt privately, and creates the donation directly in status `processing` (awaiting owner verification).
- **Rationale:** Simplifies mobile UX, avoids orphaned `pending` records, and eliminates unauthenticated second-step upload IDOR vulnerabilities.
- **State Machine:** `processing` → `verified` | `rejected`; `verified` → `refunded`. (`pending` may remain documented/supported internally if needed for future workflows, never counted in totals.) No client-supplied status transitions are accepted on public endpoints.

---

## ADR-004: Financial Integrity, Amount Reconciliation & Refunds

- **Status:** Accepted
- **Decision:**
  - Store all currency values in MySQL `DECIMAL(12,2)` with `currency = 'PHP'` and calculate monetary math server-side using `bcmath` / SQL decimal aggregation. Never use floating-point math.
  - Store both `submitted_amount` (donor-entered) and `verified_amount` (confirmed/reconciled by owner upon verification, nullable until verified). Default the admin verification form to `submitted_amount`, allowing audited reconciliation when actual funds received differ.
  - Execute all verification, rejection, and refund transitions inside database transactions with row locking / idempotency guards to prevent double-verification.
  - **Refund policy (Phase 1):** Full-only refunds transitioning `verified` → `refunded` with a mandatory reason and immutable audit entry. Original verified history is never hard-deleted.
  - **Authoritative public calculations:**
    - `total_raised = SUM(verified_amount WHERE status = 'verified')`
    - `remaining_goal = MAX(0, goal_amount - total_raised)`
    - `progress_percent = goal_amount > 0 ? MIN(100, (total_raised / goal_amount) * 100) : 0`
  - Admin dashboard and reports clearly separate `processing`, `verified` (net), `refunded`, `rejected`, gross verified, recorded expenses, and remaining goal.

---

## ADR-005: Consent-First Public Supporters List & Privacy

- **Status:** Accepted
- **Decision:**
  - Donor name, email, and message are optional; `public_display_consent` defaults to `false`.
  - After submission, donors receive an opaque confirmation reference code (`MGJ-XXXX-XXXX`) accompanied by explicit **"Awaiting Verification"** wording (never "Payment Successful").
  - Phase 1 exposes a minimal public **Supporters** list showing only donations where `status = 'verified'` **and** `public_display_consent = true` (and `is_anonymous = false`). Only consented display name, verified amount (or label), and verification date are serialized; public donor message display/moderation is deferred to Phase 2.
  - Private donor emails, reference numbers, IP metadata, review notes, and receipt files are strictly excluded from all public API responses.

---

## ADR-006: Deployment Topology & Sanctum Authentication

- **Status:** Accepted
- **Decision:**
  - Develop locally first with Vite proxying `/api` and `/sanctum` to Laravel; design for **same-root-domain production deployment** (e.g., `yourdomain.com` + `api.yourdomain.com` or reverse proxy under one domain).
  - Use **Laravel Sanctum SPA cookie-based authentication** with CSRF protection (`/sanctum/csrf-cookie`), HTTP-only secure cookies in production, and environment-driven `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, and strict CORS origins.
- **Consequences:** Avoids storing bearer tokens in `localStorage` and aligns directly with standard Sanctum SPA security practices.

---

## ADR-007: Receipt File Security & Anti-Spam Controls

- **Status:** Accepted
- **Decision:**
  - **Allowed receipt formats:** `JPG`, `JPEG`, `PNG`, `WebP`, and `PDF`, maximum size **5 MB** (supports both e-wallet screenshots and bank transfer PDFs).
  - **Validation:** Enforce size, extension, server-detected MIME type via `fileinfo`, image structure check via `getimagesize()` for images, and `%PDF-` header check for PDFs. Reject executables and mismatched MIME/extensions.
  - **Private storage:** Persist files using random UUID filenames on a private Laravel disk outside `public/`. Never expose storage paths or generate public URLs.
  - **Authorized delivery:** Serve receipt previews/downloads exclusively through an authenticated owner endpoint with `X-Content-Type-Options: nosniff` and safe `Content-Disposition` headers.
  - **Anti-spam:** Apply strict IP-based rate limiting on public donation/contact endpoints and admin login, plus a hidden honeypot field on public forms to deter automated bots without CAPTCHA friction.

---

## ADR-008: Single Private Owner Provisioning & Admin Security

- **Status:** Accepted
- **Decision:**
  - Expose **zero** public registration endpoints or UI routes.
  - Provision or reset the sole owner account exclusively via a private CLI command: `php artisan app:provision-owner`, which enforces a hard single-owner limit (`users` table max 1 account).
  - Mount the admin UI at `/admin`, protected by Sanctum session middleware, auth rate limiting, authorization policies on every admin route, and in-app password change in Admin Profile Settings.
  - Record all sensitive administrative actions (login failures where safe, verification, reconciliation, rejection, refund, settings/goal updates, payment method changes, expense changes, password change) in `audit_logs`.

---

## ADR-009: Email Notifications (Phase 1 Synchronous, Phase 2 Queued)

- **Status:** Accepted
- **Decision:**
  - Use Laravel Mailables sent synchronously in Phase 1 (`MAIL_MAILER=log` locally; SMTP or transactional API such as Resend/Brevo in production):
    - Alert owner when a new donation proof submission arrives.
    - Send accurate status notifications (submission received — awaiting verification; verified; rejected) to donors **only** when they voluntarily provided an email address.
  - Wrap mail dispatch in fault-isolated error handling and structured logging (excluding sensitive payloads) so mail transport issues never roll back or block donation submission or verification.
  - Defer database/Redis queue workers to Phase 2.

---

## ADR-010: Content Strategy, Language & UI/UX Governance

- **Status:** Accepted
- **Decision:**
  - Use warm, sincere, trustworthy **English** for all public UI labels, instructions, and policies so both Philippine and overseas supporters can read effortlessly. Personal story and solicitation letter are Admin-editable (supporting English or Taglish at the owner's discretion).
  - Show itemized **planned vs. actual expenses** managed through Admin Settings/Expenses; never publish private personal identity documents or private donor receipts.
  - All UI design, typography, semantic tokens, layout, and accessibility validation **must** follow the official **UI UX Pro Max** skill (`ui-ux-pro-max`) and `.agents/skills/ui-ux-integration/SKILL.md`, anchored to the project's starting brand palette:
    - Warm Ivory: `#F7F5F0`
    - Deep Navy: `#172B45`
    - Muted Gold: `#C6A76A`
    - White: `#FFFFFF`

---

## ADR-011: Lean Phase 1 Relational Schema (8 Tables)

- **Status:** Accepted
- **Decision:** Implement 8 focused MySQL tables for Phase 1 (with foreign keys, explicit nullability, indexes, `Asia/Manila` display convention, and UTC/consistent DB storage):
  1. `users` — Sole private owner/admin account.
  2. `site_settings` — Site title, goal amount (`DECIMAL(12,2)`, default `30000.00`), personal story, optional portrait path, public contact details, privacy & donation/refund policy copy.
  3. `payment_methods` — Configured GCash, Maya, and bank transfer entries (label, channel type, account name, account number/details, instructions, optional public QR image path, active toggle, sort order).
  4. `expense_categories` — Grouping for graduation expenses (name, slug, sort order).
  5. `fundraising_expenses` — Itemized expenses (`category_id`, title, description, `planned_amount DECIMAL(12,2)`, `actual_amount DECIMAL(12,2)` nullable, expense status `planned`/`paid`, `incurred_at`, `is_public`).
  6. `donations` — Opaque `reference_code` (unique), `submitted_amount DECIMAL(12,2)`, `verified_amount DECIMAL(12,2)` nullable, `currency`, `status`, optional `donor_name`, `donor_email`, `donor_message`, `is_anonymous`, `public_display_consent`, `verified_by`, `verified_at`, `rejected_at`, `rejection_reason`, `refunded_at`, `refund_reason`, timestamps.
  7. `payment_submissions` — `donation_id`, `payment_method_id` (nullable on method removal) + immutable method snapshot (`method_name`, `method_type`), `donor_reference_number`, `receipt_disk`, `receipt_path`, `receipt_mime_type`, `receipt_size_bytes`, `receipt_original_ext`, `owner_notes`, `submitted_at`, timestamps.
  8. `audit_logs` — `actor_id` (nullable), `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), `reason`, `ip_address`, `user_agent`, `created_at`.
- **Phase 2 Readiness:** Cleanly extensible to add `campaign_updates`, `notifications`, and donor message moderation flags without destructive migrations.

---

## Verified Local Development Environment Baseline

Verified on `2026-12-03`:
- **OS:** Windows
- **Git:** `2.53.0.windows.2`
- **PHP:** `8.5.13` (`C:\xampp\php\php.exe`) with `bcmath`, `fileinfo`, `exif`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite` enabled (`gd` currently disabled — receipt validation does not depend on `gd`)
- **Composer:** `2.9.5`
- **Node.js / npm:** `v25.8.0` / `11.11.0`
- **MySQL:** XAMPP binaries present at `C:\xampp\mysql\bin\mysql.exe` and `mysqld.exe` (not on system `PATH`)

---

## Assumptions & Open Items Prior to Production Launch

1. **Production hosting provider & domain name** are not yet finalized (designed for same-root-domain Sanctum cookie auth; revisit ADR-006 if split-domain hosting is chosen later).
2. **Real personal content & receiving accounts** (graduation story, itemized expenses, real GCash/Maya/bank account details & QR codes) must be supplied and entered privately by the owner via `/admin`; no real account credentials or fabricated content will be committed to source control.
3. **Production transactional mail provider** (e.g., Resend, Brevo, Postmark, or SMTP) to be chosen before launch.
4. **Legal & compliance review:** Before public launch, the owner should review applicable Philippine rules (Data Privacy Act RA 10173, Cybercrime Prevention Act RA 10175, solicitation/tax considerations, and GCash/Maya/bank terms of service).
5. **Laravel + PHP 8.5 package compatibility:** Confirm exact Laravel release compatibility with PHP 8.5 during Step 3 scaffolding.
