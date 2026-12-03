# Database Schema & Data Dictionary — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP — 8 Domain Tables)
- **Date:** 2026-12-03
- **Verified Engine:** MariaDB `10.11.19` / MySQL-compatible relational migrations (`backend/database/migrations/`).
- **Timezone Strategy:** Timestamps stored consistently in UTC (`APP_TIMEZONE=UTC`); displayed in `Asia/Manila` (PHT) across UI and email notifications.
- **Monetary Precision:** All currency values use `DECIMAL(12,2)` with `currency = 'PHP'`. Floating-point columns are forbidden for money.

---

## 1. Entity Relationship Diagram (Phase 1)

```mermaid
erDiagram
    users ||--o{ donations : "verifies / rejects / refunds"
    users ||--o{ audit_logs : "acts on"
    expense_categories ||--o{ fundraising_expenses : "categorizes (restrict delete)"
    donations ||--o{ payment_submissions : "records proof (restrict delete)"
    payment_methods ||--o{ payment_submissions : "referenced by (null on delete)"

    users {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_owner
    }
    site_settings {
        bigint id PK
        string site_title
        decimal goal_amount
        char currency
        longtext story_body
    }
    payment_methods {
        bigint id PK
        string name
        string channel_type
        string account_name
        string account_number
        boolean is_active
    }
    expense_categories {
        bigint id PK
        string name
        string slug UK
    }
    fundraising_expenses {
        bigint id PK
        bigint expense_category_id FK
        string title
        decimal planned_amount
        decimal actual_amount
        string status
        boolean is_public
    }
    donations {
        bigint id PK
        string reference_code UK
        decimal submitted_amount
        decimal verified_amount
        string status
        boolean is_anonymous
        boolean public_display_consent
    }
    payment_submissions {
        bigint id PK
        bigint donation_id FK
        bigint payment_method_id FK
        string method_name_snapshot
        string donor_reference_number
        string receipt_disk
        string receipt_path
    }
    audit_logs {
        bigint id PK
        bigint actor_id FK
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        timestamp created_at
    }
```

## 2. Table Details

### `users` (Single Private Owner)
- Standard Laravel authentication columns plus `is_owner` (`boolean`, default `true`, indexed).
- Application CLI (`php artisan app:provision-owner`) enforces a hard ceiling of 1 user account.

### `site_settings`
- Single-row configuration (`id = 1`, seeded via `SiteSettingsSeeder`).
- Key columns: `site_title` (160), `tagline` (280, nullable), `owner_display_name` (120, nullable), `story_title` (180, nullable), `story_body` (`longText`, nullable), `portrait_path` (255, nullable, `public` disk), `goal_amount` (`DECIMAL(12,2)`, default `30000.00`), `currency` (`CHAR(3)`, default `'PHP'`), `contact_email` (191, nullable), `contact_note` (`text`, nullable), `privacy_policy` (`longText`, nullable), `donation_policy` (`longText`, nullable).

### `payment_methods`
- Owner-configured manual payment channels: `name` (100), `channel_type` (`gcash` | `maya` | `bank_transfer`, indexed), `account_name` (160), `account_number` (100), `bank_name` (120, nullable), `instructions` (`text`, nullable), `qr_image_path` (255, nullable, `public` disk), `is_active` (`boolean`, default `false`, indexed), `sort_order`.

### `expense_categories` & `fundraising_expenses`
- `expense_categories`: `name` (120), `slug` (140, unique), `description` (nullable), `sort_order`.
- `fundraising_expenses`: `expense_category_id` (FK `restrictOnDelete`), `title` (180), `description` (nullable), `planned_amount` (`DECIMAL(12,2)`), `actual_amount` (`DECIMAL(12,2)`, nullable — required by API when `status = 'paid'`), `currency` (`CHAR(3)`, `'PHP'`), `status` (`planned` | `paid`, indexed), `incurred_at` (`date`, nullable), `is_public` (`boolean`, default `true`, indexed), `sort_order`.

### `donations`
- `reference_code` (`VARCHAR(32)`, unique, cryptographically generated `MGJ-XXXX-XXXX`).
- `submitted_amount` (`DECIMAL(12,2)`, donor-entered) and `verified_amount` (`DECIMAL(12,2)`, nullable until verified — owner reconciles actual funds received).
- `status` (`VARCHAR(24)`, default `'processing'`, indexed: `pending`, `processing`, `verified`, `rejected`, `refunded`).
- Optional donor info: `donor_name` (160), `donor_email` (191), `donor_message` (`text`), `is_anonymous` (`boolean`, default `false`), `public_display_consent` (`boolean`, default `false`, indexed).
- Review metadata: `verified_by`/`verified_at`, `rejected_by`/`rejected_at`/`rejection_reason`, `refunded_by`/`refunded_at`/`refund_reason`.
- Indexes: `(status, created_at)` and `donations_public_supporters_idx (status, public_display_consent, is_anonymous, verified_at)`.

### `payment_submissions`
- `donation_id` (FK to `donations`, `restrictOnDelete` — blocks accidental cascade deletion of financial proof).
- `payment_method_id` (nullable FK to `payment_methods`, `nullOnDelete`) paired with immutable `method_name_snapshot` and `method_type_snapshot`.
- `donor_reference_number` (120) with non-unique composite index `payment_submissions_channel_ref_idx (method_type_snapshot, donor_reference_number)` for per-channel duplicate reference warnings without assuming global provider uniqueness.
- Private receipt metadata: `receipt_disk` (default `'receipts'`), `receipt_path` (random UUID relative path), `receipt_mime_type`, `receipt_size_bytes`, `receipt_original_ext`, `owner_notes`, `submitted_at`.

### `audit_logs`
- Immutable append-only table (`created_at` only; no `updated_at`): `actor_id` (nullable FK `users`), `action` (80, indexed), `auditable_type` + `auditable_id` (composite index), `old_values` (`JSON`), `new_values` (`JSON`), `reason`, `ip_address` (45), `user_agent` (500).

## 3. Financial Retention & Safe Migration Rules

- Verified donation and audit history must **never** be hard-deleted (`DELETE` endpoints are omitted on `donations` and `audit_logs`; FK constraints use `restrictOnDelete`).
- Never run `migrate:fresh` or destructive drops against staging/production data. Always verify a backup before schema migrations.
- Rolling back financial or audit migrations after launch is destructive and must not be performed in production; use forward-fix migrations instead.
