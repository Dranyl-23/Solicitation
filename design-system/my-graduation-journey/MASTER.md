# Design System Master — My Graduation Journey

- **Version:** 2.0 (Bobbin-Inspired Editorial Craft + Refractive Glass + GSAP Motion)
- **Date:** 2026-12-03
- **Authority:** Generated via the official **UI UX Pro Max** skill (`scripts/search.py` — `editorial-grid-magazine` + `liquid-glass` + `gsap` presets + Vue 3.5 stack guidelines) inspired by `https://withbobbin.com/` while preserving the Warm Ivory (`#F7F4F0`), Deep Navy (`#0C1524` / `#172B45`), Gold (`#F6E58D` / `#C6A76A` / `#8A651F`), and White (`#FFFFFF`) identity.
- **Implementation Status:** Implemented in `frontend/` with `gsap` (`^3.15.1` + `ScrollTrigger`), WCAG 2.1 AA/AAA verified contrast ratios, and `@media (prefers-reduced-motion: reduce)` / `@media (prefers-reduced-transparency: reduce)` fallbacks.

> **Retrieval Rule (Master + Overrides):** Always load this file first. Check `design-system/my-graduation-journey/pages/<page-name>.md` for route-specific overrides. Never create parallel token systems or hard-code raw hex values in Vue components.

---

## 1. Style Direction & Rationale

- **Selected Style (UI UX Pro Max + Bobbin Reference):** **Warm Editorial Craft + High-Contrast Dark Bands + Refractive Beveled Glass + Luminous Gold Highlights**.
- **Design Dials:**
  - **Variance:** `6/10` — Balanced modern editorial rhythm alternating full-bleed dark/luminous-gold bands with clean white bento cards on warm alabaster cream
  - **Motion:** `6/10` — Standard GSAP choreography (`ScrollTrigger` viewport reveals, capped grid staggers, SVG progress ring sweep, numeric KPI count-up, offscreen-paused ambient shapes)
  - **Density:** `4/10` — Spacious editorial rhythm for Public pages (overridden to `8/10` for Admin Portal operational views)
- **Why It Fits *My Graduation Journey*:**
  - Warm alabaster `#F7F4F0` surfaces paired with crisp `#FFFFFF` rounded bento cards (`20px–24px`), unbolded `Crimson Pro` editorial headings, deep obsidian-navy `#0C1524` contrast bands, beveled refractive hero glass (`.glass-bevel`), and luminous champagne-butter gold `#F6E58D` highlights evoke warmth, craft, and trustworthiness without artificial urgency.
- **Anti-Patterns Explicitly Avoided:**
  - Raw `#C6A76A` or `#F6E58D` used as text on light cream/white backgrounds
  - Unbounded scroll-hijacking or layout-thrashing animations (`width`/`height` hover tweens)
  - Auto-advancing carousels/cycles without pause controls or `prefers-reduced-motion` opt-out
  - Fake testimonials, unverified progress inflation, emojis as UI icons, or placeholder copy

---

## 2. Typography System

| Role | Font Family | Weights | Usage |
| :--- | :--- | :--- | :--- |
| **Heading / Editorial** (`--font-heading`) | `Crimson Pro`, Georgia, serif | 400, 500, 600 | Unbolded sculptural section headings (`font-normal`/`font-medium`, `-0.025em` tracking), hero gold signature line, pull quotes |
| **Body / UI** (`--font-sans`) | `Atkinson Hyperlegible`, system-ui, sans-serif | 400, 700 | Cycling hero sans headline, body copy, buttons, navigation, form labels, tables |
| **Financial / Codes** (`--font-mono`) | `JetBrains Mono`, ui-monospace, Consolas, monospace | 400, 500 | PHP totals (`tabular-nums`), account numbers, `MGJ-XXXX-XXXX` confirmation codes |

---

## 3. Color Palette & WCAG 2.1 Contrast Verification

