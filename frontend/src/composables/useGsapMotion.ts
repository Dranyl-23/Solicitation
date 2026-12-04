import { nextTick, onMounted, onUnmounted, type Ref } from 'vue'
import gsap from 'gsap'
import { ScrollTrigger } from 'gsap/ScrollTrigger'

let pluginRegistered = false

function ensureGsapPlugins(): boolean {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
    return false
  }
  if (!pluginRegistered) {
    gsap.registerPlugin(ScrollTrigger)
    pluginRegistered = true
  }
  return true
}

/**
 * Checks whether the current runtime prefers reduced motion or lacks matchMedia (e.g., jsdom tests).
 */
export function prefersReducedMotion(): boolean {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
    return true
  }
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

/**
 * Scoped Vue 3 GSAP lifecycle helper.
 * Wraps animations inside `gsap.context()` scoped to `rootRef`, skips non-essential motion
 * when `prefers-reduced-motion: reduce` is active, and cleanly reverts all tweens + ScrollTriggers
 * on component unmount.
 */
export function useGsapScope(
  rootRef: Ref<HTMLElement | null>,
  setup: (ctx: { root: HTMLElement; reducedMotion: boolean; gsap: typeof gsap }) => void,
): void {
  let gsapContext: gsap.Context | null = null

  onMounted(async () => {
    await nextTick()
    const root = rootRef.value
    if (!root) return

    const reduced = prefersReducedMotion()
    if (!reduced) {
      ensureGsapPlugins()
    }

    gsapContext = gsap.context(() => {
      setup({ root, reducedMotion: reduced, gsap })
    }, root)
  })

  onUnmounted(() => {
    gsapContext?.revert()
    gsapContext = null
  })
}

/**
 * Hero entrance choreography (UI UX Pro Max standard editorial motion).
 * Leaves final DOM untouched if `reducedMotion` is true.
 */
export function animateHeroEntrance(root: HTMLElement, reducedMotion: boolean): void {
  if (reducedMotion) return
  const heroItems = root.querySelectorAll('[data-gsap="hero-item"]')
  const heroCard = root.querySelector('[data-gsap="hero-card"]')

  const tl = gsap.timeline({ defaults: { ease: 'power3.out' } })
  if (heroItems.length > 0) {
    tl.from(heroItems, {
      opacity: 0,
      y: 20,
      duration: 0.62,
      stagger: 0.08,
      clearProps: 'transform,opacity',
    })
  }
  if (heroCard) {
    tl.from(
      heroCard,
      {
        opacity: 0,
        y: 26,
        scale: 0.97,
        duration: 0.72,
        clearProps: 'transform,opacity',
      },
      heroItems.length > 0 ? '-=0.42' : 0,
    )
  }
}

/**
 * Standardized ScrollTrigger reveals for sections (`data-gsap="reveal"`).
 * Uses `once: true` so content never disappears again when scrolling upward.
 */
export function animateScrollReveals(
  root: HTMLElement,
  reducedMotion: boolean,
  selector = '[data-gsap="reveal"]',
): void {
  if (reducedMotion) return
  const elements = gsap.utils.toArray<HTMLElement>(selector, root)
  for (const el of elements) {
    gsap.from(el, {
      opacity: 0,
      y: 22,
      duration: 0.6,
      ease: 'power2.out',
      clearProps: 'transform,opacity',
      scrollTrigger: {
        trigger: el,
        start: 'top 88%',
        once: true,
      },
    })
  }
}

/**
 * Standardized ScrollTrigger stagger groups (`data-gsap="stagger-group"` -> `data-gsap="stagger-item"`).
 * Caps per-item delay so larger grids stay snappy and crisp (no bouncy overshoot on informational UI).
 */
export function animateStaggerGroups(
  root: HTMLElement,
  reducedMotion: boolean,
  groupSelector = '[data-gsap="stagger-group"]',
  itemSelector = '[data-gsap="stagger-item"]',
): void {
  if (reducedMotion) return
  const groups = gsap.utils.toArray<HTMLElement>(groupSelector, root)
  for (const group of groups) {
    const items = group.querySelectorAll(itemSelector)
    if (items.length === 0) continue

    gsap.from(items, {
      opacity: 0,
      y: 20,
      duration: 0.52,
      stagger: Math.min(0.08, 0.42 / Math.max(items.length, 1)),
      ease: 'power2.out',
      clearProps: 'transform,opacity',
      scrollTrigger: {
        trigger: group,
        start: 'top 86%',
        once: true,
      },
    })
  }
}

