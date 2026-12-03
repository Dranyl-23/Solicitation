---
name: laravel-backend
description: Implement secure Laravel REST APIs and business logic for the My Graduation Journey website.
---

# Laravel Backend Skill

## Responsibilities

- Public read endpoints for approved site content, progress, expenses, and updates.
- Public donation intent and payment submission endpoints.
- Private Sanctum-protected owner/admin endpoints.
- Donation verification and rejection workflows.
- Expense and content management.
- Reports, notifications, and audit logs.

## Engineering standards

- Use Form Requests for validation.
- Use API Resources / explicit response DTOs to control exposed fields.
- Use policies and middleware for authorization.
- Use service/domain classes for nontrivial financial and state-transition logic.
- Use database transactions for multi-record financial operations.
- Use queued jobs for email/notification tasks where appropriate.
- Rate-limit public donation and authentication endpoints.
- Use structured logging without sensitive data.
- Return consistent JSON responses and correct status codes.

## Suggested public endpoints

- `GET /api/public/settings`
- `GET /api/public/expenses`
- `GET /api/public/progress`
- `GET /api/public/updates`
- `GET /api/public/donations` — only consented donor-wall fields
- `GET /api/public/payment-methods`
- `POST /api/public/donations`
- `POST /api/public/donations/{donation}/payment`

## Suggested admin endpoints

- `POST /api/auth/login`
- `POST /api/auth/logout`
- `GET /api/admin/dashboard`
- `GET /api/admin/donations`
- `GET /api/admin/donations/{donation}`
- `PATCH /api/admin/donations/{donation}/verify`
- `PATCH /api/admin/donations/{donation}/reject`
- CRUD `/api/admin/expenses`
- CRUD `/api/admin/updates`
- CRUD `/api/admin/payment-methods`
- `GET /api/admin/reports`
- `GET /api/admin/audit-logs`

Adapt route naming to existing conventions while preserving the access boundaries.

## Critical rules

- No public registration or public admin creation endpoint.
- Do not accept a donor-supplied `verified` status.
- Validate amount, method, reference number, text lengths, and file uploads.
- Prevent duplicate submission and repeated verification.
- Ensure only the owner/admin can access verification and private receipt endpoints.
- Never expose raw exception traces in production.
- Do not hard-delete verified financial records.
