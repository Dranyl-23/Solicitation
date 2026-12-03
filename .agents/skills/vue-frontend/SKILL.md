---
name: vue-frontend
description: Build the independent Vue 3 and Vite frontend for My Graduation Journey using maintainable components and secure API boundaries.
---

# Vue Frontend Skill

## Stack

- Vue 3
- Vite
- Tailwind CSS
- Vue Router where routing is required
- A typed/centralized API client appropriate to the repository's JavaScript or TypeScript setup
- Laravel REST API backend

Do not migrate the project to React or put the entire frontend in Laravel `resources/js`.

## Required setup

The frontend must be independently runnable:

```bash
cd frontend
npm install
npm run dev
```

Document production build and preview commands.

## Structure guidance

Organize by feature and shared UI:
- `src/app/`
- `src/router/`
- `src/api/`
- `src/components/`
- `src/layouts/`
- `src/pages/public/`
- `src/pages/admin/`
- `src/features/donations/`
- `src/features/expenses/`
- `src/features/updates/`
- `src/features/settings/`
- `src/styles/`

Adapt to the existing repository instead of forcing a rewrite.

## Frontend responsibilities

- Render public content and donation forms.
- Submit donation intent and payment proof.
- Display configured transfer instructions and QR code assets.
- Provide private owner login and dashboard.
- Support donation review and status display.
- Handle loading, empty, validation, network, and server-error states.
- Respect donor consent and never expose private records.

## Security rules

- Never store payment credentials or backend secrets in frontend code.
- Never treat client-side state as proof of payment.
- Do not expose receipt storage paths or private donor data.
- Use the configured Sanctum authentication model correctly, including CSRF setup where cookie-based auth is used.
- Avoid unsafe HTML rendering. Sanitize any intentionally rendered rich text.
- Do not put tokens in URLs or logs.

## UI implementation

Before UI work, follow the official UI UX Pro Max skill and `.agents/skills/ui-ux-integration/SKILL.md`.

Use semantic components and design tokens. Avoid hard-coded one-off colors and spacing when a token exists. Keep components accessible and responsive.

## Verification

Run relevant lint, typecheck, unit tests, and production build commands that exist in the repo. Report commands and actual results; do not claim unrun checks passed.
