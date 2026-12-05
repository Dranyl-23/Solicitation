<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import {
  AcademicCapIcon,
  ArrowUpRightIcon,
  CheckCircleIcon,
  CheckIcon,
  ChevronDownIcon,
  ClockIcon,
  DocumentCheckIcon,
  DocumentTextIcon,
  EyeSlashIcon,
  LockClosedIcon,
  PauseIcon,
  PlayIcon,
  ShieldCheckIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import { buildApiUrl } from '@/api/http'
import DocumentPreviewModal, { type DocumentMetaBadge } from '@/components/DocumentPreviewModal.vue'
import EmptyState from '@/components/EmptyState.vue'
import {
  animateHeroEntrance,
  animateNumericValue,
  animateScrollReveals,
  animateStaggerGroups,
  prefersReducedMotion,
  useGsapScope,
} from '@/composables/useGsapMotion'
import { useSiteStore } from '@/stores/site'
import type { PublicExpenseItem } from '@/types/domain'
import { formatManilaDate, formatPhp } from '@/utils/format'

const siteStore = useSiteStore()
const pageRef = ref<HTMLElement | null>(null)
const capIllustrationUrl = '/email/hero-graduation-cap.jpg'
const isPortraitPhoto = ref(false)
const activeProofExpense = ref<PublicExpenseItem | null>(null)

const activeProofMetaBadges = computed<DocumentMetaBadge[]>(() => {
  const exp = activeProofExpense.value
  if (!exp) return []
  const badges: DocumentMetaBadge[] = [
    { label: 'Planned', value: formatPhp(exp.planned_amount) },
  ]
  if (exp.actual_amount !== null) {
    badges.push({ label: 'Paid', value: formatPhp(exp.actual_amount), tone: 'verified' })
  }
  if (exp.incurred_at) {
    badges.push({ value: formatManilaDate(exp.incurred_at) })
  }
  return badges
})

function handlePortraitLoad(event: Event): void {
  const img = event.target as HTMLImageElement | null
  if (!img || !img.naturalWidth || !img.naturalHeight) return
  isPortraitPhoto.value = img.naturalHeight > img.naturalWidth
}

watch(
  () => siteStore.settings?.portrait_url,
  () => {
    isPortraitPhoto.value = false
  },
)

// Live animated progress percentage for the Hero dark dot-matrix card
const displayPercent = ref(0)
let percentTween: { kill: () => void } | null = null

const clampedProgressPercent = computed(() => {
  const raw = siteStore.progress?.progress_percent ?? 0
  if (!Number.isFinite(raw)) return 0
  return Math.max(0, Math.min(100, raw))
})

watch(
  clampedProgressPercent,
  (nextVal) => {
    percentTween?.kill()
    percentTween = animateNumericValue(displayPercent.value, nextVal, (val) => {
      displayPercent.value = Math.round(val * 10) / 10
    }, 0.9)
  },
  { immediate: true },
)

// Overtake 7x3 Dot Matrix (21 dots representing real fundraising completion)
const dotMatrix = computed(() => {
  const activeCount = Math.round((clampedProgressPercent.value / 100) * 21)
  return Array.from({ length: 21 }, (_, idx) => idx < activeCount)
})

// Overtake 12-bar mini milestone histogram inside Hero dark metric card
const heroHistogramHeights = ['h-4', 'h-3', 'h-5', 'h-6', 'h-9', 'h-11', 'h-10', 'h-6', 'h-5', 'h-4', 'h-6', 'h-4']
const heroHistogramActiveStart = computed(() => {
  const filled = Math.max(1, Math.min(12, Math.round((clampedProgressPercent.value / 100) * 12)))
  return filled
})

// Overtake 9-bar pill indicator inside Growth Bento Card 2
const bentoPillBars = computed(() => {
  const activeCount = Math.max(
    clampedProgressPercent.value > 0 ? 1 : 0,
    Math.min(9, Math.round((clampedProgressPercent.value / 100) * 9)),
  )
  return Array.from({ length: 9 }, (_, idx) => idx < activeCount)
})

// Interactive 01-04 Verification Disciplines (Overtake dark vertical tab list)
const activeSystemIndex = ref(0)
const verificationDisciplines = [
  {
    number: '01',
    label: 'Send Directly',
    badge: 'No Extra Fees',
    headline: 'Send straight to my GCash, Maya, or bank account.',
    description:
      'Copy my account details or scan the QR code inside your own app. No middleman or website takes a cut from your gift.',
    icon: ShieldCheckIcon,
  },
  {
    number: '02',
    label: 'Share Receipt',
    badge: 'Awaiting Verification',
    headline: 'Upload your receipt — no account needed.',
    description:
      'Type the amount you sent and your receipt reference number, then upload a screenshot or PDF. Your receipt stays strictly private, and you get a tracking code right away.',
    icon: LockClosedIcon,
  },
  {
    number: '03',
    label: 'Personal Check',
    badge: 'Manual Owner Check',
    headline: 'I check every transfer against my actual account.',
    description:
      'Your receipt photo helps me find your transfer quickly, and I always check my real wallet or bank balance before confirming any gift.',
    icon: DocumentCheckIcon,
  },
  {
    number: '04',
    label: 'Live Updates',
    badge: 'Payment Verified',
    headline: 'Confirmed gifts update the live progress and expense list.',
    description:
      'Only transfers I personally confirm count toward the PHP 30,000 goal, and your name is only shown publicly if you choose to share it.',
    icon: EyeSlashIcon,
  },
]

const currentDiscipline = computed(
  () => verificationDisciplines[activeSystemIndex.value] ?? verificationDisciplines[0],
)

// Interactive 3-Step Circular Process Wheel (Overtake "3 Simple steps")
const activeWheelIndex = ref(0)
const wheelCycleTick = ref(0)
const wheelContainerRef = ref<HTMLElement | null>(null)
const wheelUserPaused = ref(false)
const wheelHovered = ref(false)
const wheelFocused = ref(false)
const wheelInView = ref(true)
const wheelTabHidden = ref(false)
const wheelReducedMotion = ref(prefersReducedMotion())

const isWheelPaused = computed(
  () =>
    wheelReducedMotion.value ||
    wheelUserPaused.value ||
    wheelHovered.value ||
    wheelFocused.value ||
    !wheelInView.value ||
    wheelTabHidden.value,
)

const simpleSteps = [
  {
    number: '01',
    title: 'Send',
    detail:
      'Pick GCash, Maya, or Bank on the Donate page and send any amount straight from your own app.',
  },
  {
    number: '02',
    title: 'Submit Proof',
    detail:
      'Enter how much you sent, your reference number, and upload your receipt photo to get a tracking code.',
  },
  {
    number: '03',
    title: 'Confirmed Live',
    detail:
      'Once I confirm your transfer in my account, your gift updates the live progress bar.',
  },
]

const currentWheelStep = computed(() => simpleSteps[activeWheelIndex.value] ?? simpleSteps[0])

function selectWheelStep(index: number): void {
  activeWheelIndex.value = index
  wheelCycleTick.value += 1
}

function handleWheelProgressEnd(index: number): void {
  if (index !== activeWheelIndex.value || wheelReducedMotion.value || isWheelPaused.value) {
    return
  }
  activeWheelIndex.value = (activeWheelIndex.value + 1) % simpleSteps.length
  wheelCycleTick.value += 1
}

function toggleWheelPlayback(): void {
  wheelUserPaused.value = !wheelUserPaused.value
}

function handleWheelFocusOut(event: FocusEvent): void {
  const container = wheelContainerRef.value
  const nextFocused = event.relatedTarget as Node | null
  if (!container || !nextFocused || !container.contains(nextFocused)) {
    wheelFocused.value = false
  }
}

let wheelObserver: IntersectionObserver | null = null
let motionMediaQuery: MediaQueryList | null = null

function handleDocumentVisibilityChange(): void {
  wheelTabHidden.value = document.hidden
}

function handleReducedMotionChange(event: MediaQueryListEvent): void {
  wheelReducedMotion.value = event.matches
}

// Lavender marquee items (tucked beneath dark editorial block)
const marqueeTags = [
  'GCash',
  'Maya',
  'Bank Transfer',
  'Personally Checked',
  'Private Receipts',
  'No Extra Fees',
  'Real Expense List',
  'Privacy First',
]

// Expense Ledger Filter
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

// Overtake VS Comparison rows (100% factual scope differentiation)
const typicalPlatformPoints = [
  'Website fees take a cut from every donation',
  'Forces you to sign up and make an account first',
  'Unconfirmed promises can make totals look misleading',
  'No clear list showing where the money actually goes',
]

const graduationFundPoints = [
  '100% direct to my GCash, Maya, or bank account',
  'No sign-up needed — just upload your receipt privately',
  'Only transfers I personally confirm count toward the goal',
  'Clear list of real graduation costs and paid receipts',
]

// FAQ Accordion Items
const faqItems = [
  {
    question: 'How do you confirm my donation before counting it?',
    answer:
      'After you send via GCash, Maya, or bank transfer and upload your receipt on the Donate page, your gift starts as "Awaiting Verification". I personally check my account first before marking it "Payment Verified" and adding it to the public total.',
  },
  {
    question: 'Do I need to create an account to help?',
    answer:
      'No! You can read my graduation story, check my expenses, and send a donation without signing up or logging in.',
  },
  {
    question: 'Are my receipt, email, and details kept private?',
    answer:
      'Yes. Your receipt photo, reference number, personal message, and optional email are kept strictly private and are only visible to me so I can confirm your transfer.',
  },
  {
    question: 'Can I stay anonymous?',
    answer:
      'Of course! Your name stays hidden by default. It only appears on the Supporters list if you check the permission box yourself and once I confirm your transfer.',
  },
  {
    question: 'What if I accidentally sent a transfer twice?',
    answer:
      'Just message or email me with your tracking code. If a duplicate transfer is returned, I mark it as "Refunded" and deduct it from the public total so the numbers stay honest.',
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

useGsapScope(pageRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
  animateScrollReveals(root, reducedMotion)
  animateStaggerGroups(root, reducedMotion)
})

onMounted(() => {
  void siteStore.loadPublicOverview()

  if (typeof document !== 'undefined') {
    wheelTabHidden.value = document.hidden
    document.addEventListener('visibilitychange', handleDocumentVisibilityChange)
  }

  if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
    motionMediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
    wheelReducedMotion.value = motionMediaQuery.matches
    motionMediaQuery.addEventListener?.('change', handleReducedMotionChange)
  }

  if (typeof IntersectionObserver !== 'undefined' && wheelContainerRef.value) {
    wheelObserver = new IntersectionObserver(
      (entries) => {
        const entry = entries[0]
        if (entry) {
          wheelInView.value = entry.isIntersecting
        }
      },
      { threshold: 0.35 },
    )
    wheelObserver.observe(wheelContainerRef.value)
  }
})

onUnmounted(() => {
  percentTween?.kill()
  wheelObserver?.disconnect()
  wheelObserver = null
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', handleDocumentVisibilityChange)
  }
  motionMediaQuery?.removeEventListener?.('change', handleReducedMotionChange)
  motionMediaQuery = null
})
</script>

