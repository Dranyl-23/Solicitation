---
name: quality-assurance
description: Validate functionality, security, accessibility, responsive behavior, financial correctness, and release readiness.
---

# Quality Assurance Skill

## Test layers

- Unit tests for calculations, validation, state transitions, and authorization helpers.
- Feature/API tests for public donation submission and admin operations.
- Database tests for constraints, transactions, and duplicate prevention.
- Frontend component and interaction tests where configured.
- End-to-end tests for critical donor and owner journeys.
- Manual responsive and accessibility checks.

## Critical scenarios

1. Visitor can view public content without logging in.
2. Visitor can submit a donation without an account.
3. Public visitor cannot access admin endpoints.
4. Public visitor cannot create an admin account.
5. Receipt upload rejects invalid, oversized, or executable files.
6. Receipt is not publicly accessible.
7. Pending donation does not increase total raised.
8. Processing donation does not increase total raised.
9. Verified donation increases total exactly once.
10. Rejected donation does not increase total.
11. Refunded donation is reflected according to the documented net-total rule.
12. Repeated verification does not double-count.
13. Donor wall shows only consented records.
14. Admin actions are recorded in audit logs.
15. Goal/progress calculations handle zero, over-goal, and decimal values.
16. Mobile donation flow remains usable.

## UI/UX validation

Use the official UI UX Pro Max skill and project integration skill. Check:
- responsive layout at mobile, tablet, laptop, desktop widths
- keyboard navigation and visible focus
- color contrast
- form labels and error messaging
- loading, empty, success, and failure states
- reduced-motion behavior
- long names/messages and small-screen payment instructions

## Release evidence

Report actual commands and outcomes. Separate passed, failed, skipped, and not-run checks. Never invent screenshots, browser checks, or test results.
