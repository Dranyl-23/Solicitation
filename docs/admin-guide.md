# Owner Administration Guide — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

---

## 1. Provisioning or Resetting Your Sole Owner Account

There is no public registration page. Create or rotate your private owner account strictly from the server terminal:

```bash
cd backend
php artisan app:provision-owner
```

To reset your password or update your email from the terminal later:
```bash
php artisan app:provision-owner --reset
```
*(Passwords must be at least 12 characters; the command enforces a hard limit of 1 user account.)*

## 2. Daily Verification Workflow

1. Sign in at `/admin/login`.
2. Review **Owner Dashboard** (`/admin`) for the count and PHP subtotal of submissions in **Awaiting Verification** (explicitly excluded from the public total until verified).
3. Open **Verification Queue** (`/admin/donations`), filter by **Awaiting Verification**, and click **Open Review** on a submission.
4. **Check Duplicate Warnings:** If a yellow banner warns that another submission on the same channel shares the transfer reference number, inspect both records carefully.
5. **Independently Verify Funds:** Treat the uploaded receipt image/PDF strictly as evidence. Open your actual **GCash, Maya, or bank app/statement** and confirm:
   - The funds actually arrived in your account.
   - The reference number matches.
   - The exact PHP amount credited matches.
6. **Take Action:**
   - **Exact Match:** Leave **Actual PHP Amount Received** equal to the submitted amount, optionally add an internal verification note, click **Verify & Count Toward Total**, and confirm in the modal.
   - **Amount Mismatch (Reconciliation):** Edit **Actual PHP Amount Received** to the true amount credited, write a clear explanation in **Owner Verification Notes** (required whenever the amount differs), and confirm. Logged as `donation.verified_reconciled`.
   - **Invalid / Unmatched Proof:** Enter a clear **Rejection Reason** (e.g., *"No matching transfer found in receiving account"*) and confirm **Reject Submission**. Rejected donations never count toward the public total and cannot be verified later.
7. **Full Refunds (Verified Donations Only):** If you return a previously verified contribution in full, open the verified donation, enter a mandatory **Refund Reason**, and confirm **Record Full Refund**. The amount is immediately removed from the public net total while preserving gross/refund separation and immutable audit history.

## 3. Managing Site Content, Expenses & Payment Channels

- **Site & Fundraising Settings (`/admin/settings`):** Update your PHP fundraising goal (starts at PHP 30,000), personal graduation story (English or Taglish), optional portrait, contact email, and custom Privacy / Donation policies.
- **Payment Methods (`/admin/payment-methods`):** Add, toggle active/inactive, or update GCash, Maya, and bank details and QR images (see [payment-setup.md](./payment-setup.md)).
- **Expenses (`/admin/expenses`):** Create categories first, then add planned vs. actual paid items. Marking an expense **Paid** requires entering its **Actual Paid Amount**. Toggle **Show publicly on landing page** per item.
- **Audit Logs (`/admin/audit-logs`):** Review the append-only history of logins, verifications, reconciliations, rejections, refunds, and configuration changes (timestamps in `Asia/Manila` PHT).
- **Profile & Password (`/admin/profile`):** Rotate your password periodically (min 12 chars, mixed case + numbers).
