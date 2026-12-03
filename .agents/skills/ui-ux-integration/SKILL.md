---
name: ui-ux-integration
description: Project-specific integration rules requiring the official UI UX Pro Max skill for every design and interface task in My Graduation Journey.
---

# UI/UX Integration Skill

## Authority

The project owner explicitly selected the official **UI UX Pro Max** skill:
https://github.com/nextlevelbuilder/ui-ux-pro-max-skill

That official skill is mandatory and is the primary design authority. This project skill only supplies the website's product context, brand constraints, and implementation requirements. It must not imitate, replace, fork, or duplicate the official skill's design engine, datasets, scripts, or reference catalog.

## Required activation

Before designing, implementing, redesigning, or reviewing any UI:
1. Confirm the official UI UX Pro Max skill is installed and visible to the current agent.
2. Read and follow its `SKILL.md` and relevant stack guidance.
3. Use its design-system generation/search workflow for this specific product.
4. Use its Vue / Tailwind guidance for implementation.
5. Apply its UX and accessibility review checklist.
6. If unavailable, report the missing skill and ask for installation; do not silently proceed with generic design decisions.

For Antigravity, the official repository documents workspace skill discovery under `.agents/skills/*/SKILL.md` and root `AGENTS.md` guidance. For OpenCode, install using the official installer and preserve the path it generates. Restart the agent after installation so it can index the skill.

Follow the current official repository instructions rather than relying on stale copied commands:
https://github.com/nextlevelbuilder/ui-ux-pro-max-skill

## Project design context

Product: personal graduation solicitation website.
Audience: visitors, potential donors, and the single owner/admin.
Brand feel: sincere, elegant, trustworthy, calm, minimal, human, and professional.
Starting colors:
- `#F7F5F0` warm ivory
- `#172B45` deep navy
- `#C6A76A` muted gold
- `#FFFFFF` white

Use the official skill to validate/refine typography, style direction, color roles, component patterns, and layout. Do not force the palette if its reasoning identifies accessibility or usability issues; explain refinements and preserve the brand character.

## Public experience priorities

- The purpose and graduation story should be immediately understandable.
- Make the PHP 30,000 goal and verified progress easy to understand.
- Explain how donations are used.
- Make donation steps simple, reassuring, and transparent.
- Keep payment instructions clear on mobile.
- Distinguish submitted / pending from verified.
- Use consent-aware donor recognition.
- Avoid pressure tactics, fake urgency, fabricated testimonials, or misleading progress.

## Owner dashboard priorities

- Clear donation verification queue.
- Easy comparison of donor-submitted reference/proof and owner verification notes.
- Financial totals clearly distinguish pending, verified, rejected, and refunded.
- Forms and tables should remain usable on mobile and desktop.
- Destructive or irreversible actions require clear confirmation.

## Design quality rules

- Do not use generic AI dashboard templates.
- Avoid excessive gradients, glassmorphism, giant cards, unnecessary icon containers, and decoration without purpose.
- Use coherent semantic design tokens; do not create parallel token systems.
- Include loading, empty, error, success, disabled, hover, focus, and validation states.
- Ensure keyboard operation, visible focus, readable contrast, and reduced-motion support.
- Use real project content and meaningful labels, not lorem ipsum.
- Test small screens and realistic long text.
- Preserve existing functionality and business logic during visual changes.

## Required UI delivery

Record:
- Chosen style and why it fits the project.
- Typography and semantic color tokens.
- Responsive breakpoints/layout decisions.
- Component states and accessibility checks.
- Pages/components changed.
- Screens or viewport sizes actually tested.
