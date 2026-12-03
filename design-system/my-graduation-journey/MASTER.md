# Design System Master — My Graduation Journey

- **Version:** 1.0
- **Date:** 2026-12-03
- **Authority:** Generated via the official **UI UX Pro Max** skill (`scripts/search.py`) and integrated with `.agents/skills/ui-ux-integration/SKILL.md` and `AGENTS.md`.
- **Implementation Status:** Design specification complete; Vue 3 frontend components have **not** been implemented or browser-tested yet.

> **Retrieval Rule (Master + Overrides):** Always load this file first. Before building a specific route, check `design-system/my-graduation-journey/pages/<page-name>.md` for page-specific overrides (e.g., `donate.md`, `admin-dashboard.md`). Never create parallel token systems or hard-code raw hex values in components.

---

## 1. Style Direction & Rationale

- **Selected Style (UI UX Pro Max):** **Minimalism & Swiss Style** combined with an editorial academic-trust tone (`academic financial trust minimal editorial` + `nonprofit donation charity`).
- **Design Dials:**
  - **Variance:** `2/10` — Centered, calm, minimal
  - **Motion:** `2/10` — Subtle micro-interactions only (150–300ms transitions; `prefers-reduced-motion` honored)
  - **Density:** `4/10` — Standard/spacious for public reading & donation pages (overridden to `8/10` in `pages/admin-dashboard.md`)
- **Why It Fits *My Graduation Journey*:**
  - A personal graduation solicitation site succeeds on **sincerity, clarity, and financial transparency** — never flashy SaaS gradients, glassmorphism, or artificial urgency.
  - Warm paper-like ivory surfaces paired with authoritative deep navy typography evoke an honest academic letter while keeping the PHP 30,000 goal, verified progress, itemized expenses, and manual payment steps unmistakably clear on mobile and desktop.
- **Anti-Patterns Explicitly Avoided (UI UX Pro Max + Project Rules):**
  - Low contrast (especially raw gold text on light backgrounds)
  - Hidden financials or unverified progress inflation
  - Pressure tactics, countdown timers, fake urgency, or fabricated testimonials
  - Emojis used as UI icons, decorative icon boxes, heavy gradients, glassmorphism, or motion-heavy chrome
  - Placeholder lorem ipsum copy

---

## 2. Typography System

Verified pairing from UI UX Pro Max (`typography.csv` / `academic financial trust minimal editorial`), extended with a monospace stack for financial figures, account numbers, and opaque reference codes:

| Role | Font Family | Weights | Usage |
| :--- | :--- | :--- | :--- |
| **Heading / Editorial** (`--font-heading`) | `Crimson Pro`, Georgia, serif | 400, 500, 600, 700 | Page titles, hero headline, graduation letter headings, pull quotes |
| **Body / UI** (`--font-body`) | `Atkinson Hyperlegible`, system-ui, sans-serif | 400, 700 | Body paragraphs, form labels, payment instructions, buttons, tables (specifically designed by the Braille Institute to distinguish `0/O` and `1/l/I` for older relatives and mobile readers) |
| **Financial / Codes** (`--font-mono`) | `JetBrains Mono`, ui-monospace, Consolas, monospace | 400, 500 | GCash/Maya/bank account numbers, `MGJ-XXXX-XXXX` confirmation codes, `tabular-nums` PHP amounts |

**Google Fonts Import:**
```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&family=Crimson+Pro:ital,wght@0,400;0,500;0,600;0,700;1,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
```

**Type Scale & Readability Rules:**
- Base body size: `16px` (`1rem`), line-height `1.6` for editorial story (`max-w-[65ch]`) and `1.5` for UI copy. Never drop body copy below `14px` or helper labels below `12px`.
- Monetary values and progress percentages always use `font-variant-numeric: tabular-nums` so numbers align cleanly in progress bars, expense tables, and admin queues.
- Use `text-wrap: balance` on headings (`h1`, `h2`) to prevent awkward single-word orphans.

---

## 3. Color Palette & WCAG 2.1 Contrast Verification

Preserves the established project brand identity (`#F7F5F0` warm ivory, `#172B45` deep navy, `#C6A76A` muted gold, `#FFFFFF` white) while applying UI UX Pro Max's contrast refinement: raw `#C6A76A` fails WCAG AA on light surfaces (`2.11:1` on ivory, `2.30:1` on white), so `#C6A76A` is reserved for decorative hairlines and accents on Deep Navy (`6.22:1` AA), while `--color-accent` (`#8A651F`) delivers the same warm antique-gold family at WCAG AA contrast on light surfaces.

### Core Brand & Surface Tokens

