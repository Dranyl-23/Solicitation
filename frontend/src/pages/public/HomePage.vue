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
  ShieldCheckIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import {
  animateHeroEntrance,
  animateNumericValue,
  animateScrollReveals,
  animateStaggerGroups,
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

function handleProofModalKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && activeProofExpense.value) {
    activeProofExpense.value = null
  }
}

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
    label: 'Direct Transfer',
    badge: 'Zero Platform Fees',
    headline: 'Send directly via GCash, Maya, or Bank Transfer.',
    description:
      'Copy verified account details or scan the owner QR code directly inside your own banking or e-wallet app. No third-party payment processor takes a cut.',
    icon: ShieldCheckIcon,
  },
  {
    number: '02',
    label: 'Private Proof',
    badge: 'Awaiting Verification',
    headline: 'Upload your transfer receipt without creating an account.',
    description:
      'Enter the exact PHP amount and reference number, then upload your screenshot or PDF. Files are stored privately outside the public web root and generate an instant MGJ tracking code.',
    icon: LockClosedIcon,
  },
  {
    number: '03',
    label: 'Account Match',
    badge: 'Manual Owner Check',
    headline: 'Every submission is matched against the actual receiving account.',
    description:
      'A receipt image is treated strictly as supporting evidence—never automatic proof. The site owner confirms settled funds before approving any gift.',
    icon: DocumentCheckIcon,
  },
  {
    number: '04',
    label: 'Public Ledger',
    badge: 'Payment Verified',
    headline: 'Verified gifts update live totals alongside itemized expenses.',
    description:
      'Only owner-confirmed donations count toward the PHP 30,000 graduation goal, and public supporter recognition remains strictly opt-in by default.',
    icon: EyeSlashIcon,
  },
]

const currentDiscipline = computed(
  () => verificationDisciplines[activeSystemIndex.value] ?? verificationDisciplines[0],
)

// Interactive 3-Step Circular Process Wheel (Overtake "3 Simple steps")
const activeWheelIndex = ref(0)
const simpleSteps = [
  {
    number: '01',
    title: 'Transfer',
    detail:
      'Pick GCash, Maya, or Bank Transfer on the Donate page and send any voluntary amount directly from your own app.',
  },
  {
    number: '02',
    title: 'Submit Proof',
    detail:
      'Record your amount, reference number, and private receipt screenshot to receive an MGJ confirmation code.',
  },
  {
    number: '03',
    title: 'Verified Live',
    detail:
      'Once matched against the receiving account, your contribution updates the public goal and itemized progress.',
  },
]

const currentWheelStep = computed(() => simpleSteps[activeWheelIndex.value] ?? simpleSteps[0])

// Lavender marquee items (tucked beneath dark editorial block)
const marqueeTags = [
  'GCash',
  'Maya',
  'Bank Transfer',
  'Manual Verification',
  'Private Receipts',
  'Zero Platform Fees',
  'Itemized Expenses',
  'Consent-First Recognition',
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
  'Platform fees & gateway cuts shrink every contribution',
  'Mandatory donor account sign-up and third-party tracking',
  'Unverified pledges can inflate public fundraising bars',
  'Opaque spending with no planned vs. actual breakdown',
]

const graduationFundPoints = [
  '100% direct transfer via GCash, Maya, or bank account',
  'Donate with zero registration — private receipt upload',
  'Only owner-confirmed transfers count toward public totals',
  'Public itemized graduation ledger with full refund audit trail',
]

