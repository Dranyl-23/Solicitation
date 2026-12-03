# My Graduation Journey

A minimalist, transparent **personal online solicitation website** built to collect and manually verify voluntary contributions for one student's graduation expenses.

> **Scope:** Single-owner personal fundraiser (starting goal: **PHP 30,000**, owner-configurable). This is **not** a multi-user crowdfunding marketplace. Public visitors donate without creating accounts; there is **no** public admin registration; receipts are evidence only; and **only owner-verified transfers** count toward the public fundraising total.

---

## Tech Stack & Architecture

- **Backend (`backend/`):** Laravel 13 REST API, MySQL / MariaDB, Laravel Sanctum (SPA cookie + CSRF authentication), PHP `bcmath` decimal math, private receipt storage outside the web root, PHPUnit 12.
- **Frontend (`frontend/`):** Standalone Vue 3 + TypeScript + Vite + Tailwind CSS v4 + Pinia + Vue Router + Heroicons + Vitest.
- **UI/UX Authority:** Official **UI UX Pro Max** design system persisted under [`design-system/my-graduation-journey/`](./design-system/my-graduation-journey/MASTER.md) (`Minimalism & Swiss Style`, `Crimson Pro` + `Atkinson Hyperlegible` + `JetBrains Mono`, WCAG 2.1 AA contrast-verified tokens anchored to Warm Ivory `#F7F5F0`, Deep Navy `#172B45`, Muted Gold `#C6A76A`, and White `#FFFFFF`).

## Prerequisites

- PHP `>= 8.3` with `bcmath`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite` (tested on PHP `8.5.13`)
- Composer `>= 2.x`
- MySQL `8+` or MariaDB `10.11+` (tested on XAMPP MariaDB `10.11.19`)
- Node.js `>= 20` & npm

## Local Setup & Running

### 1. Backend (`backend/`)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_* in backend/.env to point at your local MySQL/MariaDB database
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan app:provision-owner
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Frontend (`frontend/` — Independently Runnable)
```bash
cd frontend
npm install
npm run dev
```
Open `http://localhost:5173`. Vite proxies `/api` and `/sanctum` to `http://127.0.0.1:8000` (configurable via `frontend/.env`).

Production build & preview:
```bash
cd frontend
npm run typecheck
npm run test
npm run build
npm run preview
```

## Verification Commands

- **Backend tests:** `cd backend && php artisan test`
- **Frontend typecheck:** `cd frontend && npm run typecheck`
- **Frontend unit/component tests:** `cd frontend && npm run test`
- **Frontend production build:** `cd frontend && npm run build`

## Documentation

| Document | Contents |
| :--- | :--- |
| [docs/architecture-decisions.md](./docs/architecture-decisions.md) | Locked ADRs (`ADR-001`–`ADR-011`) and Phase 1 vs. Phase 2 scope |
| [docs/architecture.md](./docs/architecture.md) | System diagram, trust boundaries, and deployment topology |
| [docs/database.md](./docs/database.md) | 8-table ERD, `DECIMAL(12,2)` data dictionary, and retention rules |
| [docs/api.md](./docs/api.md) | Complete REST API contract (public, auth, and owner admin endpoints) |
| [docs/donation-workflow.md](./docs/donation-workflow.md) | Manual transfer flow, state machine, reconciliation, and full refunds |
| [docs/payment-setup.md](./docs/payment-setup.md) | Configuring GCash, Maya, bank transfer details, and QR assets |
| [docs/security-privacy.md](./docs/security-privacy.md) | Threat model, private receipt security, consent defaults, PH RA 10173/10175 notes |
| [docs/admin-guide.md](./docs/admin-guide.md) | Owner daily verification operations and CLI provisioning |
| [docs/deployment.md](./docs/deployment.md) | Production env setup, safe migrations, backups, and handover checklist |
| [docs/testing.md](./docs/testing.md) | Automated PHPUnit/Vitest commands, scenarios, and known gaps |
| [design-system/my-graduation-journey/MASTER.md](./design-system/my-graduation-journey/MASTER.md) | UI UX Pro Max master design system, tokens, and accessibility checklist |

## Engineering Skills & Agent Instructions

Workspace agent guidance lives in [AGENTS.md](./AGENTS.md) and `.agents/skills/*/SKILL.md`. All UI work requires the official **UI UX Pro Max** skill (`https://github.com/nextlevelbuilder/ui-ux-pro-max-skill`).
