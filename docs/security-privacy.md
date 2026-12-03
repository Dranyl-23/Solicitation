# Security & Privacy Architecture — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Threat Model & Protected Assets

| Asset | Primary Risks | Implemented Controls |
| :--- | :--- | :--- |
| **Sole Owner Account** | Credential stuffing, unauthorized registration, session fixation | No public registration routes; CLI-only `app:provision-owner` enforcing `users.count <= 1`; `EnsureOwner` middleware on every private route; `5/min` login throttle per email+IP; Bcrypt (`BCRYPT_ROUNDS=12`); session regeneration on login and invalidation on logout; `>= 12`-char mixed-case+number password policy. |
| **Financial Totals & Verification** | Client tampering (`status=verified`), double-counting, silent edits | Server ignores client-supplied status/verified amounts; `DB::transaction` + `lockForUpdate()`; `409 Conflict` on invalid/repeated transitions; `DECIMAL(12,2)` + `bcmath`; reconciliation requires audit note; no `DELETE` endpoint on donations; immutable `audit_logs`. |
| **Private Payment Receipts** | Public exposure, executable uploads (`.php`), spoofed extensions, MIME sniffing | Stored outside public web root (`storage/app/private/receipts`, `serve => false`); randomized UUID filenames; `<= 5 MB` limit; real magic-byte MIME check (`finfo::buffer`), `getimagesize()` / `%PDF-` signature validation, `<?php` rejection; streamed only via authenticated `/api/admin/donations/{id}/receipt` with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`. |
| **Donor Personal Data** | Accidental leakage of email/reference numbers/notes, involuntary public display | Optional donor name, email, and message; `public_display_consent` defaults to `false` and forced off when anonymous/unnamed; public Supporters serializer excludes emails, messages, reference numbers, and receipts; zero `v-html` and zero `localStorage` auth tokens in frontend. |
| **Public Forms & Storage** | Bot upload flooding and spam | IP rate limit (`6/min`, `20/hr` on `POST /api/public/donations`) + hidden `website` honeypot field; failed DB writes automatically clean up uploaded files. |

## 2. Authentication, CSRF & CORS

- **Sanctum SPA Session Cookies:** HTTP-only cookies + `/sanctum/csrf-cookie` + `X-XSRF-TOKEN` header.
- **Unauthenticated API Handling:** `bootstrap/app.php` configures `redirectGuestsTo(fn () => null)` so every unauthenticated API or private receipt request strictly returns HTTP `401 Unauthorized` JSON.
- **CORS:** Strictly env-driven via `CORS_ALLOWED_ORIGINS` (defaults to `FRONTEND_URL`) with `supports_credentials => true`.

## 3. Data Minimization, Retention & Deletion Requests

- **Minimization:** Visitors do not create accounts. Only submitted amount, payment channel, transfer reference number, and receipt evidence are required for verification; donor name, email, and message are optional.
- **Retention Guidance:** Retain verified/refunded donation ledger records and `audit_logs` as required for personal financial accountability. Rejected/spam receipt files and unnecessary personal contact details should be pruned periodically by the owner according to the published Privacy Policy.
- **Donor Data Access/Removal Requests:** If a supporter asks to remove their name from the public Supporters list or redact optional personal notes/email, the owner may unset `public_display_consent` / personal fields while retaining the core anonymized financial ledger record (`reference_code`, verified amount, date, audit log).

## 4. Philippine Compliance Considerations (Pre-Launch Owner Review)

Before public launch, the site owner should review applicable Philippine requirements and obtain professional/official guidance where needed — this software does **not** constitute legal compliance certification:
- **Data Privacy Act of 2012 (RA 10173):** Clear privacy notice before submission, consent-first display, private storage, and data-subject contact channel.
- **Cybercrime Prevention Act of 2012 (RA 10175):** Account security, audit logging, and incident response readiness.
- **Solicitation, Tax & E-Wallet/Bank Terms:** Confirm any applicable local solicitation rules, gift/tax considerations, and GCash/Maya/bank account terms of service for receiving personal contributions.
