---
name: project-requirements
description: Authoritative product scope, user journeys, requirements, and acceptance criteria for My Graduation Journey personal solicitation website.
---

# Project Requirements Skill

## Product definition

My Graduation Journey is a single-owner personal solicitation website to help collect voluntary contributions for graduation-related expenses. It is not a general crowdfunding service.

## Goals

- Explain the owner's graduation journey and purpose transparently.
- Show a PHP 30,000 fundraising target and verified amount raised.
- Explain the intended expense categories.
- Let visitors submit donations using GCash, Maya, or bank transfer instructions.
- Let the owner manually verify incoming transfers.
- Publish updates and thank-you messages without exposing private donor data.

## Actors

### Public visitor / donor
- View landing page, story, purpose, target, progress, expense breakdown, updates, policies, and contact details.
- Submit a donation without creating an account.
- Choose whether their name may be displayed publicly.
- Optionally submit contact details and a message.
- Select a payment method and submit reference details/proof.
- See a submission acknowledgement; this must not imply that funds are already verified.

### Owner/admin
- Sign in through a private login.
- Review donation submissions.
- Compare submitted payment evidence with the actual receiving account.
- Verify or reject submissions with a reason.
- Manage goal, expenses, updates, payment instructions, donor messages, and reports.
- Review audit logs and account settings.

## Public pages

- Home / landing page
- My Story / solicitation letter
- Fundraising overview and progress
- Expense breakdown
- Donate
- Updates
- Optional donor wall, showing only donors who explicitly consent
- Contact
- Privacy Policy
- Donation / Refund Policy
- Thank-you / submission confirmation

## Admin modules

- Dashboard
- Donation submissions and verification queue
- Donation details and receipt review
- Expenses and expense categories
- Fundraising settings
- Payment method instructions and QR assets
- Campaign updates
- Donor messages
- Reports / exports
- Notifications
- Profile and password settings
- Audit logs

## Donation workflow

1. Visitor reads the story and donation information.
2. Visitor chooses an amount and provides optional name, email, message, and public-display consent.
3. Visitor selects GCash, Maya, or bank transfer.
4. Server creates a pending donation/payment submission and provides configured transfer instructions.
5. Donor transfers funds outside the website.
6. Donor submits reference number and proof of payment.
7. Owner independently checks the receiving account.
8. Owner verifies or rejects the submission.
9. Only verified donations affect the public fundraising total.
10. If contact details were provided, send an accurate status notification.

## Donation states

Use a documented state machine. Suggested states:
- `pending`: donation intent created; no proof submitted yet.
- `processing`: payment details/proof submitted and awaiting owner review.
- `verified`: owner confirms funds were received.
- `rejected`: owner rejects the submission.
- `refunded`: previously verified funds were returned; retain the original financial history.

Do not allow arbitrary state changes from the public API. Prevent duplicate verification and log all transitions.

## Acceptance criteria

- No public admin registration exists.
- Donors can submit without accounts.
- Anonymous donations are supported.
- Public donor wall excludes non-consenting donors.
- Pending and processing donations do not count as raised funds.
- Only verified donations count.
- Invalid or oversized uploads are rejected.
- Admin-only routes reject unauthenticated and unauthorized requests.
- Website explains what funds are for and how collection is handled.
- Policies and privacy disclosures are visible before submission.
