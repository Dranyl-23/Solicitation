# System Architecture — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03
- **Status:** Implemented for Phase 1; Phase 2 enhancements noted explicitly as planned.

---

## 1. High-Level Components

```mermaid
flowchart LR
    Visitor["Public Visitor / Donor\n(Browser, No Account)"] -->|HTTPS / JSON & Multipart| Frontend["Vue 3 + TS + Vite SPA\n(frontend/)"]
    Owner["Sole Owner / Admin\n(Private Login at /admin)"] -->|HTTPS / Sanctum Cookie + CSRF| Frontend
    Frontend -->|/api/* & /sanctum/*| Backend["Laravel 13 REST API\n(backend/)"]
    Backend -->|PDO / Transactions / Row Locks| DB["MySQL / MariaDB\n(8 Phase 1 Tables)"]
    Backend -->|Private Disk: serve=false| Receipts["Private Receipt Storage\n(storage/app/private/receipts)"]
    Backend -->|Public Symlink| PublicAssets["Public QR & Portrait Assets\n(storage/app/public)"]
    Backend -->|Sync Mailables (Fault-Isolated)| Mail["Mail Transport\n(log locally / SMTP in prod)"]
```

## 2. Repository Structure & Separation of Concerns

| Directory | Responsibility | Independent Run Command |
| :--- | :--- | :--- |
| `backend/` | Laravel 13 REST API, Sanctum SPA auth, validation, financial calculations (`bcmath`), private receipt storage, audit logging, CLI owner provisioning, PHPUnit suite | `cd backend && php artisan serve` |
| `frontend/` | Standalone Vue 3 + TypeScript + Vite + Tailwind CSS v4 + Pinia + Vue Router SPA; public pages and private `/admin` portal; Vitest suite | `cd frontend && npm install && npm run dev` |
| `design-system/` | Official **UI UX Pro Max** `MASTER.md`, W3C DTCG `tokens.json`, `tokens.css`, and page overrides (`donate.md`, `admin-dashboard.md`) | — |
| `docs/` | Architecture decisions, schema, API contract, workflows, security, deployment, testing, and operations guides | — |
| `.agents/skills/` | Project-specific engineering guardrails and domain skills | — |

## 3. Trust Boundaries

1. **Client vs. Server Financial Authority:**
   - The Vue SPA never computes authoritative totals and never marks a donation as verified.
   - Public `POST /api/public/donations` ignores any client-supplied `status` or `verified_amount` and unconditionally initializes submissions as `processing`.
   - `FundraisingProgressService` and `FinancialReportService` calculate all sums server-side using `DECIMAL(12,2)` columns and PHP `bcmath`.
2. **Public vs. Private Data Serializers:**
   - Public endpoints use dedicated allowlist resources (`PublicSiteSettingResource`, `PublicPaymentMethodResource`, `PublicExpenseResource`, `PublicSupporterResource`, `PublicDonationConfirmationResource`).
   - Private donor emails, messages, transfer reference numbers, review notes, and receipt metadata are returned exclusively by `/api/admin/*` resources behind `auth:sanctum` + `EnsureOwner`.
3. **Public Assets vs. Private Receipts:**
   - Owner-uploaded QR codes and optional portrait photos live on Laravel's `public` disk (`public/storage -> storage/app/public`).
   - Donor receipts live on the dedicated `receipts` disk (`storage/app/private/receipts`) with `'serve' => false` outside the web root, served only via authenticated `GET /api/admin/donations/{donation}/receipt` with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
4. **Single-Owner Authentication Boundary:**
   - Zero public registration routes exist in backend or frontend.
   - Sole owner creation/reset is CLI-only (`php artisan app:provision-owner`, enforcing max 1 row in `users`).
   - All `/api/admin/*` and authenticated `/api/auth/*` routes enforce both `auth:sanctum` and `App\Http\Middleware\EnsureOwner`.

## 4. Deployment Model

- **Local Development:** Vite dev server (`http://localhost:5173`) proxies `/api` and `/sanctum` to Laravel (`http://127.0.0.1:8000`) so Sanctum SPA cookies remain same-origin without third-party cookie blockers.
- **Target Production Topology (ADR-006):** Same-root-domain deployment (e.g., `yourdomain.com` serving built `frontend/dist/` + `api.yourdomain.com` or `/api` reverse proxy to Laravel) with HTTPS, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and narrow `CORS_ALLOWED_ORIGINS` / `SANCTUM_STATEFUL_DOMAINS`.

## 5. Planned Phase 2 Extensions (Not Yet Implemented)

- Campaign Updates (`campaign_updates` table & public/admin CRUD)
- Donor message public moderation workflow
- CSV / PDF report exports
- Asynchronous email queue worker
- Optional TOTP two-factor authentication
