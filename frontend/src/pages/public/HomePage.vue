<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import gsap from 'gsap'
import {
  AcademicCapIcon,
  ArrowLeftIcon,
  ArrowRightIcon,
  BuildingLibraryIcon,
  CheckCircleIcon,
  ChevronDownIcon,
  ClockIcon,
  DocumentCheckIcon,
  EnvelopeIcon,
  EyeSlashIcon,
  LockClosedIcon,
  PauseIcon,
  PhotoIcon,
  PlayIcon,
  ShieldCheckIcon,
  WalletIcon,
} from '@heroicons/vue/24/outline'
import ProgressBar from '@/components/ProgressBar.vue'
import EmptyState from '@/components/EmptyState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  animateAmbientFloat,
  animateHeroEntrance,
  animateScrollReveals,
  animateStaggerGroups,
  prefersReducedMotion,
  useGsapScope,
} from '@/composables/useGsapMotion'
import { useSiteStore } from '@/stores/site'
import { formatManilaDate, formatPhp } from '@/utils/format'

const siteStore = useSiteStore()
const pageRef = ref<HTMLElement | null>(null)
const supportersTrackRef = ref<HTMLElement | null>(null)

// 1. Hero Cycling Headline (UI UX Pro Max Carousel/Rotation Accessibility Compliant)
const heroPhrases = [
  'Honest giving',
  'Verified progress',
  'Itemized expenses',
  'Sincere gratitude',
]
const activePhraseIndex = ref(0)
const heroCyclePaused = ref(false)
let phraseInterval: number | null = null

const currentHeroPhrase = computed(() => heroPhrases[activePhraseIndex.value] ?? heroPhrases[0])

function startHeroCycle(): void {
  stopHeroCycle()
  if (prefersReducedMotion() || heroCyclePaused.value) return
  phraseInterval = window.setInterval(() => {
    if (!document.hidden && !heroCyclePaused.value) {
      activePhraseIndex.value = (activePhraseIndex.value + 1) % heroPhrases.length
    }
  }, 4200)
}

function stopHeroCycle(): void {
  if (phraseInterval !== null) {
    window.clearInterval(phraseInterval)
    phraseInterval = null
  }
}

function toggleHeroCycle(): void {
  heroCyclePaused.value = !heroCyclePaused.value
  if (heroCyclePaused.value) stopHeroCycle()
  else startHeroCycle()
}

// 2. Interactive Transparency Showcase Accordion (Bobbin Section 2 Pattern)
interface ShowcaseStep {
  id: string
  stepNumber: string
  eyebrow: string
  title: string
  summary: string
  bullets: string[]
}

const showcaseSteps: ShowcaseStep[] = [
  {
    id: 'channels',
    stepNumber: '01',
    eyebrow: 'Manual Channels',
    title: 'Transfer directly via GCash, Maya, or Bank',
    summary: 'No third-party crowdfunding fees or required donor accounts—just clear manual transfer instructions.',
    bullets: [
      'One-tap copy for account numbers and clear QR preview',
      '100% of your voluntary gift goes straight to graduation costs',
      'Works cleanly on mobile banking and e-wallet apps',
    ],
  },
  {
    id: 'receipt',
    stepNumber: '02',
    eyebrow: 'Private Evidence',
    title: 'Submit your receipt in under a minute',
    summary: 'Upload your screenshot or PDF proof alongside your transfer reference to receive an instant tracking code.',
    bullets: [
      'Opaque MGJ-XXXX-XXXX confirmation code generated immediately',
      'Receipt files are stored privately off public web paths',
      'Optional name, email, and public Supporters Wall consent (off by default)',
    ],
  },
  {
    id: 'verification',
    stepNumber: '03',
    eyebrow: 'Owner Verification',
    title: 'Verified against actual receiving accounts',
    summary: 'A receipt upload is treated as evidence only—never automatic proof of payment.',
    bullets: [
      'Owner checks each transfer directly in GCash, Maya, or bank history',
      'Only owner-verified amounts are counted toward public totals',
      'Optional email updates sent once verified or reconciled',
    ],
  },
  {
    id: 'ledger',
    stepNumber: '04',
    eyebrow: 'Open Accountability',
    title: 'See planned budgets beside actual paid costs',
    summary: 'Every graduation requirement is itemized clearly so supporters understand exactly what their kindness covers.',
    bullets: [
      'Real-time comparison of planned estimates vs. paid expenses',
      'Server-calculated financial totals with exact decimal precision',
      'Append-only audit trail for verifications, updates, and full refunds',
    ],
  },
]

const activeStepIndex = ref(0)
const showcaseAutoPaused = ref(false)
const showcaseHovering = ref(false)
const stepProgressBarRef = ref<HTMLElement | null>(null)
let stepProgressTween: gsap.core.Tween | null = null

const activeStep = computed(() => showcaseSteps[activeStepIndex.value] ?? showcaseSteps[0])

function runStepProgress(): void {
  stepProgressTween?.kill()
  stepProgressTween = null
  const barEl = stepProgressBarRef.value
  if (!barEl) return

  if (prefersReducedMotion() || showcaseAutoPaused.value || showcaseHovering.value) {
    gsap.set(barEl, { scaleX: 1, transformOrigin: 'left center' })
    return
  }

  stepProgressTween = gsap.fromTo(
    barEl,
    { scaleX: 0, transformOrigin: 'left center' },
    {
      scaleX: 1,
      duration: 6,
      ease: 'none',
      onComplete: () => {
        if (!showcaseAutoPaused.value && !showcaseHovering.value && !document.hidden) {
          activeStepIndex.value = (activeStepIndex.value + 1) % showcaseSteps.length
        }
      },
    },
  )
}

function selectShowcaseStep(index: number): void {
  activeStepIndex.value = index
}

function toggleShowcaseAuto(): void {
  showcaseAutoPaused.value = !showcaseAutoPaused.value
  runStepProgress()
}

watch(activeStepIndex, () => {
  window.requestAnimationFrame(() => runStepProgress())
})

// 3. Expense Ledger Filter (Bobbin Segmented Pill Switch)
const expenseFilter = ref<'all' | 'planned' | 'paid'>('all')

const filteredExpenses = computed(() => {
  if (expenseFilter.value === 'all') return siteStore.expenses
  return siteStore.expenses.filter((item) => item.status === expenseFilter.value)
})

