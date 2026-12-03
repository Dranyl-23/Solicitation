---
name: system-architecture
description: Define and maintain the Laravel API, Vue frontend, MySQL architecture and boundaries for My Graduation Journey.
---

# System Architecture Skill

## Target architecture

- `backend/`: Laravel API, domain logic, authentication, validation, storage, jobs, tests.
- `frontend/`: Vue 3 + Vite application, Tailwind CSS, API client, public pages, private admin portal.
- `docs/`: architecture decisions, API contract, data dictionary, deployment and operations.
- Root `AGENTS.md`: single authoritative agent instruction file.

## Boundaries

- Frontend is a separate application and must run from `frontend/`.
- Backend owns validation, authorization, donation state transitions, and all financial calculations.
- Frontend must never be trusted to assert that a payment is successful or verified.
- Public endpoints expose only intentionally public fields.
- Admin endpoints require Sanctum authentication and authorization.
- Uploaded receipts must be stored privately and served only through authorized access.

## Suggested backend domains

- Identity / Admin
- Public Site Content
- Fundraising Settings
- Donation Intake
- Payment Submissions
- Payment Method Instructions
- Donation Verification
- Expenses
- Updates
- Donor Messages
- Reporting
- Notifications
- Audit Logging

## Suggested data model

Tables may include:
- `users`
- `site_settings`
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

Avoid overengineering. Add tables only when they support a defined requirement. Use foreign keys, indexes, timestamps, and appropriate deletion behavior. Financial and audit records must remain traceable.

## API conventions

- Version or namespace endpoints consistently.
- Use resource-oriented routes.
- Validate requests with Laravel Form Requests.
- Return consistent JSON envelopes and appropriate HTTP status codes.
- Paginate admin lists.
- Use policies/middleware for authorization.
- Keep public serializers separate from admin serializers.
- Do not expose internal storage paths, secrets, or private receipt URLs.

## Architectural change process

1. Inspect the current repository.
2. Describe existing architecture and gaps.
3. Propose a migration plan with risks.
4. Obtain owner approval for destructive or major changes.
5. Implement in small, testable increments.
6. Update diagrams, API documentation, and tests.
