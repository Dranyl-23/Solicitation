# Agent Instructions — My Graduation Journey

## Mission

Build, maintain, test, and secure **My Graduation Journey**, a personal online solicitation website for one owner's graduation expenses. This is not a multi-user crowdfunding platform.

## Mandatory skill loading

Before doing work, read the relevant files in `.agents/skills/`.

For every task that creates, redesigns, reviews, or modifies an interface:

1. Load and follow the **official UI UX Pro Max** skill installed from `https://github.com/nextlevelbuilder/ui-ux-pro-max-skill`.
2. Read `.agents/skills/ui-ux-integration/SKILL.md`.
3. Use UI UX Pro Max's design-system generation, searchable design references, stack-specific guidance, and pre-delivery UX checks.
4. If the official skill is missing or not discoverable, stop UI implementation and report the missing prerequisite. Do not silently substitute a generic design.
5. Do not create a competing UI/UX system or duplicate the official skill's datasets/scripts.

The official UI UX Pro Max skill is the authoritative design intelligence. This file supplies project-specific constraints and brand direction.

## Non-negotiable project scope

- One owner/admin account only.
- Public visitors can read the website and submit donations without registering.
- No donor accounts, student accounts, campaign organizer accounts, multi-tenant marketplace, campaign approval workflow, or payout marketplace.
- Admin account creation is private and controlled by the owner/deployment process. Never expose public admin registration.
- Fundraising goal starts at PHP 30,000 and is configurable by the owner.
- GCash, Maya, and bank transfer are supported initially through manually configured instructions and receipt submission.
- A receipt image is evidence, not proof of payment.
- Only owner-verified donations count toward public progress and financial totals.
- Do not claim payment gateway integration exists unless a real provider integration has been implemented, configured, and tested.

## Architecture

- Backend: Laravel REST API.
- Frontend: Vue 3 + Vite + Tailwind CSS.
- Database: MySQL.
- Authentication: Laravel Sanctum for the private owner/admin.
- Frontend must be independently runnable:
  `cd frontend && npm install && npm run dev`
- Keep frontend code in `frontend/`; do not place the whole frontend in Laravel `resources/js`.
- Use environment variables for secrets. Never commit credentials, private keys, live payment credentials, or production `.env` files.

## Brand direction

Starting palette:
- Warm ivory: `#F7F5F0`
- Deep navy: `#172B45`
- Muted gold: `#C6A76A`
- White: `#FFFFFF`

Desired feel: minimalist, elegant, sincere, trustworthy, calm, and professional. The palette is a starting point; UI UX Pro Max may refine tokens while preserving the established identity and rationale.

## Engineering rules

- Inspect before editing. Preserve working behavior unless a change is requested.
- Explain risks before destructive migrations, data resets, or major architecture changes.
- Validate all input server-side.
- Enforce authorization on every private endpoint.
- Calculate financial values server-side using decimal arithmetic / database DECIMAL columns.
- Use transactions and idempotency protections for financial state changes.
- Keep private donor information and uploaded receipts private.
- Maintain audit history for sensitive administrative actions.
- Never fabricate tests, deployment status, payment confirmations, or security claims.
- Add or update tests with every meaningful behavior change.
- Document assumptions and unresolved decisions.

## Required delivery report

At the end of a task, report:
1. What changed.
2. Files/modules affected.
3. Tests and commands actually run, with results.
4. Security/privacy/financial implications.
5. Known limitations and next actions.
