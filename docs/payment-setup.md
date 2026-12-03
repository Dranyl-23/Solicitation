# Payment Channel Setup Guide — My Graduation Journey

- **Version:** 1.0 (Phase 1 MVP)
- **Date:** 2026-12-03

> **Important:** My Graduation Journey supports **manual** GCash, Maya, and bank transfers only. No automated payment gateway integration is implemented. Never commit real account numbers, personal phone numbers, or live QR codes into source control or documentation.

---

## 1. Prerequisites

1. Sole owner account provisioned via `php artisan app:provision-owner`.
2. Public storage symlink created (`cd backend && php artisan storage:link`) so uploaded QR code images render cleanly on `/donate`.

## 2. Adding GCash, Maya, or Bank Transfer Details

1. Sign in to the private Owner Portal at `/admin/login`.
2. Open **Payment Methods** (`/admin/payment-methods`).
3. Fill out the form for each channel you want to accept:
   - **Display Label:** Clear supporter-facing name (e.g., `GCash`, `Maya`, `BPI Savings`).
   - **Channel Type:** Choose `GCash`, `Maya`, or `Bank Transfer`.
   - **Account Name:** Exact name shown in your receiving app so donors can confirm they are sending to the right person.
   - **Account / Mobile Number:** Your actual receiving number or bank account number.
   - **Bank Name** *(Bank Transfer only)*: Official bank name (e.g., BPI, BDO, UnionBank, LandBank).
   - **Optional QR Code Image:** Upload a clean `JPG`, `PNG`, or `WebP` QR screenshot (max **2 MB**). Saved under a randomized UUID filename on the public disk.
   - **Manual Transfer Instructions:** Brief guidance (e.g., *"Save a screenshot of your confirmation screen with the reference number visible, then submit it in Step 2."*).
   - **Active Toggle:** Check **Active** only after double-checking every digit of the account number and testing your QR image with a second device!
4. Click **Add Payment Method**.

## 3. Updating or Deactivating a Channel

- To temporarily pause a channel without deleting it, click **Edit**, uncheck **Active**, and save. Inactive channels are immediately hidden from `GET /api/public/payment-methods` and blocked by `POST /api/public/donations`.
- To replace a QR code, upload a new image in **Edit** (or check **Remove existing QR image**). The previous QR image file is cleaned up automatically.
- Deleting a channel sets `payment_submissions.payment_method_id` to `NULL` while preserving the immutable `method_name_snapshot` and `method_type_snapshot` on all historical donation records.

## 4. Verification Before Sharing Your Website Link

- Open `/donate` in a private/incognito mobile browser window (`375px` width).
- Confirm the **Copy** button copies the exact receiving number.
- Tap **Enlarge QR Code** and scan with your e-wallet/bank app to verify the recipient name matches before launching.