| Semantic Role | Token | Hex | Verified WCAG 2.1 Contrast |
| :--- | :--- | :--- | :--- |
| **Primary (Deep Navy)** | `--color-primary` | `#172B45` | `14.31:1` (AAA) with `#FFFFFF`; `13.13:1` (AAA) on `#F7F5F0` |
| **Primary Hover** | `--color-primary-hover` | `#1E3A5F` | `11.50:1` (AAA) with `#FFFFFF` |
| **On Primary** | `--color-on-primary` | `#FFFFFF` | — |
| **Secondary** | `--color-secondary` | `#334155` | `10.35:1` (AAA) with `#FFFFFF` |
| **On Secondary** | `--color-on-secondary` | `#FFFFFF` | — |
| **Brand Gold (Decorative / On Navy)** | `--color-brand-gold` | `#C6A76A` | `6.22:1` (AA) on `#172B45` — **never use as body/label text on light backgrounds** |
| **Gold Tint Surface** | `--color-brand-gold-soft` | `#FAF5EA` | Subtle warm callout surface with `#172B45` text |
| **Accessible Antique Gold Accent** | `--color-accent` | `#8A651F` | `4.86:1` (AA) on `#F7F5F0`; `5.30:1` (AA) on `#FFFFFF`; `5.30:1` (AA) with `#FFFFFF` text |
| **On Accent** | `--color-on-accent` | `#FFFFFF` | — |
| **Page Background (Warm Ivory)** | `--color-background` | `#F7F5F0` | — |
| **Foreground Text** | `--color-foreground` | `#172B45` | `13.13:1` (AAA) on `#F7F5F0` |
| **Card Surface** | `--color-card` | `#FFFFFF` | `14.31:1` (AAA) with `#172B45` |
| **Card Foreground** | `--color-card-foreground` | `#172B45` | — |
| **Muted Surface** | `--color-muted` | `#EDE9E0` | Subtle warm neutral surface for table headers & secondary panels |
| **Muted Foreground** | `--color-muted-foreground` | `#4A5568` | `6.91:1` (AA) on `#F7F5F0`; `7.53:1` (AAA) on `#FFFFFF` |
| **Subtle Border (Dividers/Cards)** | `--color-border` | `#D9D3C7` | Structural separation on cards and dividers |
| **Strong Border (Inputs/Controls)** | `--color-border-strong` | `#8C8577` | `3.36:1` on `#F7F5F0` / `3.66:1` on `#FFFFFF` (WCAG 1.4.11 UI 3:1 PASS) |
| **Focus Ring** | `--color-ring` | `#172B45` | High-visibility `2px` outline with `2px` offset (`focus-visible`) |

### Financial & Workflow Status Tokens

> **Rule:** Never convey donation status by color alone. Every status badge must pair color + explicit status label + consistent SVG icon.

| Donation / Action State | Surface Token | Text Token | Accent / Action Token | Verified Contrast |
| :--- | :--- | :--- | :--- | :--- |
| **`verified` (Counts in totals)** | `--color-status-verified-bg` (`#ECFDF5`) | `--color-status-verified-fg` (`#166534`) | `#15803D` | `6.77:1` (AA) |
| **`processing` (Awaiting Verification)** | `--color-status-processing-bg` (`#FEF3C7`) | `--color-status-processing-fg` (`#92400E`) | `#B45309` | `6.37:1` (AA) |
| **`rejected` / Destructive** | `--color-status-rejected-bg` (`#FEF2F2`) | `--color-status-rejected-fg` (`#991B1B`) | `--color-destructive` (`#B91C1C`) | `7.60:1` (AAA) / `6.47:1` (AA) |
| **`refunded` (Reversed, retained)** | `--color-status-refunded-bg` (`#F1F5F9`) | `--color-status-refunded-fg` (`#334155`) | `#475569` | `9.45:1` (AAA) |

---

## 4. Layout, Spacing & Responsive Breakpoints

- **Mobile-first breakpoints (Tailwind CSS v4 defaults):**
  - Base mobile: `375px` (single column, generous tap targets, sticky bottom or inline primary CTA)
  - `sm` (`640px`): two-column form pairs where helpful (e.g., optional name + email)
  - `md` (`768px`): split hero / card grids, persistent desktop top navigation
  - `lg` (`1024px`): structured 2-column donate layout (payment instructions alongside proof form) and sidebar admin shell
  - `xl` (`1280px`) / `1440px`: max container width `max-w-5xl` (`1024px`) for public pages (optimal editorial reading flow) and `max-w-7xl` (`1280px`) for admin operational tables
- **Spacing Scale (Public Standard — Density 4/10):**
  - `--space-xs: 4px`, `--space-sm: 8px`, `--space-md: 16px`, `--space-lg: 24px`, `--space-xl: 32px`, `--space-2xl: 48px`, `--space-3xl: 64px`
