# Donation Workflow & State Machine — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Manual Transfer & Atomic Proof Flow (ADR-003)

My Graduation Journey uses a **manual transfer + owner verification** workflow (not an automatic payment gateway):

1. **Public visitor** opens `/donate` (no account required) and views active GCash, Maya, or bank transfer details configured by the owner.
2. **Donor** sends funds externally in their own banking or e-wallet app and saves the screenshot or bank PDF receipt.
3. **Donor** submits one atomic form (`POST /api/public/donations`) containing PHP amount, selected channel, transfer reference number, receipt file (`JPG/PNG/WebP/PDF <= 5 MB`), and optional name, email, message, and public-display consent (defaults to **off**).
4. **Backend** validates actual file magic bytes, stores the receipt under a random UUID on the private `receipts` disk, creates the `Donation` in status **`processing`** (`verified_amount = null`), and creates the `PaymentSubmission` with an immutable channel snapshot.
5. **Donor** sees `/donate/confirmed` with status **`Awaiting Verification`** and an opaque confirmation code (`MGJ-XXXX-XXXX`). If an email was provided, a fault-isolated acknowledgement email is sent; the owner also receives a new-submission alert email.
6. **Owner** signs into `/admin/donations`, inspects the private receipt via authenticated streaming, and independently checks the actual GCash, Maya, or bank receiving account.
7. **Owner** confirms verification (with optional audited amount reconciliation) or rejects with a required reason.
8. **Only `verified` donations** count toward public fundraising progress and (if explicitly consented and non-anonymous) appear on the public Supporters list.

## 2. State Machine (`App\Enums\DonationStatus`)

```mermaid
stateDiagram-v2
    [*] --> processing: Public atomic submission
    processing --> verified: Owner confirms funds received
    processing --> rejected: Owner rejects (reason required)
    verified --> refunded: Owner records full refund (reason required)
    rejected --> [*]
    refunded --> [*]
```

| State | Counts Toward Public Total? | Allowed Outgoing Transitions | Notes |
| :--- | :--- | :--- | :--- |
| `pending` | **No** | `processing`, `rejected` | Reserved in enum/schema for future flows; Phase 1 atomic submissions start in `processing`. |
| `processing` | **No** | `verified`, `rejected` | Donor wording: **Awaiting Verification**. |
| `verified` | **Yes** (`verified_amount`) | `refunded` | Cannot be verified a second time (`409 Conflict`). |
| `rejected` | **No** | None (terminal) | Requires `rejection_reason`; preserved for audit history. |
| `refunded` | **No** (deducted from net) | None (terminal) | Full-only refund (Phase 1); original `verified_amount` preserved for gross vs. net reporting. |

## 3. Financial Calculations & Reconciliation

- **Public & Admin Net Total:** `total_raised = SUM(verified_amount WHERE status = 'verified')`
- **Admin Gross Verified:** `verified_gross_total = verified_net_raised + refunded_total`
- **Remaining Goal:** `MAX(0.00, goal_amount - total_raised)`
- **Progress Percent:** `goal_amount > 0 ? MIN(100, (total_raised / goal_amount) * 100) : 0`
- **Amount Mismatch Reconciliation:** If the actual transfer received differs from `submitted_amount`, the owner enters the exact received PHP value in `verified_amount` and **must** supply a reconciliation note (`owner_notes`). The transition logs `donation.verified_reconciled` in `audit_logs` with before/after values.
- **Concurrency & Idempotency:** All state transitions lock the `donations` row with `SELECT ... FOR UPDATE` inside a DB transaction so concurrent or repeated verify clicks never double-count.