/**
 * Subtle ambient drift for decorative closing-CTA shapes.
 * Pauses automatically when scrolled offscreen or when the browser tab is hidden,
 * and is skipped completely under `prefers-reduced-motion: reduce`.
 */
export function animateAmbientFloat(
  root: HTMLElement,
  reducedMotion: boolean,
  containerSelector = '[data-gsap="ambient-stage"]',
  shapeSelector = '[data-gsap="ambient-shape"]',
): (() => void) | undefined {
  if (reducedMotion) return undefined
  const stage = root.querySelector<HTMLElement>(containerSelector)
  if (!stage) return undefined
  const shapes = gsap.utils.toArray<HTMLElement>(shapeSelector, stage)
  if (shapes.length === 0) return undefined

  const tweens: gsap.core.Tween[] = shapes.map((shape, idx) =>
    gsap.to(shape, {
      y: idx % 2 === 0 ? -14 : 14,
      x: idx % 3 === 0 ? 10 : -10,
      rotation: idx % 2 === 0 ? 3 : -3,
      duration: 4.5 + idx * 0.9,
      repeat: -1,
      yoyo: true,
      ease: 'sine.inOut',
      paused: true,
    }),
  )

  const setRunning = (running: boolean) => {
    for (const tw of tweens) {
      if (running && !document.hidden) tw.play()
      else tw.pause()
    }
  }

  ScrollTrigger.create({
    trigger: stage,
    start: 'top bottom',
    end: 'bottom top',
    onEnter: () => setRunning(true),
    onEnterBack: () => setRunning(true),
    onLeave: () => setRunning(false),
    onLeaveBack: () => setRunning(false),
  })

  const onVisibility = () => {
    if (document.hidden) setRunning(false)
  }
  document.addEventListener('visibilitychange', onVisibility)

  return () => {
    document.removeEventListener('visibilitychange', onVisibility)
    for (const tw of tweens) tw.kill()
  }
}

/**
 * Smooth GSAP SVG progress ring sweep (`strokeDashoffset`).
 * Immediately jumps to the exact target offset when `reducedMotion` is true.
 */
export function animateProgressRing(
  circleEl: SVGCircleElement | null,
  circumference: number,
  percent: number,
  duration = 1.0,
): gsap.core.Tween | null {
  if (!circleEl) return null
  const clamped = Math.max(0, Math.min(100, percent))
  const targetOffset = circumference - (clamped / 100) * circumference

  if (prefersReducedMotion()) {
    circleEl.style.strokeDashoffset = String(targetOffset)
    return null
  }

  ensureGsapPlugins()
  return gsap.to(circleEl, {
    strokeDashoffset: targetOffset,
    duration,
    ease: 'power3.out',
    overwrite: 'auto',
  })
}

/**
 * Smooth GSAP numeric count-up for financial KPIs.
 * Immediately sets final value under `prefers-reduced-motion` so numbers remain accurate.
 */
export function animateNumericValue(
  fromValue: number,
  toValue: number,
  onUpdate: (value: number) => void,
  duration = 0.85,
): gsap.core.Tween | null {
  if (prefersReducedMotion() || !Number.isFinite(toValue)) {
    onUpdate(Number.isFinite(toValue) ? toValue : 0)
    return null
  }

  ensureGsapPlugins()
  const proxy = { value: Number.isFinite(fromValue) ? fromValue : 0 }
  return gsap.to(proxy, {
    value: toValue,
    duration,
    ease: 'power2.out',
    overwrite: 'auto',
    onUpdate: () => onUpdate(proxy.value),
    onComplete: () => onUpdate(toValue),
  })
}

function resolveStrokeLength(el: SVGGeometryElement): number {
  const explicit = Number(el.getAttribute('data-length'))
  if (Number.isFinite(explicit) && explicit > 0) return explicit
  if (typeof el.getTotalLength === 'function') {
    try {
      const measured = el.getTotalLength()
      if (Number.isFinite(measured) && measured > 0) return measured
    } catch {
      // Fallback for non-rendered or jsdom SVG elements.
    }
  }
  return 100
}

/**
 * Calm editorial modal entrance (scrim fade + gentle upward scale glide).
 * Skips animation immediately under `prefers-reduced-motion: reduce`.
 */