<template>
  <div ref="pageRef" class="w-full bg-background">
    <!-- ====================================================================
         BAND 1: OVERTAKE ROUNDED LIGHT HERO CONTAINER + SPLIT MEDIA/METRIC GRID
         ==================================================================== -->
    <section
      aria-label="Graduation fundraiser overview"
      class="px-3 pt-2 pb-5 sm:px-5 sm:pt-3 sm:pb-7 lg:px-6"
    >
      <div class="overtake-shell-light mx-auto max-w-[1840px] rounded-3xl px-2.5 pt-9 pb-5 sm:rounded-xl sm:px-3.5 sm:pt-16 sm:pb-6 lg:px-4 lg:pt-20 lg:pb-7">
        <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative z-10">
          <!-- Upper Centered Hero Copy & CTAs -->
          <div class="px-2 sm:px-6">
            <!-- Load Error Banner -->
            <div
              v-if="siteStore.error"
              role="alert"
              class="mx-auto mb-7 flex max-w-2xl flex-wrap items-center justify-between gap-3 rounded-2xl border border-status-rejected-fg/35 bg-status-rejected-bg px-4 py-3 text-sm text-status-rejected-fg"
            >
              <span>{{ siteStore.error }}</span>
              <button
                type="button"
                class="inline-flex min-h-10 items-center rounded-full bg-ink-dark px-4 text-xs font-bold text-on-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="siteStore.loadPublicOverview()"
              >
                Retry
              </button>
            </div>

            <!-- Centered Eyebrow Pill -->
            <div data-gsap="hero-item" class="flex justify-center">
              <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1.5 text-xs font-medium text-foreground shadow-2xs sm:px-4 sm:text-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
                <span>Personal graduation fund</span>
                <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
              </span>
            </div>

            <!-- Centered Giant 2-Line Neo-Grotesque Display Headline with Inline Lime Capsule -->
            <h1
              data-gsap="hero-item"
              class="mx-auto mt-6 max-w-5xl text-center text-[2rem] leading-[1.12] font-semibold tracking-[-0.035em] text-foreground sm:mt-7 sm:text-6xl sm:leading-[1.08] lg:text-[4.85rem]"
            >
              <span>What if every </span>
              <span
                class="mx-0.5 inline-flex items-center gap-1 rounded-full bg-overtake-teal px-1.5 py-0.5 align-middle shadow-sm sm:mx-2 sm:gap-2 sm:px-2.5 sm:py-1.5"
                aria-hidden="true"
              >
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-overtake-lime font-mono text-xs font-bold text-ink-dark sm:h-10 sm:w-10 sm:text-xl">
                  ₱
                </span>
                <span class="pr-1.5 font-mono text-xs font-bold tracking-[-0.16em] text-on-primary sm:pr-2.5 sm:text-xl">
                  &gt;&gt;&gt;
                </span>
              </span>
              <span> peso</span>
              <span class="block">brought graduation closer?</span>
            </h1>

            <!-- Centered Subtitle with Overtake Inline Colored Word Pills -->
            <p
              data-gsap="hero-item"
              class="mx-auto mt-5 max-w-2xl text-center text-sm leading-7 text-muted-foreground sm:mt-6 sm:text-lg sm:leading-relaxed"
            >
              <span class="mx-0.5 inline-block rounded-lg bg-overtake-lavender px-2 py-0.5 font-medium text-ink-dark sm:px-2.5">
                GCash &amp; Maya,
              </span>
              <span class="mx-0.5 inline-block rounded-lg bg-card px-2 py-0.5 font-medium text-foreground sm:px-2.5">
                bank transfers,
              </span>
              <span> and </span>
              <span class="mx-0.5 inline-block rounded-lg bg-ink-dark px-2 py-0.5 font-medium text-on-primary sm:px-2.5">
                manual verification
              </span>
              <span>
                {{ siteStore.settings?.tagline ? `— ${siteStore.settings.tagline}` : 'under one personal fund built for honest giving, not hidden fees.' }}
              </span>
            </p>

            <!-- Centered Dual Pill CTAs (Clean stacked full-width on mobile, inline on sm+) -->
            <div data-gsap="hero-item" class="mx-auto mt-7 flex max-w-sm flex-col items-stretch gap-3 sm:mt-8 sm:max-w-none sm:flex-row sm:items-center sm:justify-center sm:gap-3.5">
              <RouterLink
                to="/donate"
                class="btn-overtake-dark group inline-flex min-h-13 items-center justify-between gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:min-h-14 sm:justify-center sm:pl-7 sm:text-base"
              >
                <span>Support my graduation</span>
                <span
                  class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-card text-ink-dark transition-transform duration-200 group-hover:scale-105 group-hover:bg-overtake-lime sm:h-10 sm:w-10"
                  aria-hidden="true"
                >
                  <ArrowUpRightIcon class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                </span>
              </RouterLink>

              <a
                href="#expenses"
                class="btn-overtake-outline inline-flex min-h-13 items-center justify-center rounded-full px-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:min-h-14 sm:px-7 sm:text-base"
              >
                See expense breakdown
              </a>
            </div>
          </div>

          <!-- Overtake 2-Column Split Media (~72.2%) + Dark Teal Dot-Matrix Metric Card (~27.8%) -->
          <div
            data-gsap="hero-card"
            class="mt-12 grid grid-cols-1 items-stretch gap-4 sm:mt-16 sm:gap-5 lg:mt-20 lg:grid-cols-[minmax(0,2.58fr)_minmax(310px,1fr)] xl:mt-21 xl:gap-6"
          >
            <!-- Left (~72.2%): Designated Portrait Showcase (Overtake 1.88:1 wide proportion, portrait-safe framing) -->
            <div class="relative h-80 overflow-hidden rounded-[22px] bg-ink-dark sm:h-100 sm:rounded-lg lg:h-115 xl:h-126.25 2xl:h-140">
              <template v-if="siteStore.settings?.portrait_url">
                <img
                  v-if="isPortraitPhoto"
                  :src="buildApiUrl(siteStore.settings.portrait_url)"
                  alt=""
                  aria-hidden="true"
                  class="pointer-events-none absolute inset-0 h-full w-full scale-110 object-cover opacity-80 blur-2xl"
                />
                <img
                  :src="buildApiUrl(siteStore.settings.portrait_url)"
                  :alt="siteStore.settings.owner_display_name || 'Graduation fundraiser owner portrait'"
                  class="relative z-10 h-full w-full"
                  :class="isPortraitPhoto ? 'object-contain object-top' : 'object-cover object-center'"
                  @load="handlePortraitLoad"
                />
              </template>
              <div
                v-else
                class="h-full w-full overflow-hidden bg-luminous-gold-soft"
              >
                <img
                  :src="capIllustrationUrl"
                  alt="Graduation cap and rolled diploma"
                  class="h-full w-full scale-105 object-cover"
                />
              </div>

              <!-- Subtle Clean Floating Owner Tag -->
              <div class="absolute inset-x-3 bottom-3 z-20 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-ink-dark/82 px-3.5 py-2.5 text-on-primary backdrop-blur-md sm:inset-x-4 sm:bottom-4 sm:px-4 sm:py-3">
                <div class="min-w-0">
                  <p class="truncate text-sm font-bold text-on-primary">
                    {{ siteStore.settings?.owner_display_name || siteStore.settings?.site_title || 'My Graduation Journey' }}
                  </p>
                  <p class="truncate text-[11px] text-dark-muted sm:text-xs">
                    My personal graduation fund
                  </p>
                </div>
                <span class="shrink-0 rounded-full bg-overtake-lime px-2.5 py-1 text-[10px] font-bold text-ink-dark sm:px-3 sm:text-[11px]">
                  Verified Progress
                </span>
              </div>
            </div>

            <!-- Right (~27.8%): Overtake Compact Dark Teal Metric Card (0.725:1 vertical ratio) -->
            <div class="flex flex-col justify-between rounded-[22px] bg-overtake-teal p-5 text-on-primary sm:rounded-lg sm:p-7 lg:h-115 xl:h-126.25 xl:p-8 2xl:h-140">
              <!-- 7x3 Live Completion Dot Matrix -->
              <div>
                <div
                  class="grid grid-cols-7 gap-2 xl:gap-2.5"
                  role="img"
                  :aria-label="`Fundraising progress matrix: ${clampedProgressPercent.toFixed(1)} percent of goal reached`"
                >
                  <span
                    v-for="(filled, idx) in dotMatrix"
                    :key="idx"
                    class="aspect-square w-full rounded-full transition-colors duration-300"
                    :class="filled ? 'bg-overtake-lime' : 'bg-on-primary/10'"
                  />
                </div>

                <!-- Primary Metric Row -->
                <div class="mt-6 flex items-end justify-between gap-3 xl:mt-7">
                  <p class="font-mono text-4xl leading-none font-bold tracking-[-0.04em] text-on-primary tabular-nums sm:text-5xl xl:text-[3.35rem]">
                    {{ displayPercent.toFixed(displayPercent % 1 === 0 ? 0 : 1) }}%
                  </p>
                  <div class="text-right">
                    <p class="text-xs font-medium text-dark-muted">Confirmed So Far</p>
                    <p class="mt-0.5 font-mono text-xs font-semibold text-overtake-lime tabular-nums">
                      {{ formatPhp(siteStore.progress?.total_raised ?? '0.00') }} / {{ formatPhp(siteStore.progress?.goal_amount ?? '30000.00') }}
                    </p>
                  </div>
                </div>
              </div>

              <!-- Hairline Divider + Bottom Metric & 12-Bar Lavender Histogram -->
              <div class="mt-6 border-t border-on-primary/12 pt-5 xl:mt-7 xl:pt-6">
                <p class="max-w-[26ch] text-base leading-snug font-medium text-on-primary sm:text-lg xl:text-[1.2rem]">
                  Clear expenses, private receipts, and personal confirmation
                </p>

                <div class="mt-4 flex items-baseline justify-between gap-3">
                  <span class="text-xs font-medium text-dark-muted">
                    Confirmed gifts
                  </span>
                  <span class="font-mono text-xl font-bold text-overtake-lavender tabular-nums sm:text-2xl">
                    {{ siteStore.progress?.verified_count ?? 0 }}
                    <span class="text-xs font-medium text-dark-muted">
                      {{ (siteStore.progress?.verified_count ?? 0) === 1 ? 'gift' : 'gifts' }}
                    </span>
                  </span>
                </div>

                <!-- 12-Bar Mini Visual Histogram -->
                <div class="mt-4 flex h-11 items-end gap-1.5 xl:h-12" aria-hidden="true">
                  <span
                    v-for="(heightClass, idx) in heroHistogramHeights"
                    :key="idx"
                    class="flex-1 rounded-md transition-colors duration-300"
                    :class="[
                      heightClass,
                      idx < heroHistogramActiveStart ? 'bg-overtake-lavender' : 'bg-on-primary/12',
                    ]"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- Quiet Trust Strip at Bottom of Hero Container -->
          <div class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 border-t border-foreground/8 pt-5 text-center text-xs font-medium text-muted-foreground sm:mt-9 sm:gap-x-6 sm:pt-6 sm:text-sm">
            <span>Send directly via:</span>
            <span class="font-semibold text-foreground">GCash</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-semibold text-foreground">Maya</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-semibold text-foreground">Bank Transfer</span>
            <span class="hidden sm:inline" aria-hidden="true">&middot;</span>
            <span class="w-full sm:w-auto">No account or sign-up needed</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 2: DARK EDITORIAL MANIFESTO + INTERACTIVE 01-04 TABS + LAVENDER MARQUEE
         ==================================================================== -->
    <section
      id="story"
      aria-labelledby="story-heading"
      class="px-3 py-3 sm:px-5 sm:py-4 lg:px-6"
    >
      <!-- Outer Lavender Wrapper creates Overtake's exact tucked bottom marquee band -->
      <div class="mx-auto max-w-[1840px] overflow-hidden rounded-3xl bg-overtake-lavender sm:rounded-xl">
        <div class="overtake-shell-dark overtake-shell-dark-flat-bottom rounded-t-3xl rounded-b-none px-5 py-10 sm:rounded-t-xl sm:px-10 sm:py-20 lg:px-12 lg:py-24 xl:px-14">
          <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

          <div class="relative z-10 space-y-10 sm:space-y-18 lg:space-y-24">
            <!-- Top Half: Personal Graduation Story Editorial Statement -->
            <div data-gsap="reveal" class="max-w-5xl space-y-5 sm:space-y-7">
              <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/14 bg-dark-surface px-3.5 py-1.5 text-xs font-medium text-on-primary sm:px-4">
                <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                <span>My graduation story</span>
                <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
              </span>

              <h2
                id="story-heading"
                class="text-2xl leading-[1.22] font-medium tracking-tight text-on-primary sm:text-4xl lg:text-[2.75rem]"
              >
                {{ siteStore.settings?.story_title || 'A sincere personal effort toward graduation.' }}
                <span class="text-overtake-lime">
                  Every gift is checked personally,
                </span>
                <span> and every graduation expense is shared openly from start to finish.</span>
              </h2>

              <div
                v-if="storyParagraphs.length > 0"
                class="max-w-3xl space-y-4 text-sm leading-relaxed text-dark-muted sm:text-lg"
              >
                <p
                  v-for="(paragraph, idx) in storyParagraphs"
                  :key="idx"
                  class="whitespace-pre-line"
                >
                  {{ paragraph }}
                </p>
              </div>
              <p v-else class="max-w-3xl text-sm leading-relaxed text-dark-muted sm:text-lg">
                Reaching graduation is a milestone built on years of study, hard work, and the encouragement of family, mentors, and friends. Gifts sent via GCash, Maya, or bank transfer go straight toward real graduation costs with zero website fees.
              </p>

              <!-- Owner Attribution Row -->
              <div class="flex items-center gap-3.5 pt-2 sm:gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-on-primary/15 bg-overtake-teal text-overtake-lime sm:h-14 sm:w-14">
                  <AcademicCapIcon class="h-6 w-6 sm:h-7 sm:w-7" aria-hidden="true" />
                </div>
                <div class="min-w-0 max-w-md text-xs leading-relaxed text-dark-muted sm:text-sm">
                  <p class="truncate font-semibold text-on-primary">
                    {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
                  </p>
                  <p>Direct to me — no middlemen, no hidden fees, and every receipt checked personally.</p>
                </div>
              </div>
            </div>

            <!-- Bottom Half: Interactive 01-04 Verification System (Overtake Vertical Tab Showcase) -->
            <div
              id="how-it-works"
              data-gsap="reveal"
              class="grid grid-cols-1 items-center gap-7 border-t border-on-primary/10 pt-9 sm:gap-10 sm:pt-14 lg:grid-cols-12 lg:gap-14 lg:pt-18"
            >
              <!-- Left Column: Heading + Numbered 01-04 Vertical Interactive Tabs -->
              <div class="space-y-4 sm:space-y-6 lg:col-span-6">
                <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/14 bg-dark-surface px-3.5 py-1.5 text-xs font-medium text-on-primary sm:px-4">
                  <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                  <span>Simple &amp; clear from start to finish</span>
                  <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                </span>

                <h3 class="text-2xl leading-[1.12] font-medium tracking-[-0.03em] text-on-primary sm:text-4xl lg:text-[2.75rem]">
                  How your gift works.
                </h3>

                <div role="tablist" aria-label="Manual donation verification steps" class="space-y-1.5 pt-1 sm:space-y-2 sm:pt-2">
                  <button
                    v-for="(item, idx) in verificationDisciplines"
                    :key="item.number"
                    type="button"
                    role="tab"
                    :aria-selected="activeSystemIndex === idx"
                    class="flex min-h-12 w-full items-center gap-3.5 rounded-2xl px-4 py-2.5 text-left transition-all focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none sm:min-h-14 sm:gap-4 sm:px-5 sm:py-3.5"
                    :class="
                      activeSystemIndex === idx
                        ? 'bg-dark-surface text-on-primary'
                        : 'text-dark-subtle hover:bg-dark-surface/50 hover:text-dark-muted'
                    "
                    @click="activeSystemIndex = idx"
                  >
                    <span class="font-mono text-xs font-bold text-overtake-lime">
                      {{ item.number }}
                    </span>
                    <span class="text-lg font-medium tracking-[-0.02em] sm:text-2xl">
                      {{ item.label }}
                    </span>
                  </button>
                </div>
              </div>

              <!-- Right Column: Active Step Detail Card -->
              <div class="lg:col-span-6">
                <div
                  role="tabpanel"
                  class="flex flex-col justify-between rounded-[22px] border border-on-primary/10 bg-dark-surface p-5 sm:min-h-95 sm:rounded-lg sm:p-9"
                >
                  <div class="space-y-4 sm:space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                      <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-overtake-teal text-overtake-lime sm:h-12 sm:w-12">
                        <component :is="currentDiscipline.icon" class="h-5 w-5 sm:h-6 sm:w-6" aria-hidden="true" />
                      </span>
                      <span class="rounded-full border border-overtake-lime/30 bg-overtake-teal px-3 py-1 font-mono text-[11px] font-semibold text-overtake-lime sm:px-3.5 sm:text-xs">
                        Step {{ currentDiscipline.number }} &middot; {{ currentDiscipline.badge }}
                      </span>
                    </div>

                    <h4 class="text-xl leading-snug font-medium tracking-tight text-on-primary sm:text-3xl">
                      {{ currentDiscipline.headline }}
                    </h4>

                    <p class="text-sm leading-relaxed text-dark-muted sm:text-base">
                      {{ currentDiscipline.description }}
                    </p>
                  </div>

                  <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-on-primary/10 pt-5 sm:mt-8 sm:pt-6">
                    <span class="text-xs font-medium text-dark-subtle">
                      Every receipt is personally checked before being counted
                    </span>
                    <RouterLink
                      to="/donate"
                      class="btn-overtake-white group inline-flex min-h-11 items-center gap-2.5 rounded-full py-1.5 pr-1.5 pl-4 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                    >
                      <span>Go to Donate</span>
                      <span class="flex h-7 w-7 items-center justify-center rounded-full bg-ink-dark text-on-primary" aria-hidden="true">
                        <ArrowUpRightIcon class="h-3.5 w-3.5" />
                      </span>
                    </RouterLink>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tucked Lavender Marquee Bar Directly Beneath Dark Rounded Container -->
        <div class="overflow-hidden py-3 text-ink-dark sm:py-3.5" aria-label="Supported transfer highlights">
          <div class="overtake-marquee-track items-center gap-6 text-xs font-bold tracking-wide uppercase sm:gap-8 sm:text-sm">
            <span
              v-for="(tag, idx) in [...marqueeTags, ...marqueeTags]"
              :key="`${tag}-${idx}`"
              class="inline-flex shrink-0 items-center gap-6 whitespace-nowrap sm:gap-8"
            >
              <span>{{ tag }}</span>
              <span class="h-1.5 w-1.5 rounded-full bg-ink-dark/60" aria-hidden="true" />
            </span>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 3: ASYMMETRIC 3-CARD BENTO METRICS ("Progress you can verify.")
         ==================================================================== -->
    <section
      id="progress"
      aria-labelledby="progress-heading"
      class="mx-auto max-w-[1560px] px-4 py-12 sm:px-6 sm:py-24 lg:px-10"
    >
      <div data-gsap="reveal" class="mx-auto max-w-2xl text-center">
        <h2
          id="progress-heading"
          class="text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl lg:text-[3.5rem]"
        >
          Progress you can trust.
        </h2>
        <p class="mx-auto mt-3 max-w-[58ch] text-sm leading-relaxed text-muted-foreground sm:mt-4 sm:text-base">
          Every donation starts as Awaiting Verification and is only added to the totals below after I personally confirm it.
        </p>
      </div>

      <!-- Exact Overtake 3-Card Asymmetric Bento Grid -->
      <div data-gsap="stagger-group" class="mt-8 grid grid-cols-1 gap-4 sm:mt-12 sm:gap-5 md:grid-cols-2 lg:gap-6">
        <!-- Card 1: Warm Butter-Yellow Verified Raised Card -->
        <article
          data-gsap="stagger-item"
          class="flex min-h-47.5 flex-col justify-between rounded-3xl bg-overtake-butter p-5 text-ink-dark sm:min-h-65 sm:rounded-lg sm:p-7 lg:p-8"
        >
          <div>
            <span class="inline-flex items-center rounded-full bg-ink-dark/85 px-3.5 py-1 text-xs font-semibold text-on-primary">
              Confirmed Raised
            </span>
          </div>
          <div class="mt-6 sm:mt-10">
            <p class="font-mono text-3xl font-bold tracking-[-0.03em] text-ink-dark tabular-nums sm:text-5xl">
              {{ formatPhp(siteStore.progress?.total_raised ?? '0.00') }}
            </p>
            <p class="mt-2 max-w-[34ch] text-sm leading-relaxed text-ink-dark/80 sm:mt-2.5">
              Total confirmed gifts currently helping cover my graduation costs.
            </p>
          </div>
        </article>

        <!-- Card 2: Soft Neutral Stone Goal Card with 9-Bar Lavender Indicator -->
        <article
          data-gsap="stagger-item"
          class="flex min-h-47.5 flex-col justify-between rounded-3xl bg-surface-subtle p-5 text-foreground sm:min-h-65 sm:rounded-lg sm:p-7 lg:p-8"
        >
          <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-medium text-muted-foreground sm:text-sm">
              Graduation<span class="block">goal</span>
            </p>
            <span class="rounded-full bg-card px-3 py-1 font-mono text-xs font-semibold text-foreground tabular-nums sm:px-3.5">
              {{ clampedProgressPercent.toFixed(0) }}% reached
            </span>
          </div>

          <p class="my-4 text-center font-mono text-3xl font-semibold tracking-[-0.03em] text-foreground tabular-nums sm:my-5 sm:text-5xl">
            {{ formatPhp(siteStore.progress?.goal_amount ?? '30000.00') }}
          </p>

          <!-- 9-Bar Pill Progress Visualization -->
          <div class="grid grid-cols-9 gap-1.5 sm:gap-2" aria-hidden="true">
            <span
              v-for="(filled, idx) in bentoPillBars"
              :key="idx"
              class="h-10 rounded-lg transition-colors duration-300 sm:h-12 sm:rounded-xl"
              :class="filled ? 'bg-overtake-lavender' : 'bg-muted'"
            />
          </div>
        </article>

        <!-- Card 3: Full-Width Dark Teal Card with Oval-Framed Visual & Lime Budget Stat -->
        <article
          data-gsap="stagger-item"
          class="grid grid-cols-1 items-center gap-5 rounded-3xl bg-overtake-teal p-5 text-center text-on-primary sm:gap-6 sm:rounded-lg sm:p-8 md:col-span-2 md:grid-cols-12 md:gap-8 md:text-left lg:p-10"
        >
          <div class="md:col-span-5">
            <div class="relative mx-auto aspect-16/10 max-w-65 overflow-hidden rounded-full bg-luminous-gold-soft sm:max-w-sm lg:max-w-95">
              <img
                :src="capIllustrationUrl"
                alt="Graduation cap and rolled diploma"
                loading="lazy"
                decoding="async"
                class="h-full w-full scale-105 object-cover object-center"
              />
              <div class="absolute inset-0 bg-linear-to-t from-overtake-teal/90 via-overtake-teal/20 to-transparent" aria-hidden="true" />
              <span class="absolute inset-x-0 bottom-2.5 text-center text-[11px] font-semibold tracking-wide text-on-primary sm:bottom-3 sm:text-xs">
                Documented Budget
              </span>
            </div>
          </div>

          <div class="space-y-3 sm:space-y-4 md:col-span-7">
            <p class="text-xs font-medium text-dark-muted sm:text-sm">
              Total planned graduation expenses
            </p>
            <p class="font-mono text-3xl font-bold tracking-[-0.03em] text-overtake-lime tabular-nums sm:text-5xl">
              {{ formatPhp(siteStore.expenseSummary.planned_total) }}
            </p>
            <p class="text-xs leading-relaxed text-dark-subtle sm:text-sm">
              Paid so far:
              <strong class="font-mono font-semibold text-on-primary tabular-nums">
                {{ formatPhp(siteStore.expenseSummary.actual_paid_total) }}
              </strong>
              <span class="mx-1.5">&middot;</span>
              Still needed:
              <strong class="font-mono font-semibold text-on-primary tabular-nums">
                {{ formatPhp(siteStore.progress?.remaining_goal ?? '30000.00') }}
              </strong>
            </p>
            <div class="flex justify-center pt-1 md:justify-start">
              <RouterLink
                to="/donate"
                class="btn-overtake-white group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none sm:text-sm"
              >
                <span>Help with an expense</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-dark text-on-primary" aria-hidden="true">
                  <ArrowUpRightIcon class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                </span>
              </RouterLink>
            </div>
          </div>
        </article>
      </div>
    </section>

    <!-- ====================================================================
         BAND 4: 3-COLUMN GIANT STAT STRIP ("The numbers behind the journey")
         ==================================================================== -->
    <section
      aria-label="Key fundraising numbers"
      class="mx-auto max-w-[1640px] px-4 py-8 sm:px-6 sm:py-14 lg:px-10"
    >
      <div data-gsap="reveal" class="text-center">
        <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-4 py-1.5 text-xs font-medium text-foreground">
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          <span>The numbers behind the journey</span>
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
        </span>
      </div>

      <dl
        data-gsap="stagger-group"
        class="mt-7 grid grid-cols-3 gap-2.5 text-center sm:mt-12 sm:gap-10"
      >
        <div data-gsap="stagger-item" class="rounded-2xl bg-surface-subtle/60 px-2 py-4 sm:bg-transparent sm:p-0">
          <dd class="font-mono text-2xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            {{ siteStore.progress?.verified_count ?? 0 }}<span class="text-overtake-lavender">+</span>
          </dd>
          <dt class="mt-1.5 text-[11px] leading-snug text-muted-foreground sm:mt-2.5 sm:text-sm">
            Confirmed gifts so far
          </dt>
        </div>

        <div data-gsap="stagger-item" class="rounded-2xl bg-surface-subtle/60 px-2 py-4 sm:bg-transparent sm:p-0">
          <dd class="font-mono text-2xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            {{ siteStore.expenses.length }}<span class="text-overtake-lavender">+</span>
          </dd>
          <dt class="mt-1.5 text-[11px] leading-snug text-muted-foreground sm:mt-2.5 sm:text-sm">
            Listed graduation costs
          </dt>
        </div>

        <div data-gsap="stagger-item" class="rounded-2xl bg-surface-subtle/60 px-2 py-4 sm:bg-transparent sm:p-0">
          <dd class="font-mono text-2xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            100<span class="text-overtake-lavender">%</span>
          </dd>
          <dt class="mt-1.5 text-[11px] leading-snug text-muted-foreground sm:mt-2.5 sm:text-sm">
            Direct — no website fees
          </dt>
        </div>
      </dl>
    </section>

    <!-- ====================================================================
         BAND 5: ASYMMETRIC PROCESS WHEEL + ITEMIZED EXPENSE LEDGER
         ==================================================================== -->
    <section
      id="expenses"
      aria-labelledby="expenses-heading"
      class="mx-auto max-w-[1680px] space-y-10 px-4 py-10 sm:space-y-16 sm:px-6 sm:py-22 lg:px-10"
    >
      <!-- Top Overtake Asymmetric Split: Stone Left Summary Card + Responsive 3-Step Dark Teal Container -->
      <div data-gsap="reveal" class="grid grid-cols-1 items-center gap-6 sm:gap-8 lg:grid-cols-12 lg:gap-10">
        <div class="flex flex-col justify-between rounded-3xl bg-surface-subtle p-5 sm:min-h-100 sm:rounded-xl sm:p-9 lg:col-span-6 lg:p-10">
          <div class="flex flex-col items-start justify-between gap-2.5 sm:flex-row sm:gap-4">
            <h2
              id="expenses-heading"
              class="text-3xl leading-[1.08] font-semibold tracking-[-0.03em] text-foreground sm:max-w-[12ch] sm:text-4xl lg:text-[2.75rem]"
            >
              Where every peso goes.
            </h2>
            <p class="max-w-[30ch] text-sm leading-relaxed text-muted-foreground sm:max-w-[26ch]">
              Estimated costs compared side-by-side with what has already been paid.
            </p>
          </div>

          <!-- Clean Side-by-Side Row on Mobile & Desktop (Zero awkward wrap or box seam) -->
          <div class="mt-6 flex items-center gap-4 rounded-md bg-card p-3.5 sm:mt-8 sm:items-end sm:justify-between sm:bg-transparent sm:p-0">
            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-2xl bg-luminous-gold-soft sm:h-44 sm:w-44 sm:rounded-[22px]">
              <img
                :src="capIllustrationUrl"
                alt="Graduation cap and diploma"
                loading="lazy"
                decoding="async"
                class="h-full w-full scale-105 object-cover"
              />
            </div>

            <div class="min-w-0 flex-1 text-left sm:text-right">
              <p class="font-mono text-4xl leading-none font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-6xl">
                {{ siteStore.expenses.length }}
              </p>
              <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground sm:ml-auto sm:max-w-[22ch] sm:text-sm">
                Graduation expenses listed openly below.
              </p>
            </div>
          </div>
        </div>

        <!-- Overtake 3-Step Dark Container (Clean squircle card on phones, full circular wheel on sm+) -->
        <div class="flex justify-center lg:col-span-6">
          <div
            ref="wheelContainerRef"
            class="flex w-full flex-col items-center justify-between gap-5 rounded-[28px] bg-overtake-teal p-6 text-center text-on-primary sm:aspect-square sm:max-w-110 sm:gap-4 sm:rounded-full sm:p-11 lg:max-w-117.5 lg:p-12"
            @mouseenter="wheelHovered = true"
            @mouseleave="wheelHovered = false"
            @focusin="wheelFocused = true"
            @focusout="handleWheelFocusOut"
          >
            <p class="text-xs font-semibold tracking-wider text-dark-muted uppercase">
              3 Simple Steps
            </p>

            <div class="flex min-h-46 w-full flex-col justify-center rounded-[22px] bg-overtake-lime px-5 py-5 text-ink-dark shadow-md sm:min-h-52 sm:max-w-72.5 sm:rounded-3xl sm:px-6 sm:py-6 lg:max-w-77.5">
              <Transition name="wheel-step" mode="out-in">
                <div :key="currentWheelStep.number">
                  <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-card font-mono text-xs font-bold text-ink-dark sm:h-10 sm:w-10">
                    {{ currentWheelStep.number }}
                  </span>
                  <h3 class="mt-2.5 text-xl font-semibold tracking-tight text-ink-dark sm:mt-3 sm:text-2xl">
                    {{ currentWheelStep.title }}
                  </h3>
                  <p class="mt-1.5 text-sm leading-relaxed text-ink-dark/85 sm:mt-2">
                    {{ currentWheelStep.detail }}
                  </p>
                </div>
              </Transition>
            </div>

            <!-- Interactive 3-Segment Sequential Progress Bar + Pause/Play Control -->
            <div class="flex w-full max-w-64 items-center gap-2">
              <div
                class="flex flex-1 items-center gap-2"
                role="tablist"
                aria-label="Three simple donation steps"
              >
                <button
                  v-for="(step, idx) in simpleSteps"
                  :key="step.number"
                  type="button"
                  role="tab"
                  :aria-selected="activeWheelIndex === idx"
                  :aria-label="`Step ${step.number}: ${step.title}`"
                  class="group flex min-h-11 flex-1 items-center rounded-full focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                  @click="selectWheelStep(idx)"
                >
                  <span class="relative block h-1.5 w-full overflow-hidden rounded-full bg-on-primary/20 transition-colors group-hover:bg-on-primary/35">
                    <span
                      v-if="idx < activeWheelIndex"
                      class="absolute inset-0 rounded-full bg-overtake-lime"
                    />
                    <span
                      v-else-if="idx === activeWheelIndex"
                      :key="`wheel-progress-${idx}-${wheelCycleTick}`"
                      class="absolute inset-0 rounded-full bg-overtake-lime"
                      :class="
                        wheelReducedMotion
                          ? 'scale-x-100'
                          : ['wheel-segment-fill', isWheelPaused ? 'wheel-segment-fill-paused' : '']
                      "
                      @animationend="handleWheelProgressEnd(idx)"
                    />
                  </span>
                </button>
              </div>

              <button
                v-if="!wheelReducedMotion"
                type="button"
                :aria-label="wheelUserPaused ? 'Play step progress' : 'Pause step progress'"
                :aria-pressed="wheelUserPaused"
                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-dark-muted transition-colors hover:text-overtake-lime focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                @click="toggleWheelPlayback"
              >
                <span class="flex h-7 w-7 items-center justify-center rounded-full border border-on-primary/15 bg-on-primary/8">
                  <PlayIcon v-if="wheelUserPaused" class="h-3.5 w-3.5 translate-x-px" aria-hidden="true" />
                  <PauseIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                </span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Itemized Expense Table + Segmented Filter -->
      <div data-gsap="reveal" class="space-y-5 sm:space-y-6">
        <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <p class="text-xs font-semibold tracking-wider text-accent uppercase">Where Your Help Goes</p>
            <h3 class="mt-1 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
              My Graduation Expenses
            </h3>
          </div>

          <div
            role="group"
            aria-label="Filter graduation expenses"
            class="grid w-full grid-cols-3 rounded-full bg-surface-subtle p-1 sm:inline-flex sm:w-auto"
          >
            <button
              v-for="tab in ([
                { id: 'all', label: 'All Items' },
                { id: 'planned', label: 'Planned' },
                { id: 'paid', label: 'Paid' },
              ] as const)"
              :key="tab.id"
              type="button"
              class="min-h-11 rounded-full px-3 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:min-h-10 sm:px-5 sm:text-sm"
              :class="
                expenseFilter === tab.id
                  ? 'bg-ink-dark text-on-primary'
                  : 'text-muted-foreground hover:text-foreground'
              "
              @click="expenseFilter = tab.id"
            >
              {{ tab.label }}
            </button>
          </div>
        </div>

        <EmptyState
          v-if="!siteStore.loading && filteredExpenses.length === 0"
          :title="
            siteStore.expenses.length === 0
              ? 'Expense list coming soon'
              : `No ${expenseFilter} expenses yet`
          "
          :description="
            siteStore.expenses.length === 0
              ? 'My graduation expenses will show up here soon.'
              : 'Tap All Items to see the full list of graduation expenses.'
          "
        />

        <div v-else-if="filteredExpenses.length > 0">
          <!-- Desktop Ledger Table -->
          <div class="hidden overflow-hidden rounded-lg border border-border bg-card md:block">
            <table class="w-full border-collapse text-left text-sm">
              <thead class="border-b border-border bg-surface-subtle text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                <tr>
                  <th scope="col" class="px-6 py-4">Expense Item</th>
                  <th scope="col" class="px-5 py-4 text-right">Planned</th>
                  <th scope="col" class="px-5 py-4 text-right">Paid So Far</th>
                  <th scope="col" class="px-6 py-4">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border/70">
                <tr
                  v-for="item in filteredExpenses"
                  :key="item.id"
                  class="transition-colors hover:bg-surface-subtle/50"
                >
                  <td class="px-6 py-4.5 align-top">
                    <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                      {{ item.category_name }}
                    </p>
                    <p class="mt-0.5 font-semibold text-foreground">{{ item.title }}</p>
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
                        {{ expenseCompletionPercent(item.planned_amount, item.actual_amount) }}% of budget
                      </span>
                    </div>
                    <div v-if="item.has_public_proof && item.proof_url" class="mt-2.5">
                      <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-border bg-surface-subtle px-3.5 text-xs font-semibold text-foreground transition-colors hover:border-ink-dark hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @click="activeProofExpense = item"
                      >
                        <DocumentTextIcon class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
                        <span>{{ item.status === 'paid' ? 'View Receipt' : 'View Price Proof' }}</span>
                      </button>
                    </div>
                  </td>
                  <td class="px-5 py-4.5 text-right align-top font-mono text-foreground tabular-nums">
                    {{ formatPhp(item.planned_amount) }}
                  </td>
                  <td class="px-5 py-4.5 text-right align-top font-mono font-semibold text-foreground tabular-nums">
                    {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                  </td>
                  <td class="px-6 py-4.5 align-top">
                    <span
                      class="inline-flex items-center gap-1.5 rounded-full border px-3 py-0.5 text-xs font-bold whitespace-nowrap"
                      :class="
                        item.status === 'paid'
                          ? 'border-status-verified-fg/25 bg-status-verified-bg text-status-verified-fg'
                          : 'border-border bg-surface-subtle text-muted-foreground'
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

          <!-- Mobile Expense Cards -->
          <div class="space-y-3 md:hidden">
            <article
              v-for="item in filteredExpenses"
              :key="item.id"
              class="rounded-[22px] bg-surface-subtle p-4.5"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                  <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                    {{ item.category_name }}
                  </p>
                  <h4 class="mt-0.5 text-base font-semibold text-foreground">{{ item.title }}</h4>
                </div>
                <div class="flex shrink-0 flex-col items-end">
                  <span
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                    :class="
                      item.status === 'paid'
                        ? 'border-status-verified-fg/25 bg-status-verified-bg text-status-verified-fg'
                        : 'border-border bg-card text-muted-foreground'
                    "
                  >
                    <CheckCircleIcon v-if="item.status === 'paid'" class="h-3.5 w-3.5" aria-hidden="true" />
                    <ClockIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ item.status === 'paid' ? 'Paid' : 'Planned' }}</span>
                  </span>
                  <p v-if="item.incurred_at" class="mt-1 text-right text-xs whitespace-nowrap text-muted-foreground">
                    {{ formatManilaDate(item.incurred_at) }}
                  </p>
                </div>
              </div>
              <p v-if="item.description" class="mt-2 text-sm leading-relaxed text-muted-foreground">
                {{ item.description }}
              </p>
              <div
                v-if="item.status === 'paid' && item.actual_amount !== null"
                class="mt-2.5 flex items-center gap-2"
              >
                <div class="h-1.5 w-24 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                  <div
                    class="h-full rounded-full bg-status-verified-fg"
                    :style="{ width: `${expenseCompletionPercent(item.planned_amount, item.actual_amount)}%` }"
                  />
                </div>
                <span class="font-mono text-xs text-muted-foreground tabular-nums">
                  {{ expenseCompletionPercent(item.planned_amount, item.actual_amount) }}% of budget
                </span>
              </div>
              <dl class="mt-3.5 grid grid-cols-2 gap-3 border-t border-border pt-3 text-xs">
                <div>
                  <dt class="text-muted-foreground">Planned</dt>
                  <dd class="mt-0.5 font-mono text-sm font-semibold text-foreground tabular-nums">
                    {{ formatPhp(item.planned_amount) }}
                  </dd>
                </div>
                <div>
                  <dt class="text-muted-foreground">Paid So Far</dt>
                  <dd class="mt-0.5 font-mono text-sm font-semibold text-foreground tabular-nums">
                    {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                  </dd>
                </div>
              </dl>
              <div v-if="item.has_public_proof && item.proof_url" class="mt-3.5 border-t border-border/70 pt-3">
                <button
                  type="button"
                  class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full border border-border bg-card px-4 text-xs font-semibold text-foreground transition-colors hover:border-ink-dark hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="activeProofExpense = item"
                >
                  <DocumentTextIcon class="h-4 w-4 text-accent" aria-hidden="true" />
                  <span>{{ item.status === 'paid' ? 'View Receipt' : 'View Price Proof' }}</span>
                </button>
              </div>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 6: OVERTAKE DARK ROUNDED "VS" COMPARISON + OWNER QUOTE CARD
         ==================================================================== -->
    <section
      aria-labelledby="compare-heading"
      class="px-3 py-3 sm:px-5 sm:py-4 lg:px-6"
    >
      <div class="overtake-shell-dark mx-auto max-w-[1840px] rounded-3xl px-5 py-10 sm:rounded-xl sm:px-10 sm:py-20 lg:px-12 lg:py-24 xl:px-14">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

        <div data-gsap="reveal" class="relative z-10 mx-auto max-w-360">
          <div class="text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/14 bg-dark-surface px-3.5 py-1.5 text-xs font-medium text-on-primary sm:px-4">
              <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
              <span>Why give directly here</span>
              <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
            </span>

            <h2
              id="compare-heading"
              class="mt-5 text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-on-primary sm:mt-6 sm:text-6xl lg:text-[4.75rem]"
            >
              Same generosity.
              <span class="block">Zero guesswork.</span>
            </h2>
          </div>

          <!-- 2-Column VS Comparison with Centered Circular VS Badge -->
          <div class="relative mt-8 grid grid-cols-1 gap-5 sm:mt-12 md:grid-cols-2 md:gap-8">
            <!-- Left Column: Typical Crowdfunding -->
            <div class="space-y-3.5 sm:space-y-4">
              <div class="flex min-h-13 items-center justify-center rounded-2xl bg-dark-surface px-5 text-center text-sm font-medium text-dark-muted sm:min-h-15 sm:px-6 sm:text-base">
                Other Fundraising Sites
              </div>
              <ul class="space-y-3 px-2 pt-1 text-sm text-dark-subtle sm:space-y-4 sm:px-4 sm:pt-2 sm:text-base">
                <li
                  v-for="point in typicalPlatformPoints"
                  :key="point"
                  class="flex items-start gap-3"
                >
                  <XMarkIcon class="mt-0.5 h-5 w-5 shrink-0 text-dark-subtle" aria-hidden="true" />
                  <span>{{ point }}</span>
                </li>
              </ul>
            </div>

            <!-- Mobile Inline VS Divider -->
            <div class="flex items-center justify-center gap-3 py-1 md:hidden" aria-hidden="true">
              <span class="h-px flex-1 bg-on-primary/12" />
              <span class="flex h-9 w-9 items-center justify-center rounded-full border border-on-primary/18 bg-dark-surface font-mono text-xs font-bold text-on-primary">
                VS
              </span>
              <span class="h-px flex-1 bg-on-primary/12" />
            </div>

            <!-- Centered Circular VS Badge (Desktop) -->
            <div
              class="pointer-events-none absolute top-2.5 left-1/2 z-10 hidden h-10 w-10 -translate-x-1/2 items-center justify-center rounded-full border border-on-primary/15 bg-dark-surface font-mono text-xs font-bold text-on-primary md:flex"
              aria-hidden="true"
            >
              VS
            </div>

            <!-- Right Column: My Graduation Journey (Bright Electric Lime Header) -->
            <div class="space-y-3.5 sm:space-y-4">
              <div class="flex min-h-13 items-center justify-center gap-2 rounded-2xl bg-overtake-lime px-5 text-center text-sm font-bold text-ink-dark sm:min-h-15 sm:px-6 sm:text-base">
                <AcademicCapIcon class="h-5 w-5 shrink-0" aria-hidden="true" />
                <span>{{ siteStore.settings?.site_title || 'My Graduation Journey' }}</span>
              </div>
              <ul class="space-y-3 px-2 pt-1 text-sm text-on-primary sm:space-y-4 sm:px-4 sm:pt-2 sm:text-base">
                <li
                  v-for="point in graduationFundPoints"
                  :key="point"
                  class="flex items-start gap-3"
                >
                  <CheckIcon class="mt-0.5 h-5 w-5 shrink-0 text-overtake-lime" aria-hidden="true" />
                  <span>{{ point }}</span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Centered Owner Quote Card (Overtake Founder Quote Motif) -->
          <div class="mx-auto mt-10 flex max-w-3xl flex-col items-center gap-5 rounded-[22px] border border-on-primary/10 bg-dark-surface p-5 sm:mt-14 sm:flex-row sm:gap-6 sm:rounded-3xl sm:p-7">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-overtake-teal text-overtake-lime sm:h-24 sm:w-24 sm:rounded-[18px]">
              <AcademicCapIcon class="h-8 w-8 sm:h-10 sm:w-10" aria-hidden="true" />
            </div>
            <div class="text-center sm:text-left">
              <blockquote class="text-sm leading-relaxed font-medium text-on-primary sm:text-lg">
                “Every gift — big or small — is personally checked, deeply appreciated, and used strictly for my graduation needs.”
              </blockquote>
              <p class="mt-3 text-xs font-medium text-dark-subtle sm:text-sm">
                <strong class="font-semibold text-on-primary">
                  {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
                </strong>
                &nbsp;&bull;&nbsp;Graduating Student
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 7: FAQ ACCORDION + CONSENT-VERIFIED SUPPORTERS SPLIT
         ==================================================================== -->
    <section
      aria-label="Frequently asked questions and verified supporters"
      class="mx-auto max-w-[1680px] px-4 py-12 sm:px-6 sm:py-22 lg:px-10"
    >
      <div class="grid grid-cols-1 items-start gap-10 sm:gap-12 lg:grid-cols-12 lg:gap-14">
        <!-- Left: FAQ Accordion -->
        <div id="faq" data-gsap="reveal" class="space-y-5 sm:space-y-6 lg:col-span-7">
          <div class="space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-4 py-1.5 text-xs font-medium text-foreground">
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
              <span>Common questions</span>
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            </span>
            <h2 class="text-3xl leading-[1.1] font-semibold tracking-[-0.03em] text-foreground sm:text-4xl">
              Quick answers before you give.
            </h2>
          </div>

          <div class="space-y-3">
            <details
              v-for="(item, idx) in faqItems"
              :key="idx"
              class="faq-item group"
            >
              <summary
                class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-[22px] px-5 py-4 text-left text-sm font-semibold text-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:px-6 sm:text-base"
              >
                <span>{{ item.question }}</span>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-card text-foreground transition-transform duration-200 group-open:rotate-180">
                  <ChevronDownIcon class="h-4 w-4" aria-hidden="true" />
                </span>
              </summary>
              <div class="px-5 pt-0 pb-5 text-sm leading-relaxed text-muted-foreground sm:px-6">
                {{ item.answer }}
              </div>
            </details>
          </div>
        </div>

        <!-- Right: Consent-Aware Verified Supporters Wall -->
        <div id="supporters" data-gsap="reveal" class="space-y-5 sm:space-y-6 lg:col-span-5">
          <div class="space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-4 py-1.5 text-xs font-medium text-foreground">
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
              <span>Supporters wall</span>
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            </span>
            <h2 class="text-3xl leading-[1.1] font-semibold tracking-[-0.03em] text-foreground sm:text-4xl">
              Grateful for your support.
            </h2>
            <p class="text-sm text-muted-foreground">
              Thank you to everyone below who chose to share their name after their gift was confirmed.
            </p>
          </div>

          <EmptyState
            v-if="!siteStore.loading && siteStore.supporters.length === 0"
            title="No public supporter listings yet"
            description="Supporters who choose to display their name will appear here with heartfelt gratitude once confirmed."
          />

          <ul v-else-if="siteStore.supporters.length > 0" class="space-y-3">
            <li
              v-for="(supporter, idx) in siteStore.supporters"
              :key="`${supporter.display_name}-${supporter.verified_at ?? 'na'}-${idx}`"
              class="flex items-center justify-between gap-3.5 rounded-[22px] bg-surface-subtle p-4"
            >
              <div class="flex min-w-0 items-center gap-3">
                <span
                  class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-overtake-teal text-xs font-bold text-overtake-lime"
                  aria-hidden="true"
                >
                  {{ getInitials(supporter.display_name) }}
                </span>
                <div class="min-w-0">
                  <p class="truncate text-sm font-semibold text-foreground">
                    {{ supporter.display_name }}
                  </p>
                  <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span
                      class="inline-flex max-w-full items-center truncate rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                      :class="
                        supporter.category_name
                          ? 'bg-overtake-butter/85 text-ink-dark'
                          : 'bg-card text-muted-foreground'
                      "
                    >
                      {{ supporter.category_name || 'General Fund' }}
                    </span>
                    <span class="text-xs whitespace-nowrap text-muted-foreground">
                      Confirmed {{ formatManilaDate(supporter.verified_at) }}
                    </span>
                  </div>
                </div>
              </div>
              <span class="shrink-0 rounded-full bg-card px-3 py-1 font-mono text-xs font-bold text-status-verified-fg tabular-nums">
                {{ formatPhp(supporter.verified_amount) }}
              </span>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- Public Expense Supporting Proof / Receipt Preview Modal -->
    <DocumentPreviewModal
      :open="Boolean(activeProofExpense && activeProofExpense.proof_url)"
      :src="activeProofExpense?.proof_url ? buildApiUrl(activeProofExpense.proof_url) : ''"
      :mime-type="activeProofExpense?.proof_mime_type"
      :eyebrow="`${activeProofExpense?.category_name ?? ''} · ${activeProofExpense?.status === 'paid' ? 'Official Receipt' : 'Price Proof'}`"
      :title="activeProofExpense?.title ?? ''"
      :dialog-label="`Supporting document for ${activeProofExpense?.title ?? ''}`"
      close-label="Close supporting proof preview"
      :meta-badges="activeProofMetaBadges"
      action-mode="open"
      action-label="Open Full"
      @close="activeProofExpense = null"
    />
  </div>
</template>
