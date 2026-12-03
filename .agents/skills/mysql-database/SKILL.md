---
name: mysql-database
description: Design and maintain relational MySQL data structures for donations, payments, expenses, settings, and auditability.
---

# MySQL Database Skill

## Data principles

- Use MySQL relational constraints and migrations.
- Use `DECIMAL(12,2)` for PHP amounts; never use floating-point for money.
- Use foreign keys, indexes, timestamps, and explicit nullability.
- Store currency code (initially PHP) where future multi-currency ambiguity could arise; do not imply multi-currency is currently supported.
- Store dates in a consistent timezone strategy; display in Asia/Manila.
- Avoid storing unnecessary personal data.

## Suggested entities

- `users`: private owner/admin account.
- `site_settings`: site identity, target, story settings, public contact information.
- `expense_categories`
- `fundraising_expenses`
- `donations`
- `payment_methods`
- `payment_submissions`
- `donation_receipts`
- `campaign_updates`
- `donor_messages`
- `notifications`
- `audit_logs`

Avoid duplicating payment state across tables without a clear source of truth.

## Donation fields (conceptual)

- public-safe reference / opaque identifier
- donor name (nullable)
- donor email (nullable)
- anonymous flag
- public display consent flag
- amount DECIMAL(12,2)
- currency
- status
- optional donor message
- timestamps

## Payment submission / receipt fields

- donation foreign key
- payment method foreign key or stable method snapshot
- donor-supplied reference number
- submitted timestamp
- verification status / review metadata
- private receipt file reference
- rejection reason / owner notes where appropriate

## Integrity

- Use transactions for verification and refund state changes.
- Add uniqueness/idempotency protections where applicable.
- Keep an audit record of who changed status, when, and why.
- Do not physically delete verified donation/payment history.
- Protect against duplicate reference submissions with a policy that accounts for provider-specific reference behavior; do not assume references are globally unique across all payment channels.
- Add indexes for status, created date, verified date, and foreign keys.

## Migrations

- Never run destructive migrations against production without explicit approval and verified backup.
- Do not use `migrate:fresh` or truncate real data as a convenience.
- Test migrations against a disposable database.
- Document rollback limitations for financial/audit schema changes.