const storyParagraphs = computed(() => {
  const raw = siteStore.settings?.story_body?.trim()
  if (!raw) return []
  return raw
    .split(/\n{2,}/)
    .map((p) => p.trim())
    .filter(Boolean)
})

// 4. Trust Cards (Bobbin Section 7 Dark Band)
const trustPillars = [
  {
    icon: ShieldCheckIcon,
    title: 'Manual Verification',
    description:
      'Every receipt is checked directly against receiving GCash, Maya, or bank histories before counting toward public progress.',
  },
  {
    icon: LockClosedIcon,
    title: 'Private Receipts',
    description:
      'Uploaded screenshots, PDFs, reference numbers, and donor emails stay privately stored outside public web directories.',
  },
  {
    icon: DocumentCheckIcon,
    title: 'Itemized Ledger',
    description:
      'Planned graduation expenses and actual paid disbursements are published clearly alongside verified net contributions.',
  },
  {
    icon: EyeSlashIcon,
    title: 'Consent-First Privacy',
    description:
      'No visitor login required. Public recognition on the Supporters Wall is strictly opt-in and off by default.',
  },
]

// 5. FAQ Accordion Items (Bobbin Section 11 Luminous Gold Band)
const faqItems = [
  {
    question: 'How are donations verified before counting toward the goal?',
    answer:
      'After you send a voluntary transfer via GCash, Maya, or bank transfer and submit your receipt on the Donate page, your submission is marked "Awaiting Verification". The site owner checks the actual receiving account balance and transfer reference before changing the status to "Payment Verified". Only verified transfers are added to the public fundraising total.',
  },
  {
    question: 'Do I need to create an account to contribute?',
    answer:
      'No. Visitors can read the full graduation story, inspect itemized expenses, and submit voluntary contributions with zero sign-up or password required. This is a single-owner personal solicitation website—never a multi-user crowdfunding marketplace.',
  },
  {
    question: 'Are my payment receipt and contact details kept private?',
    answer:
      'Yes. Uploaded receipt files, transfer reference numbers, private donor messages, and optional email addresses are stored privately outside the public web root and are accessible only to the owner for manual verification and record-keeping.',
  },
  {
    question: 'Can I stay anonymous or keep my name off the Supporters Wall?',
    answer:
      'Absolutely. Public supporter recognition is off by default. Even if you share your name for the owner’s private thank-you record, your name and verified amount only appear on the Supporters Wall if you explicitly check the public recognition consent box.',
  },
  {
    question: 'What happens if an accidental duplicate transfer needs to be refunded?',
    answer:
      'If a verified contribution is returned in full, the owner records a full refund with an explicit reason. The contribution moves to "Refunded", is immediately deducted from the net fundraising total, and remains permanently logged in the audit trail.',
  },
]

function expenseCompletionPercent(planned: string, actual: string | null): number {
  const p = Number(planned)
  const a = actual !== null ? Number(actual) : 0
  if (!Number.isFinite(p) || p <= 0 || !Number.isFinite(a) || a <= 0) return 0
  return Math.min(100, Math.round((a / p) * 100))
}

function getInitials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'S'
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase()
}

function scrollSupporters(direction: -1 | 1): void {
  const track = supportersTrackRef.value
  if (!track) return
  track.scrollBy({
    left: direction * 360,
    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
  })
}

let cleanupAmbient: (() => void) | undefined

useGsapScope(pageRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
  animateScrollReveals(root, reducedMotion)
  animateStaggerGroups(root, reducedMotion)
  cleanupAmbient = animateAmbientFloat(root, reducedMotion)
})

onMounted(() => {
  void siteStore.loadPublicOverview()
  startHeroCycle()
  window.requestAnimationFrame(() => runStepProgress())
})

onUnmounted(() => {
  stopHeroCycle()
  stepProgressTween?.kill()
  cleanupAmbient?.()
})
</script>

