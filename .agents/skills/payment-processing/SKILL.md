---
name: payment-processing
description: Implement safe manual GCash, Maya, and bank-transfer instructions and payment evidence submission for My Graduation Journey.
---

# Payment Processing Skill

## Initial payment model

The initial implementation is manual transfer plus owner verification. It is not an automatic payment gateway.

Supported methods requested:
- GCash
- Maya
- Bank transfer

The owner configures the actual receiving account details and optional QR image in the private admin area. Do not invent account names, account numbers, QR codes, merchant credentials, or provider availability.

## Donor flow

1. Create donation intent.
2. Select configured payment method.
3. Display current payment instructions.
4. Donor transfers funds externally.
5. Donor submits reference number and receipt evidence.
6. Mark submission `processing`.
7. Owner checks actual funds in the receiving account.
8. Owner verifies or rejects.

## Receipt handling

- Treat screenshots as evidence only.
- Never automatically verify based only on image content, OCR, or donor claims.
- Validate file size, MIME type, extension, and actual file content.
- Generate random storage names.
- Store files on a private disk outside the public web root.
- Serve files only after authorization.
- Do not trust client filenames.
- Do not allow executable file types.
- Define retention and deletion rules consistent with financial and privacy obligations.

## Future gateway integrations

If a real payment gateway is added later:
- Confirm the owner is eligible for the merchant account and payment method.
- Use provider-hosted checkout/tokenization where appropriate.
- Verify signed webhooks server-side.
- Make webhook processing idempotent.
- Reconcile provider transaction identifiers.
- Never trust a browser redirect as proof of payment.
- Do not store card numbers, CVV, or other prohibited payment credentials.

## Donor-facing wording

Clearly distinguish:
- Donation submitted
- Payment proof received
- Awaiting verification
- Payment verified
- Submission rejected

Do not say “payment successful” until the owner or trusted provider confirmation has established that funds were received.