| Semantic Role | Token | Hex | Verified WCAG 2.1 Contrast |
| :--- | :--- | :--- | :--- |
| **Warm Alabaster Canvas** | `--color-background` | `#F7F4F0` | Primary light page backdrop |
| **Elevated Bento Surface** | `--color-card` | `#FFFFFF` | `18.29:1` (AAA) with `#0C1524` |
| **Warm Stone Track / Muted** | `--color-muted` | `#E8E4DE` | Segmented switch track & subtle wells |
| **Primary Dark Ink / Obsidian Navy** | `--color-foreground` / `--color-ink-dark` | `#0C1524` | `16.68:1` (AAA) on `#F7F4F0`; `14.38:1` (AAA) on `#F6E58D` |
| **Brand Deep Navy** | `--color-primary` | `#172B45` | `13.05:1` (AAA) on `#F7F4F0`; `11.25:1` (AAA) on `#F6E58D` |
| **Warm Stone Muted Ink** | `--color-muted-foreground` | `#625B50` | `6.12:1` (AA) on `#F7F4F0` |
| **Luminous Gold Accent** | `--color-luminous-gold` | `#F6E58D` | `14.38:1` (AAA) on `#0C1524` & with `#0C1524` text (announcement bar, pill CTAs, FAQ band, progress ring) |
| **Accessible Antique Gold** | `--color-accent` | `#8A651F` | `4.83:1` (AA) on `#F7F4F0`; `5.30:1` (AA) on `#FFFFFF` |
| **Dark Band Card Surface** | `--color-dark-surface` | `#0F1B2D` | Paired with `#2B3B52` (`--color-dark-border`) & `#CBD5E1` (`11.64:1` AAA) |
| **Footer Subtle Text** | `--color-dark-subtle` | `#A8B3C2` | `8.61:1` (AAA) on `#0C1524` |
| **Strong Control Border** | `--color-border-strong` | `#8C8577` | `3.66:1` (WCAG 1.4.11 UI 3:1 PASS) on `#FFFFFF` |

### Financial & Workflow Status Tokens
Always pair status color with explicit text label + Heroicons SVG icon:
- **`verified`:** `#ECFDF5` / `#166534` (`6.77:1` AA)
- **`processing`:** `#FEF3C7` / `#92400E` (`6.37:1` AA)
- **`rejected` / destructive:** `#FEF2F2` / `#991B1B` (`7.60:1` AAA) / `#B91C1C`
- **`refunded`:** `#F1F5F9` / `#334155` (`9.45:1` AAA)

---

## 4. GSAP Motion Architecture (`frontend/src/composables/useGsapMotion.ts`)

Guided by UI UX Pro Max (`--domain gsap` + `--stack vue`):
- **Single Scoped Lifecycle (`useGsapScope`):** Every component wraps GSAP tweens and `ScrollTrigger` instances in `gsap.context(..., rootRef)` and calls `ctx.revert()` inside `onUnmounted()`.
- **Accessibility First:**
  - `prefersReducedMotion()` checks `window.matchMedia('(prefers-reduced-motion: reduce)')` (and safely returns `true` in headless/jsdom tests). When true, scroll reveals, hero entrances, ambient floats, and count-ups immediately display crisp final states with zero hidden elements.
  - Cycling hero phrases and auto-advancing showcase tabs pause on hover, focus, offscreen (`IntersectionObserver`), hidden tab (`visibilitychange`), and reduced motion, and expose explicit Pause/Play controls.
- **Tasteful Restraint:**
  - Hero entrance (`power3.out`, `y: 20`, `0.62s`), section reveals (`power2.out`, `once: true`, `start: 'top 88%'`), capped card staggers (`<= 0.08s` per card, no bouncy `back.out` on data tables), SVG stroke ring sweep (`power3.out`), and offscreen-paused ambient gold pill drift in the closing CTA.

---

## 5. Pre-Delivery UX & Accessibility Checklist

- [ ] All text meets WCAG 2.1 AA/AAA contrast (`>= 4.5:1` body, `>= 3:1` UI borders)
- [ ] No raw `#C6A76A` or `#F6E58D` text on light cream/white backgrounds
- [ ] Every interactive control has `cursor-pointer`, `>= 44×44px` tap target, and visible `focus-visible` ring
- [ ] Adaptive header never traps focus or stays hidden when keyboard focus enters
- [ ] `prefers-reduced-motion: reduce` disables GSAP tweens, cycling timers, and ambient motion cleanly
- [ ] `prefers-reduced-transparency: reduce` swaps `.glass-bevel` and translucent bars to opaque fallbacks
- [ ] Verified progress reflects strictly owner-verified funds; submission screens state *"Awaiting Verification"*
- [ ] Zero raw hex literals, zero `v-html`, zero `localStorage` auth tokens in Vue/TypeScript sources
