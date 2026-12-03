---
name: donation-financial-integrity
description: Protect donation totals, verification workflow, expense records, reporting, and financial auditability.
---

# Donation & Financial Integrity Skill

## Source of truth

The backend database is the source of truth for donation status and fundraising totals.

Only donations with status `verified` contribute to the amount raised.

## Core calculations

- `total_raised = SUM(amount WHERE status = verified)`
- `remaining_goal = MAX(0, goal - total_raised)`
- `progress_percent = MIN(100, total_raised / goal * 100)`

Use decimal-safe arithmetic and database `DECIMAL(12,2)`. Handle a zero or invalid goal safely. Do not calculate financial totals from frontend values.

## Verification controls

- Require authenticated owner/admin.
- Require an explicit verify action.
- Record verifier, timestamp, and relevant payment submission.
- Use a database transaction.
- Prevent double verification.
- Preserve rejection reason.
- Log status changes.
- Reconcile submitted amount and actual amount received.
- Do not allow the public donor to change status.

## Refunds and corrections

- Never erase original verified financial history.
- Record refunds as explicit linked financial events or a documented refund state with immutable audit history.
- Define how refunded amounts affect net raised totals and reports.
- Require a reason and owner action for corrections.
- Avoid silent edits to amount after verification; use a traceable adjustment process.

## Expense transparency

- Record expense title/category, amount, date, description, and optional supporting document.
- Distinguish planned expenses from actual expenses.
- Do not claim an expense was paid without evidence/owner confirmation.
- Make public expense disclosure configurable and avoid publishing sensitive supporting documents.

## Reports

Separate:
- Pending amount
- Processing amount
- Verified gross donations
- Refunds
- Net received
- Expenses recorded
- Remaining goal

Define each metric clearly. Exported reports must use server-side filtered data and must not expose private donor information by default.
