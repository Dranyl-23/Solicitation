# Page Override — Private Owner Admin Dashboard & Verification Queue (`/admin/*`)

Inherits the unified semantic color palette and typography from [MASTER.md](../MASTER.md) (no separate dark-tech palette; keeps visual trust and zero parallel token systems) while applying UI UX Pro Max's operational dashboard spacing (`density: 8/10`) for efficient donation verification and financial review.

---

## 1. Operational Density Override

Override spacing inside `.admin-shell` to keep financial tables, filters, and verification panels scannable without cramping tap targets:
- Card padding: `16px`–`20px` (vs. `24px`–`32px` on public editorial pages)
- Section gaps: `16px`–`24px`
- Table rows: minimum height `48px` with `tabular-nums` alignment for all PHP amounts and timestamps (`Asia/Manila`).
- All action buttons, filter pills, and close icons still enforce `>= 44×44px` minimum touch targets on mobile/tablet (`>= 36px` height only on desktop inline table controls with generous horizontal padding).

## 2. Admin Shell & Navigation

- **Desktop (`>= 1024px`):** Fixed left sidebar (`240px`, Deep Navy `--color-primary` `#172B45` with `#FFFFFF` labels and `--color-brand-gold` `#C6A76A` active accent bar — verified `6.22:1` AA on navy!) + light Warm Ivory (`#F7F5F0`) workspace canvas with crisp White (`#FFFFFF`) operational cards.
- **Mobile (`< 1024px`):** Slide-over navigation drawer with backdrop, focus trap, Escape-to-close, and labeled hamburger toggle.
- **Phase 1 Sidebar Sections (focused, uncluttered):**
  1. Dashboard
  2. Donations & Verification Queue (with live `processing` count badge — announced cleanly via `aria-label`, never flashing)
  3. Expenses & Categories
  4. Payment Methods
  5. Site & Fundraising Settings
  6. Audit Logs
  7. Profile & Password + Sign Out

## 3. Financial Summary Cards (Dashboard)

Separate financial figures unambiguously per `donation-financial-integrity/SKILL.md`:
1. **Verified Net Raised** (progress toward configured goal, `verified` status only)
2. **Awaiting Verification** (`processing` count + submitted PHP subtotal — explicitly labeled *"Not yet counted in public total"*)
3. **Refunded / Rejected** (count + PHP total separated from net)
4. **Expenses Recorded** (planned total vs. actual paid total)

Label every figure clearly with its exact calculation basis and last-refreshed state (no fake "real-time live" tickers).

## 4. Donation Verification & Receipt Review Screen

- **Split Review Layout (`lg:grid-cols-12`):**
  - **Left (`lg:col-span-6`):** Authenticated private receipt preview (inline image zoom/pan controls or embedded/downloadable PDF preview fetched via authorized backend stream — never exposes raw storage paths).
  - **Right (`lg:col-span-6`):** Donor submission metadata (opaque reference code, channel snapshot, donor-entered reference number, submitted PHP amount, optional donor info, consent flag) + **Owner Decision Panel**:
    - **Verify Action:** Editable `verified_amount` input pre-filled with `submitted_amount` (highlights clearly if owner adjusts it to reconcile a mismatch, requiring a brief audit note when changed) + optional internal owner notes.
    - **Reject Action:** Requires a non-empty `rejection_reason`.
    - **Refund Action (only visible on `verified` donations):** Requires a mandatory `refund_reason` and an explicit confirmation modal stating that the full amount will be removed from the public net total while preserving audit history.
- **Safety Controls:**
  - Irreversible/state-changing actions (Verify, Reject, Refund, Delete unused expense/method) require explicit confirmation UI and disable controls during submission (`aria-busy="true"`) to prevent duplicate requests.
  - Display clear empty states (e.g., *"All caught up — no donations awaiting verification"*) and actionable error states if a receipt fails to load or a concurrency conflict (`409 Conflict`) occurs.