export function animateModalEntrance(
  scrimEl: HTMLElement | null,
  panelEl: HTMLElement | null,
  reducedMotion: boolean,
): gsap.core.Timeline | null {
  if (reducedMotion) return null
  ensureGsapPlugins()

  const tl = gsap.timeline({ defaults: { ease: 'power3.out' } })
  if (scrimEl) {
    tl.fromTo(
      scrimEl,
      { opacity: 0 },
      { opacity: 1, duration: 0.24, ease: 'power2.out', clearProps: 'opacity' },
      0,
    )
  }
  if (panelEl) {
    tl.fromTo(
      panelEl,
      { opacity: 0, y: 18, scale: 0.965 },
      {
        opacity: 1,
        y: 0,
        scale: 1,
        duration: 0.36,
        clearProps: 'transform,opacity',
      },
      0.03,
    )
  }
  return tl
}

/**
 * Sincere editorial gratitude seal animation:
 * - One-shot SVG circle & checkmark stroke draw
 * - Single subtle outer halo pulse (no infinite bounce)
 * - Short staggered text entrance for appreciation copy
 */
export function animateGratitudeSeal(
  root: HTMLElement,
  reducedMotion: boolean,
): gsap.core.Timeline | null {
  const ringEl = root.querySelector<SVGGeometryElement>('[data-gsap="seal-ring"]')
  const checkEl = root.querySelector<SVGGeometryElement>('[data-gsap="seal-check"]')
  const haloEl = root.querySelector<HTMLElement>('[data-gsap="seal-halo"]')
  const badgeEl = root.querySelector<HTMLElement>('[data-gsap="seal-badge"]')
  const items = root.querySelectorAll<HTMLElement>('[data-gsap="gratitude-item"]')

  if (reducedMotion) {
    if (ringEl) {
      ringEl.style.strokeDashoffset = '0'
    }
    if (checkEl) {
      checkEl.style.strokeDashoffset = '0'
    }
    if (haloEl) {
      haloEl.style.opacity = '0'
    }
    return null
  }

  ensureGsapPlugins()
  const tl = gsap.timeline({ defaults: { ease: 'power2.out' } })

  if (badgeEl) {
    tl.fromTo(
      badgeEl,
      { opacity: 0, scale: 0.84 },
      {
        opacity: 1,
        scale: 1,
        duration: 0.38,
        ease: 'back.out(1.35)',
        clearProps: 'transform,opacity',
      },
      0.06,
    )
  }

  if (ringEl) {
    const ringLen = resolveStrokeLength(ringEl)
    ringEl.style.strokeDasharray = String(ringLen)
    tl.fromTo(
      ringEl,
      { strokeDashoffset: ringLen },
      { strokeDashoffset: 0, duration: 0.52, ease: 'power2.out' },
      0.14,
    )
  }

  if (checkEl) {
    const checkLen = resolveStrokeLength(checkEl)
    checkEl.style.strokeDasharray = String(checkLen)
    tl.fromTo(
      checkEl,
      { strokeDashoffset: checkLen },
      { strokeDashoffset: 0, duration: 0.34, ease: 'power2.out' },
      0.34,
    )
  }

  if (haloEl) {
    tl.fromTo(
      haloEl,
      { opacity: 0.55, scale: 0.82 },
      {
        opacity: 0,
        scale: 1.42,
        duration: 0.82,
        ease: 'power2.out',
      },
      0.24,
    )
  }

  if (items.length > 0) {
    tl.fromTo(
      items,
      { opacity: 0, y: 12 },
      {
        opacity: 1,
        y: 0,
        duration: 0.42,
        stagger: 0.055,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
      },
      0.18,
    )
  }

  return tl
}

/**
 * Subtle inline receipt-attached micro-animation for the proof upload zone.
 */
export function animateReceiptAttached(
  cardEl: HTMLElement | null,
  checkEl: SVGGeometryElement | null,
): gsap.core.Timeline | null {
  if (prefersReducedMotion()) {
    if (checkEl) {
      checkEl.style.strokeDashoffset = '0'
    }
    return null
  }

  ensureGsapPlugins()
  const tl = gsap.timeline({ defaults: { ease: 'power2.out' } })
  if (cardEl) {
    tl.fromTo(
      cardEl,
      { opacity: 0, y: 8, scale: 0.985 },
      {
        opacity: 1,
        y: 0,
        scale: 1,
        duration: 0.3,
        clearProps: 'transform,opacity',
      },
      0,
    )
  }
  if (checkEl) {
    const checkLen = resolveStrokeLength(checkEl)
    checkEl.style.strokeDasharray = String(checkLen)
    tl.fromTo(
      checkEl,
      { strokeDashoffset: checkLen },
      { strokeDashoffset: 0, duration: 0.32, ease: 'power2.out' },
      0.1,
    )
  }
  return tl
}
