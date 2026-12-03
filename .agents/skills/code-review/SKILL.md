---
name: code-review
description: Review code changes for correctness, security, privacy, financial integrity, maintainability, and project-scope compliance.
---

# Code Review Skill

## Review order

1. Critical security vulnerabilities.
2. Financial integrity defects and incorrect donation totals.
3. Authorization/privacy leaks.
4. Data loss, migration, and auditability risks.
5. Functional correctness and edge cases.
6. Accessibility and UI/UX regressions.
7. Maintainability, duplication, and performance.

## Mandatory review questions

- Does the change preserve the single-owner personal solicitation model?
- Is any public admin registration or donor account feature being added without approval?
- Can a client mark a donation verified?
- Can a pending/processing/rejected donation affect the public total?
- Can the same donation be verified or counted more than once?
- Are monetary values stored/calculated as decimals?
- Are private donor data and receipts exposed?
- Are uploads validated and privately stored?
- Are admin actions authorized and audited?
- Does UI work follow the official UI UX Pro Max skill?
- Does the frontend remain independently runnable?
- Are tests and docs updated?

## Review output

For each finding provide:
- Severity: Critical / High / Medium / Low
- File and relevant location
- Concrete failure scenario
- Impact
- Recommended fix

Do not approve based only on a successful build. Clearly identify untested areas.
