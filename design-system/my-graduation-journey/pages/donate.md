# Page Override — Public Donate & Proof Submission (`/donate`, `/donate/confirmed`)

Inherits all colors, typography, and accessibility rules from [MASTER.md](../MASTER.md). Applies UI UX Pro Max's donation conversion + trust layout (`density: 4/10`, `variance: 2/10`) tailored to ADR-003 (Single-Step Atomic Submission).

---

## 1. Layout & Responsive Flow

- **Desktop (`>= 1024px`):** Clean 2-column grid (`grid-cols-1 lg:grid-cols-12 gap-8`):
  - **Left column (`lg:col-span-5`, sticky `top-24`):** Step 1 — Transfer Instructions Panel (channel tabs/radio cards for GCash, Maya, Bank Transfer; account name, monospace account number with one-tap **Copy** button and live confirmation `"Copied"`, optional QR image with zoom modal, and concise manual-transfer steps).
  - **Right column (`lg:col-span-7`):** Step 2 — Submit Proof Form Card (amount quick-picks + custom PHP decimal input, selected channel summary, donor reference number, receipt upload dropzone/file input for `JPG/PNG/WebP/PDF <= 5 MB`, optional donor details & consent section, policy notice, submit button).
- **Mobile (`375px`–`1023px`):** Single-column vertical progression — **Choose Channel & Transfer** first, immediately followed by **Submit Payment Proof** below it so donors can switch to GCash/Maya/bank app, take a screenshot, and return without losing context.

## 2. Trust, Transparency & Wording Rules

- Display a calm info banner explaining the manual verification process before the form:
  - *"Transfers are made directly in your GCash, Maya, or banking app. After submitting your reference number and receipt, your contribution is recorded as **Awaiting Verification** and added to the fundraising total once confirmed against the receiving account."*
- Display visible links to **Privacy Policy** and **Donation & Refund Policy** directly above the submit button.
- Include the hidden anti-spam honeypot field (`aria-hidden="true"`, `tabindex="-1"`, positioned off-screen cleanly with `autocomplete="off"`).
- **Consent defaults:**
  - `Donate anonymously` / `Show my name on the public Supporters list` — public-display consent MUST default to **unchecked (`false`)** with plain-English helper text (*"Your email, reference number, and receipt are never shown publicly."*).

## 3. Receipt Upload & Form Resilience

- Show explicit file constraints near the upload input: *"JPG, PNG, WebP, or PDF up to 5 MB"*.
- Display selected filename, file size, image preview (or PDF badge), and a **Remove / Replace** button (`>= 44×44px`).
- On validation (`422`), rate limit (`429`), or network errors:
  - Focus a top **Error Summary** (`role="alert" tabindex="-1"`) linking to each invalid field.
  - **Preserve all entered form values** so donors never have to retype their reference number or message.
  - Disable submit button with spinner and `"Submitting proof…"` label while in flight to prevent accidental double-submission.

## 4. Confirmation Screen (`/donate/confirmed`)

- Use the `--color-status-processing-bg` / `--color-status-processing-fg` badge with clock icon and exact label: **`Awaiting Verification`** (never *"Payment Successful"* or *"Verified"*).
- Highlight the opaque confirmation reference code (e.g., `MGJ-XXXX-XXXX`) in `--font-mono` with a **Copy Reference Code** button so the donor can save it for follow-up.
- Summarize submitted amount (PHP), payment channel, and clear next-step expectation (e.g., optional email confirmation if an email was provided).
