---
name: application-security-privacy
description: Secure the personal solicitation website, owner account, donor information, payment evidence, and API.
---

# Application Security & Privacy Skill

## Threat model

Protect:
- The single owner/admin account.
- Donor names, emails, messages, and reference numbers.
- Payment proof images and files.
- Financial records and verification actions.
- Payment method instructions and private account settings.
- Application secrets and backups.

## Authentication and authorization

- Use Laravel Sanctum appropriately for the selected SPA/API deployment model.
- Hash passwords with Laravel's supported secure hashing.
- Rate-limit login and password reset flows.
- Use secure cookies, CSRF protections, and HTTPS in production.
- Do not provide public admin registration.
- Restrict all admin routes and private file access.
- Consider MFA if supported and operationally manageable.

## Input and application security

- Validate all input server-side.
- Use ORM/query bindings; avoid raw SQL concatenation.
- Escape output and avoid unsafe HTML.
- Apply CSRF protection where applicable.
- Configure CORS narrowly.
- Rate-limit public donation submission and file upload endpoints.
- Protect against mass assignment by explicitly allowlisting fields.
- Keep dependencies updated and review security advisories.

## File security

- Private storage for payment receipts.
- Strict size, MIME, extension, and content validation.
- Randomized file names.
- No executable uploads.
- Authorization checks before download or preview.
- Avoid public object-storage buckets for private proof.

## Privacy

- Collect only necessary donor information.
- Make name, email, message, and public-display consent optional where feasible.
- Default donor-wall visibility to off unless explicit consent is given.
- Provide a clear privacy notice and retention explanation.
- Avoid exposing donor email, phone, reference number, IP address, or receipt.
- Restrict access to donor records to the owner.
- Define a secure process for data access/deletion requests while preserving records that must be retained.

## Philippine compliance considerations

Before public launch, review applicable requirements including the Data Privacy Act of 2012 (RA 10173), Cybercrime Prevention Act (RA 10175), relevant solicitation/charitable collection rules, tax considerations, and GCash/Maya/bank terms. Do not make legal-compliance guarantees. Seek guidance from the relevant authority or qualified professional where needed.

## Operations

- HTTPS only in production.
- Secrets in environment/secret manager.
- Least-privilege database and hosting accounts.
- Encrypted backups and restore tests.
- Security headers and production debug disabled.
- Audit sensitive administrative actions.
- Never log passwords, tokens, complete payment credentials, or private receipt contents.