<template>
  <div ref="pageRef" class="w-full">
    <!-- ====================================================================
         BAND 1: FULL-BLEED ATMOSPHERIC DARK HERO + BEVELED REFRACTIVE GLASS
         ==================================================================== -->
    <section
      aria-label="Graduation fundraiser overview"
      class="bobbin-hero-bg relative overflow-hidden text-on-primary"
      @mouseenter="stopHeroCycle"
      @mouseleave="startHeroCycle"
    >
      <div class="bobbin-hero-grid pointer-events-none absolute inset-0" aria-hidden="true" />

      <div class="relative mx-auto max-w-7xl px-5 pt-16 pb-20 sm:px-8 sm:pt-22 sm:pb-28 lg:px-12 lg:pt-24 lg:pb-30">
        <!-- Load Error Banner -->
        <div
          v-if="siteStore.error"
          role="alert"
          class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-status-rejected-fg/40 bg-status-rejected-bg/95 p-4 text-sm text-status-rejected-fg"
        >
          <span>{{ siteStore.error }}</span>
          <button
            type="button"
            class="inline-flex min-h-10 items-center rounded-full bg-ink-dark px-4 text-xs font-bold text-on-primary focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
            @click="siteStore.loadPublicOverview()"
          >
            Retry
          </button>
        </div>

        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-14">
          <!-- Left Display Typography & Pill CTAs -->
          <div class="space-y-6 lg:col-span-7">
            <div data-gsap="hero-item" class="inline-flex items-center gap-3">
              <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/18 bg-on-primary/8 px-3.5 py-1.5 text-xs font-medium text-dark-muted">
                <span class="h-1.5 w-1.5 rounded-full bg-luminous-gold" aria-hidden="true" />
                <span>Personal Graduation Solicitation</span>
              </span>
              <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-on-primary/18 bg-on-primary/8 text-dark-muted transition-colors hover:border-luminous-gold/60 hover:text-luminous-gold focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
                :aria-label="heroCyclePaused ? 'Resume headline rotation' : 'Pause headline rotation'"
                @click="toggleHeroCycle"
              >
                <PlayIcon v-if="heroCyclePaused" class="h-3.5 w-3.5" aria-hidden="true" />
                <PauseIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
              </button>
            </div>

            <!-- Bobbin-Inspired Stacked Sans + Luminous Gold Editorial Serif Headline -->
            <h1 data-gsap="hero-item" class="space-y-1">
              <span class="block font-sans text-4xl leading-[1.04] font-normal tracking-[-0.03em] text-on-primary sm:text-6xl lg:text-[4.25rem]">
                <span>{{ currentHeroPhrase }}</span>
                <span
                  aria-hidden="true"
                  class="cursor-blink ml-1 inline-block font-light text-luminous-gold"
                >|</span>
              </span>
              <span class="block font-editorial text-4xl leading-[1.04] font-normal tracking-[-0.025em] text-luminous-gold sm:text-6xl lg:text-[4.35rem]">
                {{ siteStore.settings?.site_title || 'My Graduation Journey' }}.
              </span>
            </h1>

            <p
              data-gsap="hero-item"
              class="max-w-[54ch] text-base leading-relaxed text-dark-muted sm:text-lg"
            >
              {{
                siteStore.settings?.tagline ||
                'A sincere, transparent personal effort to fund essential graduation expenses with voluntary support from family, mentors, and friends.'
              }}
            </p>

            <!-- Bobbin Pill CTAs -->
            <div data-gsap="hero-item" class="flex flex-wrap items-center gap-3.5 pt-2">
              <RouterLink
                to="/donate"
                class="btn-bobbin-gold group inline-flex min-h-13 items-center gap-2.5 rounded-full px-7 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none sm:text-base"
              >
                <span>Support my graduation</span>
                <ArrowRightIcon
                  class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                  aria-hidden="true"
                />
              </RouterLink>

              <a
                href="#story"
                class="btn-bobbin-ghost-dark inline-flex min-h-13 items-center rounded-full px-6 text-sm font-medium transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none sm:text-base"
              >
                Read my story
              </a>
            </div>

            <!-- Quiet Reassurance Meta Line -->
            <p
              data-gsap="hero-item"
              class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-xs text-dark-subtle"
            >
              <span class="inline-flex items-center gap-1.5">
                <CheckCircleIcon class="h-4 w-4 text-luminous-gold" aria-hidden="true" />
                <span>GCash, Maya &amp; Bank transfer</span>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <CheckCircleIcon class="h-4 w-4 text-luminous-gold" aria-hidden="true" />
                <span>No donor account needed</span>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <CheckCircleIcon class="h-4 w-4 text-luminous-gold" aria-hidden="true" />
                <span>Receipts kept strictly private</span>
              </span>
            </p>
          </div>

          <!-- Right Refractive Beveled Glass Progress Card -->
          <div data-gsap="hero-card" class="lg:col-span-5" aria-labelledby="progress-heading">
            <h2 id="progress-heading" class="sr-only">Verified Fundraising Progress</h2>
            <ProgressBar
              variant="hero-glass"
              :total-raised="siteStore.progress?.total_raised ?? '0.00'"
              :goal-amount="siteStore.progress?.goal_amount ?? '30000.00'"
              :remaining-goal="siteStore.progress?.remaining_goal ?? '30000.00'"
              :progress-percent="siteStore.progress?.progress_percent ?? 0"
              :verified-count="siteStore.progress?.verified_count ?? 0"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 2: INTERACTIVE TRANSPARENCY SHOWCASE (BOBBIN SECTION 2 PATTERN)
         ==================================================================== -->
    <section
      id="how-it-works"
      aria-labelledby="how-heading"
      class="mx-auto max-w-7xl px-5 py-20 sm:px-8 sm:py-26 lg:px-12"
      @mouseenter="showcaseHovering = true; runStepProgress()"
      @mouseleave="showcaseHovering = false; runStepProgress()"
      @focusin="showcaseHovering = true; runStepProgress()"
      @focusout="showcaseHovering = false; runStepProgress()"
    >
      <div data-gsap="reveal" class="mx-auto max-w-2xl text-center">
        <p class="eyebrow text-accent">How It Works</p>
        <h2
          id="how-heading"
          class="mt-3 font-editorial text-4xl leading-[1.06] font-normal text-foreground sm:text-5xl"
        >
          Transparent from transfer to graduation.
        </h2>
        <p class="mt-4 text-base text-muted-foreground sm:text-lg">
          Every contribution follows a simple four-step verification flow so you always know how gifts are confirmed and spent.
        </p>
      </div>

      <div data-gsap="reveal" class="mt-12 grid grid-cols-1 items-stretch gap-6 lg:grid-cols-12 lg:gap-8">
        <!-- Left Accordion Stack -->
        <div class="flex flex-col gap-3 lg:col-span-5">
          <div class="flex items-center justify-between px-1 pb-1">
            <span class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              Verification Flow
            </span>
            <button
              type="button"
              class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-border bg-card px-3 text-xs font-bold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              @click="toggleShowcaseAuto"
            >
              <PlayIcon v-if="showcaseAutoPaused" class="h-3.5 w-3.5" aria-hidden="true" />
              <PauseIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
              <span>{{ showcaseAutoPaused ? 'Resume cycle' : 'Pause cycle' }}</span>
            </button>
          </div>

          <div
            v-for="(step, idx) in showcaseSteps"
            :key="step.id"
            class="bento-card relative overflow-hidden rounded-[22px] transition-all duration-300"
            :class="
              activeStepIndex === idx
                ? 'border-ink-dark/20 shadow-md'
                : 'opacity-85 hover:opacity-100'
            "
          >
            <button
              type="button"
              :aria-expanded="activeStepIndex === idx"
              class="flex w-full items-start justify-between gap-3 p-5 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:p-6"
              @click="selectShowcaseStep(idx)"
            >
              <div class="space-y-1">
                <p class="font-mono text-[11px] font-medium tracking-wider text-accent uppercase">
                  {{ step.stepNumber }} · {{ step.eyebrow }}
                </p>
                <h3 class="font-sans text-base font-bold tracking-tight text-foreground sm:text-lg">
                  {{ step.title }}
                </h3>
              </div>
              <span
                class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors"
                :class="
                  activeStepIndex === idx
                    ? 'bg-luminous-gold text-ink-dark'
                    : 'bg-muted text-muted-foreground'
                "
              >
                {{ idx + 1 }}
              </span>
            </button>

            <div v-if="activeStepIndex === idx" class="px-5 pb-6 sm:px-6">
              <p class="text-sm leading-relaxed text-muted-foreground">
                {{ step.summary }}
              </p>
              <ul class="mt-4 space-y-2.5 text-sm text-foreground">
                <li
                  v-for="(bullet, bIdx) in step.bullets"
                  :key="bIdx"
                  class="flex items-start gap-2.5"
                >
                  <span
                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-luminous-gold text-ink-dark"
                    aria-hidden="true"
                  >
                    <CheckCircleIcon class="h-3.5 w-3.5" />
                  </span>
                  <span>{{ bullet }}</span>
                </li>
              </ul>
            </div>

            <!-- GSAP Animated Bottom Progress Bar on Active Step -->
            <div
              v-if="activeStepIndex === idx"
              class="h-1 w-full bg-muted"
              aria-hidden="true"
            >
              <div
                ref="stepProgressBarRef"
                class="h-full w-full bg-luminous-gold"
              />
            </div>
          </div>
        </div>

        <!-- Right Interactive Live Preview Stage -->
        <div class="flex flex-col justify-between rounded-[28px] border border-border/80 bg-muted/65 p-6 sm:p-9 lg:col-span-7">
          <div class="flex items-center justify-between gap-2 border-b border-border/70 pb-4">
            <div class="flex items-center gap-2">
              <span class="h-2.5 w-2.5 rounded-full bg-ink-dark/25" aria-hidden="true" />
              <span class="h-2.5 w-2.5 rounded-full bg-ink-dark/25" aria-hidden="true" />
              <span class="h-2.5 w-2.5 rounded-full bg-luminous-gold" aria-hidden="true" />
            </div>
            <span class="font-mono text-xs text-muted-foreground">
              Step {{ activeStep.stepNumber }} of 04 — {{ activeStep.eyebrow }}
            </span>
          </div>

          <!-- Dynamic Step Preview Canvas -->
          <div class="my-auto py-8">
            <!-- Step 1 Preview: Manual Channels -->
            <div v-if="activeStep.id === 'channels'" class="space-y-4">
              <div class="bento-card rounded-[22px] p-6">
                <p class="eyebrow text-accent">Supported Manual Channels</p>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                  <div class="rounded-2xl bg-surface-subtle p-4">
                    <WalletIcon class="h-6 w-6 text-foreground" aria-hidden="true" />
                    <p class="mt-3 text-sm font-bold text-foreground">GCash</p>
                    <p class="mt-1 text-xs text-muted-foreground">Instant mobile e-wallet transfer + QR</p>
                  </div>
                  <div class="rounded-2xl bg-surface-subtle p-4">
                    <WalletIcon class="h-6 w-6 text-foreground" aria-hidden="true" />
                    <p class="mt-3 text-sm font-bold text-foreground">Maya</p>
                    <p class="mt-1 text-xs text-muted-foreground">Direct Maya number &amp; QR option</p>
                  </div>
                  <div class="rounded-2xl bg-surface-subtle p-4">
                    <BuildingLibraryIcon class="h-6 w-6 text-foreground" aria-hidden="true" />
                    <p class="mt-3 text-sm font-bold text-foreground">Bank Transfer</p>
                    <p class="mt-1 text-xs text-muted-foreground">InstaPay / PESONet account details</p>
                  </div>
                </div>
              </div>
              <div class="flex items-center justify-between rounded-2xl bg-luminous-gold px-5 py-4 text-ink-dark">
                <p class="text-sm font-bold">Zero platform deductions—100% goes to graduation expenses.</p>
                <RouterLink
                  to="/donate"
                  class="shrink-0 rounded-full bg-ink-dark px-4 py-2 text-xs font-bold text-on-primary transition-colors hover:bg-primary"
                >
                  Open Donate
                </RouterLink>
              </div>
            </div>

            <!-- Step 2 Preview: Confirmation Code & Private Receipt -->
            <div v-else-if="activeStep.id === 'receipt'" class="bento-card space-y-5 rounded-[22px] p-6 sm:p-7">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <StatusBadge status="processing" />
                <span class="font-mono text-xs text-muted-foreground">Private Receipt Storage</span>
              </div>
              <div class="rounded-2xl bg-luminous-gold-soft p-5">
                <p class="eyebrow text-accent">Sample Tracking Code</p>
                <p class="mt-1.5 font-mono text-2xl font-medium tracking-wide text-foreground">
                  MGJ-2026-84K9
                </p>
                <p class="mt-2 text-xs text-muted-foreground">
                  Generated automatically after uploading JPG, PNG, WebP, or PDF proof (up to 5 MB).
                </p>
              </div>
              <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl bg-surface-subtle p-3.5">
                  <p class="font-bold text-foreground">No Login Needed</p>
                  <p class="mt-1 text-muted-foreground">Submit directly without registering.</p>
                </div>
                <div class="rounded-xl bg-surface-subtle p-3.5">
                  <p class="font-bold text-foreground">Private by Default</p>
                  <p class="mt-1 text-muted-foreground">Receipts never appear publicly.</p>
                </div>
              </div>
            </div>

            <!-- Step 3 Preview: Manual Verification Transition -->
            <div v-else-if="activeStep.id === 'verification'" class="bento-card space-y-5 rounded-[22px] p-6 sm:p-7">
              <p class="eyebrow text-accent">Owner Verification Lifecycle</p>
              <div class="space-y-3">
                <div class="flex items-center justify-between rounded-2xl border border-border/70 bg-surface-subtle p-4">
                  <div>
                    <p class="text-sm font-bold text-foreground">1. Proof Uploaded</p>
                    <p class="text-xs text-muted-foreground">Excluded from public total while pending review</p>
                  </div>
                  <StatusBadge status="processing" />
                </div>
                <div class="flex items-center justify-between rounded-2xl border border-status-verified-fg/25 bg-status-verified-bg/60 p-4">
                  <div>
                    <p class="text-sm font-bold text-foreground">2. Confirmed in Account</p>
                    <p class="text-xs text-muted-foreground">Added to verified total + immutable audit log</p>
                  </div>
                  <StatusBadge status="verified" />
                </div>
              </div>
            </div>

            <!-- Step 4 Preview: Live Budget Snapshot -->
            <div v-else class="bento-card space-y-5 rounded-[22px] p-6 sm:p-7">
              <p class="eyebrow text-accent">Live Public Ledger Snapshot</p>
              <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-surface-subtle p-5">
                  <dt class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
                    Planned Budget
                  </dt>
                  <dd class="mt-1.5 font-mono text-2xl font-medium text-foreground tabular-nums">
                    {{ formatPhp(siteStore.expenseSummary.planned_total) }}
                  </dd>
                </div>
                <div class="rounded-2xl bg-luminous-gold p-5 text-ink-dark">
                  <dt class="text-xs font-bold tracking-wider uppercase opacity-80">
                    Actual Paid
                  </dt>
                  <dd class="mt-1.5 font-mono text-2xl font-medium tabular-nums">
                    {{ formatPhp(siteStore.expenseSummary.actual_paid_total) }}
                  </dd>
                </div>
              </dl>
              <p class="text-xs leading-relaxed text-muted-foreground">
                Showing {{ siteStore.expenses.length }} published graduation expense
                {{ siteStore.expenses.length === 1 ? 'item' : 'items' }} reconciled directly against the fundraising goal.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border/70 pt-4 text-xs text-muted-foreground">
            <span>Ready to contribute or check account details?</span>
            <RouterLink
              to="/donate"
              class="group inline-flex items-center gap-1.5 font-bold text-foreground underline underline-offset-4"
            >
              <span>Go to Donate page</span>
              <ArrowRightIcon
                class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5"
                aria-hidden="true"
              />
            </RouterLink>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 3: PERSONAL GRADUATION LETTER (BOBBIN SECTION 12 EDITORIAL SPLIT)
         ==================================================================== -->
    <section
      id="story"
      aria-labelledby="story-heading"
      class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-24 lg:px-12"
    >
      <div class="grid grid-cols-1 items-start gap-12 lg:grid-cols-12 lg:gap-16">
        <!-- Left Personal Narrative with Tilted Decorative Badge -->
        <div data-gsap="reveal" class="space-y-6 lg:col-span-6">
          <div class="relative inline-flex items-center">
            <span
              aria-hidden="true"
              class="absolute -inset-1 rotate-12 rounded-[14px] bg-muted"
            />
            <span
              class="relative flex h-13 w-13 items-center justify-center rounded-[12px] bg-luminous-gold text-ink-dark shadow-xs"
            >
              <AcademicCapIcon class="h-7 w-7" aria-hidden="true" />
            </span>
          </div>

          <div class="space-y-2">
            <p class="eyebrow text-accent">Personal Solicitation Letter</p>
            <h2
              id="story-heading"
              class="font-editorial text-4xl leading-[1.08] font-normal text-foreground sm:text-5xl"
            >
              {{ siteStore.settings?.story_title || 'A Note on My Graduation Journey' }}
            </h2>
          </div>

          <div class="editorial-rule" aria-hidden="true" />

          <div
            v-if="storyParagraphs.length > 0"
            class="max-w-[60ch] space-y-5 text-base leading-[1.75] text-foreground/90"
          >
            <p
              v-for="(paragraph, idx) in storyParagraphs"
              :key="idx"
              class="whitespace-pre-line"
              :class="idx === 0 ? 'editorial-dropcap' : ''"
            >
              {{ paragraph }}
            </p>
          </div>

          <div
            v-else
            class="max-w-[60ch] space-y-5 text-base leading-[1.75] text-foreground/90"
          >
            <p class="editorial-dropcap">
              Thank you for taking a moment to visit this page. Reaching graduation is a milestone built on years of study, late nights, perseverance, and the encouragement of family, mentors, and friends who believed in this dream along the way.
            </p>
            <p>
              To help cover essential graduation requirements transparently, every intended expense is itemized below and every voluntary transfer—via GCash, Maya, or bank transfer—is checked directly against the receiving account before being added to the public fundraising total.
            </p>
          </div>

          <div class="pt-3">
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              With sincere gratitude
            </p>
            <p class="mt-1 font-editorial text-2xl font-medium text-foreground">
              {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
            </p>
          </div>
        </div>

        <!-- Right Owner Portrait Photo Frame -->
        <div data-gsap="reveal" class="lg:col-span-6">
          <div
            v-if="siteStore.settings?.portrait_url"
            class="bento-card relative overflow-hidden rounded-[28px] p-2.5 shadow-(--shadow-elevated)"
          >
            <div class="relative overflow-hidden rounded-[22px] bg-surface-subtle">
              <img
                :src="siteStore.settings.portrait_url"
                :alt="siteStore.settings.owner_display_name || 'Graduation fundraiser owner portrait'"
                class="aspect-4/5 w-full object-cover object-top"
              />
              <div
                v-if="siteStore.settings.owner_display_name"
                class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-dark/75 via-ink-dark/20 to-transparent p-5 sm:p-6"
              >
                <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/25 bg-ink-dark/60 px-4 py-1.5 text-xs font-medium text-on-primary backdrop-blur-md">
                  <span class="h-1.5 w-1.5 rounded-full bg-luminous-gold" aria-hidden="true" />
                  <span>{{ siteStore.settings.owner_display_name }}</span>
                </span>
              </div>
            </div>
          </div>

          <div
            v-else
            class="bento-card flex aspect-4/5 flex-col items-center justify-center rounded-[28px] bg-surface-subtle/70 p-8 text-center shadow-(--shadow-card)"
          >
            <span
              class="flex h-16 w-16 items-center justify-center rounded-2xl bg-luminous-gold text-ink-dark shadow-xs"
              aria-hidden="true"
            >
              <PhotoIcon class="h-8 w-8" />
            </span>
            <p class="mt-5 font-editorial text-2xl font-medium text-foreground">
              {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
            </p>
            <p class="mt-2 max-w-xs text-sm leading-relaxed text-muted-foreground">
              Upload your portrait photo in <strong class="text-foreground">Owner Portal → Site Settings</strong> to display it here.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 4: FULL-BLEED OBSIDIAN-NAVY TRUST BAND (BOBBIN SECTION 7)
         ==================================================================== -->
    <section
      aria-labelledby="trust-heading"
      class="bg-ink-dark py-20 text-on-primary sm:py-26"
    >
      <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
        <div data-gsap="reveal" class="mx-auto max-w-2xl text-center">
          <p class="eyebrow text-luminous-gold">Financial Integrity &amp; Privacy</p>
          <h2
            id="trust-heading"
            class="mt-3 font-editorial text-4xl leading-[1.06] font-normal text-on-primary sm:text-5xl"
          >
            Built for honest giving.
          </h2>
          <p class="mt-4 text-base text-dark-muted sm:text-lg">
            Every architectural safeguard exists to protect donors’ privacy and ensure public numbers reflect verified reality.
          </p>
        </div>

        <div
          data-gsap="stagger-group"
          class="mt-14 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4"
        >
          <article
            v-for="pillar in trustPillars"
            :key="pillar.title"
            data-gsap="stagger-item"
            class="bento-dark-card flex flex-col justify-between rounded-[20px] p-7 transition-colors duration-200 hover:border-luminous-gold/45"
          >
            <div>
              <component
                :is="pillar.icon"
                class="h-8 w-8 text-luminous-gold"
                aria-hidden="true"
              />
              <h3 class="mt-6 font-sans text-xl font-bold tracking-tight text-on-primary">
                {{ pillar.title }}
              </h3>
              <p class="mt-3 text-sm leading-relaxed text-dark-muted">
                {{ pillar.description }}
              </p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 5: ITEMIZED EXPENSE LEDGER + LUMINOUS GOLD HIGHLIGHT CARD
         ==================================================================== -->
    <section
      id="expenses"
      aria-labelledby="expenses-heading"
      class="mx-auto max-w-7xl px-5 py-20 sm:px-8 sm:py-26 lg:px-12"
    >
      <div data-gsap="reveal" class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
        <div class="max-w-xl space-y-2.5">
          <p class="eyebrow text-accent">Expense Ledger</p>
          <h2
            id="expenses-heading"
            class="font-editorial text-4xl leading-[1.06] font-normal text-foreground sm:text-5xl"
          >
            Where every contribution goes.
          </h2>
          <p class="text-base text-muted-foreground">
            Compare planned graduation estimates against actual paid costs, updated as expenses are settled.
          </p>
        </div>

        <!-- Bobbin-Inspired Segmented Pill Switch -->
        <div
          role="group"
          aria-label="Filter graduation expenses"
          class="inline-flex rounded-full bg-muted p-1.5"
        >
          <button
            v-for="tab in ([
              { id: 'all', label: 'All Items' },
              { id: 'planned', label: 'Planned' },
              { id: 'paid', label: 'Paid' },
            ] as const)"
            :key="tab.id"
            type="button"
            class="min-h-10 rounded-full px-4 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:px-5 sm:text-sm"
            :class="
              expenseFilter === tab.id
                ? 'bg-card text-foreground shadow-xs'
                : 'text-muted-foreground hover:text-foreground'
            "
            @click="expenseFilter = tab.id"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div data-gsap="reveal" class="mt-10 grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <!-- Main Ledger Column -->
        <div class="lg:col-span-8">
          <EmptyState
            v-if="!siteStore.loading && filteredExpenses.length === 0"
            :title="
              siteStore.expenses.length === 0
                ? 'Expense breakdown coming soon'
                : `No ${expenseFilter} expenses yet`
            "
            :description="
              siteStore.expenses.length === 0
                ? 'Itemized graduation expenses will appear here once published from the owner portal.'
                : 'Switch back to All Items to view the complete graduation budget.'
            "
          />

          <div v-else-if="filteredExpenses.length > 0">
            <!-- Desktop White Bento Table -->
            <div class="bento-card hidden overflow-hidden rounded-[24px] md:block">
              <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-border/70 bg-surface-subtle text-xs font-bold tracking-wider text-muted-foreground uppercase">
                  <tr>
                    <th scope="col" class="px-6 py-4">Expense Item</th>
                    <th scope="col" class="px-5 py-4 text-right">Planned</th>
                    <th scope="col" class="px-5 py-4 text-right">Actual Paid</th>
                    <th scope="col" class="px-6 py-4">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                  <tr
                    v-for="item in filteredExpenses"
                    :key="item.id"
                    class="transition-colors hover:bg-surface-subtle/60"
                  >
                    <td class="px-6 py-4.5 align-top">
                      <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                        {{ item.category_name }}
                      </p>
                      <p class="mt-0.5 font-bold text-foreground">{{ item.title }}</p>
                      <p v-if="item.description" class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        {{ item.description }}
                      </p>
                      <div
                        v-if="item.status === 'paid' && item.actual_amount !== null"
                        class="mt-2.5 flex items-center gap-2"
                      >
                        <div class="h-1.5 w-28 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                          <div
                            class="h-full rounded-full bg-status-verified-fg"
                            :style="{ width: `${expenseCompletionPercent(item.planned_amount, item.actual_amount)}%` }"
                          />
                        </div>
                        <span class="font-mono text-[11px] text-muted-foreground tabular-nums">
                          {{ expenseCompletionPercent(item.planned_amount, item.actual_amount) }}% of plan
                        </span>
                      </div>
                    </td>
                    <td class="px-5 py-4.5 text-right align-top font-mono text-foreground tabular-nums">
                      {{ formatPhp(item.planned_amount) }}
                    </td>
                    <td class="px-5 py-4.5 text-right align-top font-mono font-medium text-foreground tabular-nums">
                      {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                    </td>
                    <td class="px-6 py-4.5 align-top">
                      <span
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-0.5 text-xs font-bold whitespace-nowrap"
                        :class="
                          item.status === 'paid'
                            ? 'border-status-verified-fg/25 bg-status-verified-bg text-status-verified-fg'
                            : 'border-border bg-muted text-muted-foreground'
                        "
                      >
                        <CheckCircleIcon v-if="item.status === 'paid'" class="h-3.5 w-3.5" aria-hidden="true" />
                        <ClockIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ item.status === 'paid' ? 'Paid' : 'Planned' }}</span>
                      </span>
                      <p v-if="item.incurred_at" class="mt-1 text-xs text-muted-foreground">
                        {{ formatManilaDate(item.incurred_at) }}
                      </p>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Mobile White Bento Cards -->
            <div class="space-y-3.5 md:hidden">
              <article
                v-for="item in filteredExpenses"
                :key="item.id"
                class="bento-card rounded-[22px] p-5"
              >
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                      {{ item.category_name }}
                    </p>
                    <h3 class="mt-0.5 font-sans text-base font-bold text-foreground">{{ item.title }}</h3>
                  </div>
                  <span
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                    :class="
                      item.status === 'paid'
                        ? 'border-status-verified-fg/25 bg-status-verified-bg text-status-verified-fg'
                        : 'border-border bg-muted text-muted-foreground'
                    "
                  >
                    <CheckCircleIcon v-if="item.status === 'paid'" class="h-3.5 w-3.5" aria-hidden="true" />
                    <ClockIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ item.status === 'paid' ? 'Paid' : 'Planned' }}</span>
                  </span>
                </div>
                <p v-if="item.description" class="mt-2 text-xs leading-relaxed text-muted-foreground">
                  {{ item.description }}
                </p>
                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-border/70 pt-3 text-xs">
                  <div>
                    <dt class="text-muted-foreground">Planned</dt>
                    <dd class="mt-0.5 font-mono font-medium text-foreground tabular-nums">
                      {{ formatPhp(item.planned_amount) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-muted-foreground">Actual Paid</dt>
                    <dd class="mt-0.5 font-mono font-medium text-foreground tabular-nums">
                      {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                    </dd>
                  </div>
                </dl>
              </article>
            </div>
          </div>
        </div>

        <!-- Luminous Gold Summary Column (Bobbin Highlight Column Pattern) -->
        <aside class="rounded-[24px] bg-luminous-gold p-7 text-ink-dark shadow-sm lg:sticky lg:top-24 lg:col-span-4">
          <p class="eyebrow text-ink-dark/75">Financial Summary</p>
          <h3 class="mt-2 font-editorial text-3xl font-normal text-ink-dark">
            Goal &amp; Budget Snapshot
          </h3>

          <dl class="mt-6 space-y-4 border-t border-ink-dark/15 pt-5">
            <div class="flex items-baseline justify-between gap-2">
              <dt class="text-sm font-medium text-ink-dark/80">Planned Budget</dt>
              <dd class="font-mono text-lg font-bold tabular-nums">
                {{ formatPhp(siteStore.expenseSummary.planned_total) }}
              </dd>
            </div>
            <div class="flex items-baseline justify-between gap-2">
              <dt class="text-sm font-medium text-ink-dark/80">Actual Paid</dt>
              <dd class="font-mono text-lg font-bold tabular-nums">
                {{ formatPhp(siteStore.expenseSummary.actual_paid_total) }}
              </dd>
            </div>
            <div class="flex items-baseline justify-between gap-2 border-t border-ink-dark/15 pt-4">
              <dt class="text-sm font-bold">Verified Raised</dt>
              <dd class="font-mono text-xl font-bold tabular-nums">
                {{ formatPhp(siteStore.progress?.total_raised ?? '0.00') }}
              </dd>
            </div>
          </dl>

          <RouterLink
            to="/donate"
            class="btn-bobbin-dark group mt-7 flex min-h-12 w-full items-center justify-center gap-2 rounded-full px-6 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-ink-dark focus-visible:ring-offset-2 focus-visible:ring-offset-luminous-gold focus-visible:outline-none"
          >
            <span>Help cover these costs</span>
            <ArrowRightIcon
              class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
              aria-hidden="true"
            />
          </RouterLink>
        </aside>
      </div>
    </section>

    <!-- ====================================================================
         BAND 6: CONSENT-AWARE SUPPORTERS (BOBBIN HORIZONTAL SNAP CARDS)
         ==================================================================== -->
    <section
      id="supporters"
      aria-labelledby="supporters-heading"
      class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-22 lg:px-12"
    >
      <div data-gsap="reveal" class="flex flex-wrap items-end justify-between gap-6">
        <div class="max-w-xl space-y-2.5">
          <p class="eyebrow text-accent">With Gratitude</p>
          <h2
            id="supporters-heading"
            class="font-editorial text-4xl leading-[1.06] font-normal text-foreground sm:text-5xl"
          >
            Verified supporters.
          </h2>
          <p class="text-base text-muted-foreground">
            Only verified contributions whose donors explicitly opted into public recognition appear here. Anonymous and private gifts are always respected.
          </p>
        </div>

        <div v-if="siteStore.supporters.length > 0" class="flex items-center gap-2.5">
          <button
            type="button"
            aria-label="Scroll supporters left"
            class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-border bg-card text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="scrollSupporters(-1)"
          >
            <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
          </button>
          <button
            type="button"
            aria-label="Scroll supporters right"
            class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-luminous-gold text-ink-dark transition-colors hover:bg-luminous-gold-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="scrollSupporters(1)"
          >
            <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
          </button>
        </div>
      </div>

      <div data-gsap="reveal" class="mt-10">
        <EmptyState
          v-if="!siteStore.loading && siteStore.supporters.length === 0"
          title="No public supporter listings yet"
          description="Verified supporters who opt into public recognition will appear here with heartfelt gratitude."
        />

        <ul
          v-else-if="siteStore.supporters.length > 0"
          ref="supportersTrackRef"
          class="flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4"
        >
          <li
            v-for="supporter in siteStore.supporters"
            :key="supporter.reference_code"
            class="bento-card flex w-[84vw] max-w-md shrink-0 snap-start flex-col justify-between gap-6 rounded-[24px] p-7 sm:w-96"
          >
            <div class="space-y-3">
              <span class="inline-flex items-center gap-1.5 rounded-full bg-status-verified-bg px-3 py-1 text-xs font-bold text-status-verified-fg">
                <CheckCircleIcon class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Verified Contribution</span>
              </span>
              <p class="font-editorial text-2xl leading-snug font-normal text-foreground">
                Thank you for contributing
                <span class="font-mono text-xl font-medium tabular-nums">
                  {{ formatPhp(supporter.verified_amount) }}
                </span>
                toward graduation.
              </p>
            </div>

            <div class="flex items-center gap-3.5 border-t border-border/70 pt-4">
              <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-luminous-gold font-editorial text-base font-bold text-ink-dark"
                aria-hidden="true"
              >
                {{ getInitials(supporter.display_name) }}
              </span>
              <div class="min-w-0">
                <p class="truncate text-sm font-bold text-foreground">
                  {{ supporter.display_name }}
                </p>
                <p class="text-xs text-muted-foreground">
                  Verified {{ formatManilaDate(supporter.verified_at) }}
                </p>
              </div>
            </div>
          </li>
        </ul>
      </div>
    </section>

    <!-- ====================================================================
         BAND 7: FULL-BLEED LUMINOUS GOLD FAQ BAND (BOBBIN SECTION 11)
         ==================================================================== -->
    <section
      id="faq"
      aria-labelledby="faq-heading"
      class="bg-luminous-gold py-20 text-ink-dark sm:py-26"
    >
      <div class="mx-auto max-w-4xl px-5 sm:px-8">
        <div data-gsap="reveal" class="text-center">
          <p class="eyebrow text-ink-dark/70">Questions &amp; Answers</p>
          <h2
            id="faq-heading"
            class="mt-3 font-editorial text-4xl leading-[1.06] font-normal text-ink-dark sm:text-5xl"
          >
            Frequently asked questions.
          </h2>
        </div>

        <div data-gsap="stagger-group" class="mt-12 space-y-2.5">
          <details
            v-for="(item, idx) in faqItems"
            :key="idx"
            data-gsap="stagger-item"
            class="faq-item group"
          >
            <summary
              class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-[20px] px-6 py-5 text-left font-sans text-base font-bold text-ink-dark transition-colors hover:bg-card/35 focus-visible:ring-2 focus-visible:ring-ink-dark focus-visible:outline-none sm:px-8 sm:text-lg"
            >
              <span>{{ item.question }}</span>
              <ChevronDownIcon
                class="h-5 w-5 shrink-0 transition-transform duration-200 group-open:rotate-180"
                aria-hidden="true"
              />
            </summary>
            <div class="px-6 pt-1 pb-7 text-sm leading-relaxed text-ink-dark/85 sm:px-8 sm:text-base">
              {{ item.answer }}
            </div>
          </details>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 8: CLOSING ANIMATED CTA (BOBBIN SECTION 13 + GSAP AMBIENT PILLS)
         ==================================================================== -->
    <section
      aria-labelledby="contact-heading"
      data-gsap="ambient-stage"
      class="relative overflow-hidden bg-background py-24 sm:py-30"
    >
      <!-- Subtle GSAP-Drifting Luminous Gold Geometric Shapes (Paused Offscreen & Reduced Motion) -->
      <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div
          data-gsap="ambient-shape"
          class="absolute -top-8 left-[6%] h-28 w-56 rounded-full bg-luminous-gold/50"
        />
        <div
          data-gsap="ambient-shape"
          class="absolute top-1/4 -right-10 h-36 w-36 rounded-full bg-luminous-gold/45"
        />
        <div
          data-gsap="ambient-shape"
          class="absolute -bottom-10 left-[18%] h-32 w-64 rounded-full bg-luminous-gold/40"
        />
        <div
          data-gsap="ambient-shape"
          class="absolute right-[16%] bottom-8 h-24 w-48 rounded-full bg-luminous-gold/50"
        />
      </div>

      <div class="relative mx-auto max-w-4xl space-y-14 px-5 sm:px-8">
        <!-- Relocated "Why This Site Exists" Quote & Milestone Card -->
        <div
          data-gsap="reveal"
          class="bobbin-hero-bg relative overflow-hidden rounded-[28px] p-8 text-left text-on-primary shadow-(--shadow-elevated) sm:p-11"
        >
          <div class="bobbin-hero-grid pointer-events-none absolute inset-0" aria-hidden="true" />
          <div class="relative space-y-7">
            <p class="eyebrow text-luminous-gold">Why This Site Exists</p>
            <blockquote class="font-editorial text-2xl leading-snug font-normal italic text-on-primary sm:text-3xl">
              “Every milestone is carried forward by the kindness, faith, and generosity of the people around us.”
            </blockquote>
            <div class="flex flex-wrap gap-2.5 pt-1">
              <span class="rounded-full border border-on-primary/25 bg-on-primary/10 px-4 py-2 text-xs font-medium text-on-primary backdrop-blur-sm">
                {{ formatPhp(siteStore.progress?.goal_amount ?? '30000.00') }} Graduation Goal
              </span>
              <span class="rounded-full border border-on-primary/25 bg-on-primary/10 px-4 py-2 text-xs font-medium text-on-primary backdrop-blur-sm">
                {{ siteStore.progress?.verified_count ?? 0 }} Verified
                {{ (siteStore.progress?.verified_count ?? 0) === 1 ? 'Contribution' : 'Contributions' }}
              </span>
              <span class="rounded-full border border-on-primary/25 bg-on-primary/10 px-4 py-2 text-xs font-medium text-on-primary backdrop-blur-sm">
                {{ siteStore.expenses.length }} Published Expense
                {{ siteStore.expenses.length === 1 ? 'Item' : 'Items' }}
              </span>
              <span class="rounded-full border border-luminous-gold/50 bg-luminous-gold/15 px-4 py-2 text-xs font-medium text-luminous-gold backdrop-blur-sm">
                100% Manual Verification
              </span>
            </div>
          </div>
        </div>

        <div data-gsap="reveal" class="mx-auto max-w-3xl text-center">
          <p class="eyebrow text-accent">Thank You for Walking With Me</p>
          <h2
            id="contact-heading"
            class="mt-3 font-editorial text-4xl leading-[1.06] font-normal text-foreground sm:text-6xl"
          >
            Every verified gift brings graduation closer.
          </h2>
          <p class="mx-auto mt-5 max-w-[56ch] text-base leading-relaxed text-muted-foreground sm:text-lg">
            {{
              siteStore.settings?.contact_note ||
              'Every contribution — whether financial support or kind words of encouragement — means so much. If you have questions about a transfer or reference code, please reach out directly.'
            }}
          </p>

          <div class="mt-9 flex flex-wrap items-center justify-center gap-3.5">
            <RouterLink
              to="/donate"
              class="btn-bobbin-dark group inline-flex min-h-14 items-center gap-2.5 rounded-full px-8 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:text-base"
            >
              <span>Support my graduation today</span>
              <ArrowRightIcon
                class="h-4 w-4 text-luminous-gold transition-transform duration-200 group-hover:translate-x-1"
                aria-hidden="true"
              />
            </RouterLink>

            <a
              v-if="siteStore.settings?.contact_email"
              :href="`mailto:${siteStore.settings.contact_email}`"
              class="glass-pill inline-flex min-h-14 items-center gap-2 rounded-full px-6 text-sm font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <EnvelopeIcon class="h-4 w-4 text-accent" aria-hidden="true" />
              <span>{{ siteStore.settings.contact_email }}</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