- **Touch & Interaction Targets:** Minimum `44px × 44px` hit target for all buttons, navigation items, copy buttons, checkboxes, and file pickers, with at least `8px` spacing between adjacent controls.
- **Sticky Navigation Offset:** Apply `scroll-padding-top: 88px` on `html` so keyboard focus and anchor jumps are never obscured by sticky headers (WCAG 2.2 AA *Focus Not Obscured*).
- **Z-Index Scale:**
  - `--z-base: 0`, `--z-sticky: 20`, `--z-dropdown: 30`, `--z-modal-backdrop: 40`, `--z-modal: 50`, `--z-toast: 60`

---

## 5. Icons, Motion & Component State Rules

- **Icon Family (UI UX Pro Max):** Use **one** outline SVG icon library across the entire Vue app — **Heroicons** (`@heroicons/vue/24/outline`) or **Phosphor Vue** (`@phosphor-icons/vue`, `weight="regular"`). Recommended: **`@heroicons/vue`** for crisp minimal strokes and tiny bundle size.
  - Decorative icons beside visible text: `aria-hidden="true"`.
  - Icon-only interactive buttons (e.g., copy account number, close modal, mobile menu): must include an explicit `aria-label` (or `<span class="sr-only">`).
  - Zero emojis as UI icons.
- **Motion:**
  - Subtle CSS transitions (`150ms–250ms ease-out`) on color, border, opacity, and elevation. Never animate `width`, `height`, or layout-thrashing properties.
  - Wrap all transitions/scroll reveals in `@media (prefers-reduced-motion: reduce)` so reduced-motion users receive immediate final states with zero scroll/fade delay.
- **Required Component States (Every Interactive Component):**
  - `default`, `hover` (`cursor-pointer`), `focus-visible` (`ring-2 ring-ring ring-offset-2`), `active`, `disabled` (`opacity-50 cursor-not-allowed`), `loading` (disabled + spinner + `aria-busy="true"`), `empty` (calm guidance, no broken layouts), `error` (`role="alert"` + preserved inputs), `success`.
- **Form UX Rules (UI UX Pro Max Verified):**
  - Always show persistent visible `<label>` elements (never placeholder-only labels).
  - Do **not** validate untouched fields on focus or first keystroke; validate entered values on blur and validate all required fields on submit.
  - On failed submit, render a focusable **Error Summary** (`role="alert" tabindex="-1"`) at the top of the form with anchor links to each invalid field, retain inline field errors, and **always preserve user input** (except password fields).

---

## 6. Vue 3.5 + Tailwind CSS v4 Implementation Standards

From UI UX Pro Max (`--stack vue` and `--stack html-tailwind`):
- Use `<script setup lang="ts">` exclusively (Composition API).
- Use `useRouter()` / `useRoute()`, Setup-style Pinia stores (`defineStore('name', () => { ... })`), and `ref()` for primitive reactive state.
- Declare all semantic tokens in Tailwind CSS v4 CSS-first `@theme` inside `frontend/src/styles/tokens.css` (derived directly from `design-system/my-graduation-journey/tokens.css`) and reference semantic utility classes (`bg-background`, `text-foreground`, `bg-primary`, `text-accent`, `border-border-strong`) rather than raw palette utilities.
- Map status/variant styles using complete static class dictionaries (`const statusClasses = { verified: 'bg-status-verified-bg text-status-verified-fg', ... }`) — never interpolate partial Tailwind class names dynamically.

---

## 7. Pre-Delivery UX & Accessibility Checklist

Run this checklist before delivering every page or UI change:
- [ ] All text meets WCAG 2.1 AA contrast (`>= 4.5:1` body, `>= 3:1` large text & UI controls)
- [ ] No raw `#C6A76A` gold used as text on `#F7F5F0` or `#FFFFFF` surfaces
- [ ] Every interactive element has `cursor-pointer`, `>= 44×44px` tap target, and visible `focus-visible` ring
- [ ] Full keyboard navigation works (including modals, tabs, payment method selector, and file upload) with zero keyboard traps
- [ ] Sticky header does not obscure focused elements (`scroll-padding-top` applied)
- [ ] Form errors display focusable error summary + inline messages and preserve entered values
- [ ] Loading, empty, error, and success states are implemented for every API-backed view
- [ ] `prefers-reduced-motion: reduce` disables non-essential motion
- [ ] Zero emojis used as icons; decorative SVGs carry `aria-hidden="true"`
- [ ] Verified progress strictly reflects backend-verified funds; submission confirmation explicitly states *"Awaiting Verification"*
- [ ] Tested on real viewports: `375px` (mobile), `768px` (tablet), `1024px` (laptop), and `1440px` (desktop), including long donor/expense text