// FAQ Accordion Items
const faqItems = [
  {
    question: 'How are donations verified before counting toward the goal?',
    answer:
      'After you transfer via GCash, Maya, or bank transfer and submit your receipt on the Donate page, your contribution starts as "Awaiting Verification". The site owner checks the actual receiving account before marking it "Payment Verified". Only verified gifts are added to the public fundraising total.',
  },
  {
    question: 'Do I need to create an account to contribute?',
    answer:
      'No. Visitors can read the graduation story, inspect itemized expenses, and submit voluntary contributions with zero sign-up or login required.',
  },
  {
    question: 'Are my payment receipt and email address kept private?',
    answer:
      'Yes. Uploaded receipt files, transfer reference numbers, private messages, and optional email addresses are stored privately outside the public web root and are accessible only to the site owner for verification.',
  },
  {
    question: 'Can I stay anonymous or stay off the Supporters list?',
    answer:
      'Absolutely. Public supporter recognition is off by default. Your name and verified amount only appear on the Supporters list if you explicitly check the opt-in consent box and your transfer is verified.',
  },
  {
    question: 'What happens if a duplicate transfer needs to be refunded?',
    answer:
      'If a verified contribution is returned in full, the owner records a full refund with a documented reason. The record moves to "Refunded", deducts from the public net total, and stays permanently in the audit trail.',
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
  window.addEventListener('keydown', handleProofModalKeydown)
  void siteStore.loadPublicOverview()
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleProofModalKeydown)
  percentTween?.kill()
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
      <div class="overtake-shell-light mx-auto max-w-[1840px] rounded-[24px] px-2.5 pt-9 pb-5 sm:rounded-[30px] sm:px-3.5 sm:pt-16 sm:pb-6 lg:px-4 lg:pt-20 lg:pb-7">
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
            class="mt-12 grid grid-cols-1 items-stretch gap-4 sm:mt-16 sm:gap-5 lg:mt-20 lg:grid-cols-[minmax(0,2.58fr)_minmax(310px,1fr)] xl:mt-[84px] xl:gap-6"
          >
            <!-- Left (~72.2%): Designated Portrait Showcase (Overtake 1.88:1 wide proportion, portrait-safe framing) -->
            <div class="relative h-[320px] overflow-hidden rounded-[22px] bg-ink-dark sm:h-[400px] sm:rounded-[26px] lg:h-[460px] xl:h-[505px] 2xl:h-[560px]">
              <template v-if="siteStore.settings?.portrait_url">
                <img
                  v-if="isPortraitPhoto"
                  :src="siteStore.settings.portrait_url"
                  alt=""
                  aria-hidden="true"
                  class="pointer-events-none absolute inset-0 h-full w-full scale-110 object-cover opacity-80 blur-2xl"
                />
                <img
                  :src="siteStore.settings.portrait_url"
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
                    Single-owner personal graduation fund
                  </p>
                </div>
                <span class="shrink-0 rounded-full bg-overtake-lime px-2.5 py-1 text-[10px] font-bold text-ink-dark sm:px-3 sm:text-[11px]">
                  Verified Ledger
                </span>
              </div>
            </div>

            <!-- Right (~27.8%): Overtake Compact Dark Teal Metric Card (0.725:1 vertical ratio) -->
            <div class="flex flex-col justify-between rounded-[22px] bg-overtake-teal p-5 text-on-primary sm:rounded-[26px] sm:p-7 lg:h-[460px] xl:h-[505px] xl:p-8 2xl:h-[560px]">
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
                    <p class="text-xs font-medium text-dark-muted">Verified Progress</p>
                    <p class="mt-0.5 font-mono text-xs font-semibold text-overtake-lime tabular-nums">
                      {{ formatPhp(siteStore.progress?.total_raised ?? '0.00') }} / {{ formatPhp(siteStore.progress?.goal_amount ?? '30000.00') }}
                    </p>
                  </div>
                </div>
              </div>

              <!-- Hairline Divider + Bottom Metric & 12-Bar Lavender Histogram -->
              <div class="mt-6 border-t border-on-primary/12 pt-5 xl:mt-7 xl:pt-6">
                <p class="max-w-[26ch] text-base leading-snug font-medium text-on-primary sm:text-lg xl:text-[1.2rem]">
                  Built for clarity, privacy, and 100% owner verification
                </p>

                <div class="mt-4 flex items-baseline justify-between gap-3">
                  <span class="text-xs font-medium text-dark-muted">
                    Verified contributions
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
          <div class="mt-7 flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 border-t border-foreground/8 pt-5 text-center text-xs font-medium text-muted-foreground sm:mt-9 sm:gap-x-6 sm:pt-6 sm:text-sm">
            <span>Direct manual transfers:</span>
            <span class="font-semibold text-foreground">GCash</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-semibold text-foreground">Maya</span>
            <span aria-hidden="true">&middot;</span>
            <span class="font-semibold text-foreground">Bank Transfer</span>
            <span class="hidden sm:inline" aria-hidden="true">&middot;</span>
            <span class="w-full sm:w-auto">No donor account required</span>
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
      <div class="mx-auto max-w-[1840px] overflow-hidden rounded-[24px] bg-overtake-lavender sm:rounded-[30px]">
        <div class="overtake-shell-dark overtake-shell-dark-flat-bottom rounded-t-[24px] rounded-b-none px-5 py-12 sm:rounded-t-[30px] sm:px-10 sm:py-20 lg:px-12 lg:py-24 xl:px-14">
          <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

          <div class="relative z-10 space-y-12 sm:space-y-18 lg:space-y-24">
            <!-- Top Half: Personal Graduation Story Editorial Statement -->
            <div data-gsap="reveal" class="max-w-5xl space-y-5 sm:space-y-7">
              <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/14 bg-dark-surface px-3.5 py-1.5 text-xs font-medium text-on-primary sm:px-4">
                <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                <span>My graduation story</span>
                <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
              </span>

              <h2
                id="story-heading"
                class="text-2xl leading-[1.22] font-medium tracking-[-0.025em] text-on-primary sm:text-4xl lg:text-[2.75rem]"
              >
                {{ siteStore.settings?.story_title || 'A sincere personal effort toward graduation.' }}
                <span class="text-overtake-lime">
                  Every contribution has a verified receipt attached,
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
                Reaching graduation is a milestone built on years of study, perseverance, and the encouragement of family, mentors, and friends. Voluntary transfers via GCash, Maya, or bank transfer go directly toward documented graduation costs with zero platform cuts.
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
                  <p>One owner account. No middlemen, no inflated totals, no hidden fees.</p>
                </div>
              </div>
            </div>

            <!-- Bottom Half: Interactive 01-04 Verification System (Overtake Vertical Tab Showcase) -->
            <div
              id="how-it-works"
              data-gsap="reveal"
              class="grid grid-cols-1 items-center gap-8 border-t border-on-primary/10 pt-10 sm:gap-10 sm:pt-14 lg:grid-cols-12 lg:gap-14 lg:pt-18"
            >
              <!-- Left Column: Heading + Numbered 01-04 Vertical Interactive Tabs -->
              <div class="space-y-5 sm:space-y-6 lg:col-span-6">
                <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/14 bg-dark-surface px-3.5 py-1.5 text-xs font-medium text-on-primary sm:px-4">
                  <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                  <span>Four steps, one transparent loop</span>
                  <span class="h-1.5 w-1.5 rounded-full bg-overtake-lime" aria-hidden="true" />
                </span>

                <h3 class="text-2xl leading-[1.12] font-medium tracking-[-0.03em] text-on-primary sm:text-4xl lg:text-[2.75rem]">
                  How every verified gift works.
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
                  class="flex flex-col justify-between rounded-[22px] border border-on-primary/10 bg-dark-surface p-5 sm:min-h-[380px] sm:rounded-[26px] sm:p-9"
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

                    <h4 class="text-xl leading-snug font-medium tracking-[-0.025em] text-on-primary sm:text-3xl">
                      {{ currentDiscipline.headline }}
                    </h4>

                    <p class="text-sm leading-relaxed text-dark-muted sm:text-base">
                      {{ currentDiscipline.description }}
                    </p>
                  </div>

                  <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-on-primary/10 pt-5 sm:mt-8 sm:pt-6">
                    <span class="text-xs font-medium text-dark-subtle">
                      Receipt is evidence only — owner confirms actual transfer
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
      class="mx-auto max-w-[1560px] px-4 py-14 sm:px-6 sm:py-24 lg:px-10"
    >
      <div data-gsap="reveal" class="mx-auto max-w-2xl text-center">
        <h2
          id="progress-heading"
          class="text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl lg:text-[3.5rem]"
        >
          Progress you can verify.
        </h2>
        <p class="mx-auto mt-3 max-w-[58ch] text-sm leading-relaxed text-muted-foreground sm:mt-4 sm:text-base">
          Every donation starts as Awaiting Verification and only updates the public totals below after direct owner confirmation.
        </p>
      </div>

      <!-- Exact Overtake 3-Card Asymmetric Bento Grid -->
      <div data-gsap="stagger-group" class="mt-9 grid grid-cols-1 gap-4 sm:mt-12 sm:gap-5 md:grid-cols-2 lg:gap-6">
        <!-- Card 1: Warm Butter-Yellow Verified Raised Card -->
        <article
          data-gsap="stagger-item"
          class="flex min-h-[200px] flex-col justify-between rounded-[24px] bg-overtake-butter p-5 text-ink-dark sm:min-h-[260px] sm:rounded-[26px] sm:p-7 lg:p-8"
        >
          <div>
            <span class="inline-flex items-center rounded-full bg-ink-dark/85 px-3.5 py-1 text-xs font-semibold text-on-primary">
              Verified Raised
            </span>
          </div>
          <div class="mt-7 sm:mt-10">
            <p class="font-mono text-3xl font-bold tracking-[-0.03em] text-ink-dark tabular-nums sm:text-5xl">
              {{ formatPhp(siteStore.progress?.total_raised ?? '0.00') }}
            </p>
            <p class="mt-2 max-w-[34ch] text-xs leading-relaxed text-ink-dark/80 sm:mt-2.5 sm:text-sm">
              Total owner-confirmed gifts currently supporting documented graduation costs.
            </p>
          </div>
        </article>

        <!-- Card 2: Soft Neutral Stone Goal Card with 9-Bar Lavender Indicator -->
        <article
          data-gsap="stagger-item"
          class="flex min-h-[200px] flex-col justify-between rounded-[24px] bg-surface-subtle p-5 text-foreground sm:min-h-[260px] sm:rounded-[26px] sm:p-7 lg:p-8"
        >
          <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-medium text-muted-foreground sm:text-sm">
              Fundraising<span class="block">target</span>
            </p>
            <span class="rounded-full bg-card px-3 py-1 font-mono text-xs font-semibold text-foreground tabular-nums sm:px-3.5">
              {{ clampedProgressPercent.toFixed(0) }}% funded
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
          class="grid grid-cols-1 items-center gap-6 rounded-[24px] bg-overtake-teal p-5 text-center text-on-primary sm:rounded-[26px] sm:p-8 md:col-span-2 md:grid-cols-12 md:gap-8 md:text-left lg:p-10"
        >
          <div class="md:col-span-5">
            <div class="relative mx-auto aspect-16/10 max-w-[260px] overflow-hidden rounded-full bg-luminous-gold-soft sm:max-w-sm lg:max-w-[380px]">
              <img
                :src="capIllustrationUrl"
                alt="Graduation cap and rolled diploma"
                class="h-full w-full scale-105 object-cover object-center"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-overtake-teal/90 via-overtake-teal/20 to-transparent" aria-hidden="true" />
              <span class="absolute inset-x-0 bottom-2.5 text-center text-[11px] font-semibold tracking-wide text-on-primary sm:bottom-3 sm:text-xs">
                Documented Budget
              </span>
            </div>
          </div>

          <div class="space-y-3 sm:space-y-4 md:col-span-7">
            <p class="text-xs font-medium text-dark-muted sm:text-sm">
              Planned graduation expense total
            </p>
            <p class="font-mono text-3xl font-bold tracking-[-0.03em] text-overtake-lime tabular-nums sm:text-5xl">
              {{ formatPhp(siteStore.expenseSummary.planned_total) }}
            </p>
            <p class="text-xs leading-relaxed text-dark-subtle sm:text-sm">
              Actual paid so far:
              <strong class="font-mono font-semibold text-on-primary tabular-nums">
                {{ formatPhp(siteStore.expenseSummary.actual_paid_total) }}
              </strong>
              <span class="mx-1.5">&middot;</span>
              Remaining:
              <strong class="font-mono font-semibold text-on-primary tabular-nums">
                {{ formatPhp(siteStore.progress?.remaining_goal ?? '30000.00') }}
              </strong>
            </p>
            <div class="flex justify-center pt-1 md:justify-start">
              <RouterLink
                to="/donate"
                class="btn-overtake-white group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none sm:text-sm"
              >
                <span>Contribute toward an item</span>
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
        class="mt-8 grid grid-cols-1 gap-6 divide-y divide-border/70 text-center sm:mt-12 sm:grid-cols-3 sm:gap-10 sm:divide-y-0"
      >
        <div data-gsap="stagger-item" class="pt-6 first:pt-0 sm:pt-0">
          <dd class="font-mono text-4xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            {{ siteStore.progress?.verified_count ?? 0 }}<span class="text-overtake-lavender">+</span>
          </dd>
          <dt class="mt-2 text-xs text-muted-foreground sm:mt-2.5 sm:text-sm">
            Owner-verified contributions counted publicly
          </dt>
        </div>

        <div data-gsap="stagger-item" class="pt-6 sm:pt-0">
          <dd class="font-mono text-4xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            {{ siteStore.expenses.length }}<span class="text-overtake-lavender">+</span>
          </dd>
          <dt class="mt-2 text-xs text-muted-foreground sm:mt-2.5 sm:text-sm">
            Itemized graduation expenses published openly
          </dt>
        </div>

        <div data-gsap="stagger-item" class="pt-6 sm:pt-0">
          <dd class="font-mono text-4xl font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-5xl lg:text-6xl">
            100<span class="text-overtake-lavender">%</span>
          </dd>
          <dt class="mt-2 text-xs text-muted-foreground sm:mt-2.5 sm:text-sm">
            Direct to graduation with zero platform fees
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
      class="mx-auto max-w-[1680px] space-y-12 px-4 py-12 sm:space-y-16 sm:px-6 sm:py-22 lg:px-10"
    >
      <!-- Top Overtake Asymmetric Split: Stone Left Summary Card + Responsive 3-Step Dark Teal Container -->
      <div data-gsap="reveal" class="grid grid-cols-1 items-center gap-6 sm:gap-8 lg:grid-cols-12 lg:gap-10">
        <div class="flex flex-col justify-between rounded-[24px] bg-surface-subtle p-5 sm:min-h-[400px] sm:rounded-[30px] sm:p-9 lg:col-span-6 lg:p-10">
          <div class="flex flex-col items-start justify-between gap-2.5 sm:flex-row sm:gap-4">
            <h2
              id="expenses-heading"
              class="text-3xl leading-[1.08] font-semibold tracking-[-0.03em] text-foreground sm:max-w-[12ch] sm:text-4xl lg:text-[2.75rem]"
            >
              Where every peso goes.
            </h2>
            <p class="max-w-[30ch] text-xs leading-relaxed text-muted-foreground sm:max-w-[26ch] sm:text-sm">
              Planned graduation estimates compared transparently against actual expenses paid.
            </p>
          </div>

          <!-- Clean Side-by-Side Row on Mobile & Desktop (Zero awkward wrap or box seam) -->
          <div class="mt-6 flex items-center gap-4 rounded-[20px] bg-card p-3.5 sm:mt-8 sm:items-end sm:justify-between sm:bg-transparent sm:p-0">
            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-[16px] bg-luminous-gold-soft sm:h-44 sm:w-44 sm:rounded-[22px]">
              <img
                :src="capIllustrationUrl"
                alt="Graduation cap and diploma"
                class="h-full w-full scale-105 object-cover"
              />
            </div>

            <div class="min-w-0 flex-1 text-left sm:text-right">
              <p class="font-mono text-4xl leading-none font-bold tracking-[-0.04em] text-foreground tabular-nums sm:text-6xl">
                {{ siteStore.expenses.length }}
              </p>
              <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground sm:ml-auto sm:max-w-[22ch]">
                Published expense items in the live graduation budget.
              </p>
            </div>
          </div>
        </div>

        <!-- Overtake 3-Step Dark Container (Clean squircle card on phones, full circular wheel on sm+) -->
        <div class="flex justify-center lg:col-span-6">
          <div class="flex w-full flex-col items-center justify-between gap-5 rounded-[28px] bg-overtake-teal p-6 text-center text-on-primary sm:aspect-square sm:max-w-[440px] sm:gap-4 sm:rounded-full sm:p-11 lg:max-w-[470px] lg:p-12">
            <p class="text-xs font-semibold tracking-wider text-dark-muted uppercase">
              3 Simple Steps
            </p>

            <div class="w-full rounded-[22px] bg-overtake-lime px-5 py-5 text-ink-dark shadow-md sm:max-w-[290px] sm:rounded-[24px] sm:px-6 sm:py-6 lg:max-w-[310px]">
              <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-card font-mono text-xs font-bold text-ink-dark sm:h-10 sm:w-10">
                {{ currentWheelStep.number }}
              </span>
              <h3 class="mt-2.5 text-xl font-semibold tracking-[-0.025em] text-ink-dark sm:mt-3 sm:text-2xl">
                {{ currentWheelStep.title }}
              </h3>
              <p class="mt-1.5 text-xs leading-relaxed text-ink-dark/85 sm:mt-2 sm:text-sm">
                {{ currentWheelStep.detail }}
              </p>
            </div>

            <!-- Interactive 3-Segment Step Controls -->
            <div
              class="flex w-full max-w-[230px] items-center gap-2.5"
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
                class="flex min-h-11 flex-1 items-center focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                @click="activeWheelIndex = idx"
              >
                <span
                  class="block h-1.5 w-full rounded-full transition-colors"
                  :class="activeWheelIndex === idx ? 'bg-overtake-lime' : 'bg-on-primary/25 hover:bg-on-primary/45'"
                />
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Itemized Expense Table + Segmented Filter -->
      <div data-gsap="reveal" class="space-y-5 sm:space-y-6">
        <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
          <div>
            <p class="text-xs font-semibold tracking-wider text-accent uppercase">Itemized Ledger</p>
            <h3 class="mt-1 text-2xl font-semibold tracking-[-0.025em] text-foreground sm:text-3xl">
              Graduation Expense Breakdown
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
              class="min-h-10 rounded-full px-3 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:px-5 sm:text-sm"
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
          <!-- Desktop Ledger Table -->
          <div class="hidden overflow-hidden rounded-[26px] border border-border bg-card md:block">
            <table class="w-full border-collapse text-left text-sm">
              <thead class="border-b border-border bg-surface-subtle text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                <tr>
                  <th scope="col" class="px-6 py-4">Expense Item</th>
                  <th scope="col" class="px-5 py-4 text-right">Planned</th>
                  <th scope="col" class="px-5 py-4 text-right">Actual Paid</th>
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
                        {{ expenseCompletionPercent(item.planned_amount, item.actual_amount) }}% of plan
                      </span>
                    </div>
                    <div v-if="item.has_public_proof && item.proof_url" class="mt-2.5">
                      <button
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-border bg-surface-subtle px-3.5 text-xs font-semibold text-foreground transition-colors hover:border-ink-dark hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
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
              class="rounded-[22px] bg-surface-subtle p-5"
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
              <p v-if="item.description" class="mt-2 text-xs leading-relaxed text-muted-foreground">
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
                <span class="font-mono text-[11px] text-muted-foreground tabular-nums">
                  {{ expenseCompletionPercent(item.planned_amount, item.actual_amount) }}% of plan
                </span>
              </div>
              <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-border pt-3 text-xs">
                <div>
                  <dt class="text-muted-foreground">Planned</dt>
                  <dd class="mt-0.5 font-mono font-semibold text-foreground tabular-nums">
                    {{ formatPhp(item.planned_amount) }}
                  </dd>
                </div>
                <div>
                  <dt class="text-muted-foreground">Actual Paid</dt>
                  <dd class="mt-0.5 font-mono font-semibold text-foreground tabular-nums">
                    {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                  </dd>
                </div>
              </dl>
              <div v-if="item.has_public_proof && item.proof_url" class="mt-3.5 border-t border-border/70 pt-3">
                <button
                  type="button"
                  class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-full border border-border bg-card px-4 text-xs font-semibold text-foreground transition-colors hover:border-ink-dark hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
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
      <div class="overtake-shell-dark mx-auto max-w-[1840px] rounded-[24px] px-5 py-12 sm:rounded-[30px] sm:px-10 sm:py-20 lg:px-12 lg:py-24 xl:px-14">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

        <div data-gsap="reveal" class="relative z-10 mx-auto max-w-[1440px]">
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
              <span class="block">Different clarity.</span>
            </h2>
          </div>

          <!-- 2-Column VS Comparison with Centered Circular VS Badge -->
          <div class="relative mt-9 grid grid-cols-1 gap-5 sm:mt-12 md:grid-cols-2 md:gap-8">
            <!-- Left Column: Typical Crowdfunding -->
            <div class="space-y-3.5 sm:space-y-4">
              <div class="flex min-h-13 items-center justify-center rounded-2xl bg-dark-surface px-5 text-center text-sm font-medium text-dark-muted sm:min-h-15 sm:px-6 sm:text-base">
                Typical Crowdfunding Platforms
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
          <div class="mx-auto mt-10 flex max-w-3xl flex-col items-center gap-5 rounded-[22px] border border-on-primary/10 bg-dark-surface p-5 sm:mt-14 sm:flex-row sm:gap-6 sm:rounded-[24px] sm:p-7">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-[16px] bg-overtake-teal text-overtake-lime sm:h-24 sm:w-24 sm:rounded-[18px]">
              <AcademicCapIcon class="h-9 w-9 sm:h-10 sm:w-10" aria-hidden="true" />
            </div>
            <div class="text-center sm:text-left">
              <blockquote class="text-sm leading-relaxed font-medium text-on-primary sm:text-lg">
                “Every contribution—whether large or small—is verified personally, appreciated deeply, and put strictly toward graduation essentials.”
              </blockquote>
              <p class="mt-3 text-xs font-medium text-dark-subtle sm:text-sm">
                <strong class="font-semibold text-on-primary">
                  {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
                </strong>
                &nbsp;&bull;&nbsp;Personal Fund Owner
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
      class="mx-auto max-w-[1680px] px-4 py-14 sm:px-6 sm:py-22 lg:px-10"
    >
      <div class="grid grid-cols-1 items-start gap-10 sm:gap-12 lg:grid-cols-12 lg:gap-14">
        <!-- Left: FAQ Accordion -->
        <div id="faq" data-gsap="reveal" class="space-y-6 lg:col-span-7">
          <div class="space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-4 py-1.5 text-xs font-medium text-foreground">
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
              <span>Frequently asked questions</span>
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            </span>
            <h2 class="text-3xl leading-[1.1] font-semibold tracking-[-0.03em] text-foreground sm:text-4xl">
              Honest answers before you give.
            </h2>
          </div>

          <div class="space-y-3">
            <details
              v-for="(item, idx) in faqItems"
              :key="idx"
              class="faq-item group"
            >
              <summary
                class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-[22px] px-6 py-4 text-left text-sm font-semibold text-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:text-base"
              >
                <span>{{ item.question }}</span>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-card text-foreground transition-transform duration-200 group-open:rotate-180">
                  <ChevronDownIcon class="h-4 w-4" aria-hidden="true" />
                </span>
              </summary>
              <div class="px-6 pt-0 pb-5 text-sm leading-relaxed text-muted-foreground">
                {{ item.answer }}
              </div>
            </details>
          </div>
        </div>

        <!-- Right: Consent-Aware Verified Supporters Wall -->
        <div id="supporters" data-gsap="reveal" class="space-y-6 lg:col-span-5">
          <div class="space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-4 py-1.5 text-xs font-medium text-foreground">
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
              <span>Verified supporters</span>
              <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            </span>
            <h2 class="text-3xl leading-[1.1] font-semibold tracking-[-0.03em] text-foreground sm:text-4xl">
              Grateful for your support.
            </h2>
            <p class="text-sm text-muted-foreground">
              Only verified donations whose donors explicitly opted into public recognition appear below.
            </p>
          </div>

          <EmptyState
            v-if="!siteStore.loading && siteStore.supporters.length === 0"
            title="No public supporter listings yet"
            description="Verified supporters who opt into public recognition will appear here with heartfelt gratitude."
          />

          <ul v-else-if="siteStore.supporters.length > 0" class="space-y-3">
            <li
              v-for="supporter in siteStore.supporters"
              :key="supporter.reference_code"
              class="flex items-center justify-between gap-3.5 rounded-[22px] bg-surface-subtle p-4.5"
            >
              <div class="flex min-w-0 items-center gap-3.5">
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
                      Verified {{ formatManilaDate(supporter.verified_at) }}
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
    <Teleport to="body">
      <div
        v-if="activeProofExpense && activeProofExpense.proof_url"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        :aria-label="`Supporting document for ${activeProofExpense.title}`"
      >
        <div
          class="glass-scrim fixed inset-0"
          aria-hidden="true"
          @click="activeProofExpense = null"
        />
        <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-[26px] border border-border bg-card shadow-2xl">
          <div class="flex items-start justify-between gap-4 border-b border-border px-5 py-4 sm:px-6">
            <div class="min-w-0">
              <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                {{ activeProofExpense.category_name }} &middot; {{ activeProofExpense.status === 'paid' ? 'Official Receipt' : 'Price Proof / Estimate' }}
              </p>
              <h3 class="mt-0.5 truncate text-lg font-semibold text-foreground">
                {{ activeProofExpense.title }}
              </h3>
              <p class="mt-1 font-mono text-xs text-muted-foreground tabular-nums">
                Planned: {{ formatPhp(activeProofExpense.planned_amount) }}
                <template v-if="activeProofExpense.actual_amount !== null">
                  &middot; Actual Paid: {{ formatPhp(activeProofExpense.actual_amount) }}
                </template>
                <template v-if="activeProofExpense.incurred_at">
                  &middot; {{ formatManilaDate(activeProofExpense.incurred_at) }}
                </template>
              </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
              <a
                :href="activeProofExpense.proof_url"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-overtake-outline inline-flex min-h-10 items-center gap-1.5 rounded-full px-3.5 text-xs font-semibold text-foreground"
              >
                <span>Open Full</span>
                <ArrowUpRightIcon class="h-3.5 w-3.5" aria-hidden="true" />
              </a>
              <button
                type="button"
                aria-label="Close supporting proof preview"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-surface-subtle text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="activeProofExpense = null"
              >
                <XMarkIcon class="h-5 w-5" aria-hidden="true" />
              </button>
            </div>
          </div>

          <div class="flex-1 overflow-auto bg-surface-subtle p-4 sm:p-6">
            <iframe
              v-if="activeProofExpense.proof_mime_type === 'application/pdf'"
              :src="activeProofExpense.proof_url"
              :title="`Supporting PDF for ${activeProofExpense.title}`"
              class="h-[68vh] w-full rounded-2xl border border-border bg-card"
            />
            <img
              v-else
              :src="activeProofExpense.proof_url"
              :alt="`Supporting document for ${activeProofExpense.title}`"
              class="mx-auto max-h-[68vh] w-auto rounded-2xl border border-border bg-card object-contain"
            />
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
