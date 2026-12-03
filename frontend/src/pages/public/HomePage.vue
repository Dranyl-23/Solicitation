<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  AcademicCapIcon,
  ArrowRightIcon,
  CheckCircleIcon,
  ChevronDownIcon,
  ClockIcon,
  DocumentCheckIcon,
  EnvelopeIcon,
  EyeSlashIcon,
  HeartIcon,
  LockClosedIcon,
  PauseIcon,
  PlayIcon,
  ShieldCheckIcon,
  UserGroupIcon,
} from '@heroicons/vue/24/outline'
import ProgressBar from '@/components/ProgressBar.vue'
import EmptyState from '@/components/EmptyState.vue'
import {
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
const capIllustrationUrl = '/email/hero-graduation-cap.jpg'

// 1. Hero Cycling Headline (Accessible: Pause/Play + Reduced Motion + Hover Pause)
const heroPhrases = [
  'Sincere gratitude',
  'Honest giving',
  'Verified progress',
  'Itemized expenses',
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

// 2. Expense Ledger Filter (Bobbin Segmented Pill Switch)
const expenseFilter = ref<'all' | 'planned' | 'paid'>('all')

const filteredExpenses = computed(() => {
  if (expenseFilter.value === 'all') return siteStore.expenses
  return siteStore.expenses.filter((item) => item.status === expenseFilter.value)
})

const recentSupporters = computed(() => siteStore.supporters.slice(0, 3))

const storyParagraphs = computed(() => {
  const raw = siteStore.settings?.story_body?.trim()
  if (!raw) return []
  return raw
    .split(/\n{2,}/)
    .map((p) => p.trim())
    .filter(Boolean)
})

// 3. Compact 4-Step Verification Strip
const verificationSteps = [
  {
    number: '01',
    title: 'Transfer Directly',
    detail: 'Send via GCash, Maya, or bank transfer with zero platform fees.',
  },
  {
    number: '02',
    title: 'Upload Proof',
    detail: 'Submit your receipt privately and get an MGJ tracking code.',
  },
  {
    number: '03',
    title: 'Manual Check',
    detail: 'Owner confirms funds directly in the actual receiving account.',
  },
  {
    number: '04',
    title: 'Counted Publicly',
    detail: 'Only verified gifts update totals alongside itemized expenses.',
  },
]

// 4. Compact Trust Ribbon Pillars
const trustPillars = [
  {
    icon: ShieldCheckIcon,
    title: 'Manual Verification',
    caption: 'Checked against real accounts',
  },
  {
    icon: LockClosedIcon,
    title: 'Private Receipts',
    caption: 'Stored off public paths',
  },
  {
    icon: DocumentCheckIcon,
    title: 'Itemized Ledger',
    caption: 'Planned vs. actual paid',
  },
  {
    icon: EyeSlashIcon,
    title: 'Consent-First',
    caption: 'Opt-in public listing only',
  },
]

// 5. FAQ Accordion Items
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
  void siteStore.loadPublicOverview()
  startHeroCycle()
})

onUnmounted(() => {
  stopHeroCycle()
})
</script>

<template>
  <div ref="pageRef" class="w-full">
    <!-- ====================================================================
         BAND 1: PERSONAL ATMOSPHERIC DARK HERO + FRAMED TOGA PORTRAIT
         ==================================================================== -->
    <section
      aria-label="Graduation fundraiser overview"
      class="bobbin-hero-bg relative overflow-hidden text-on-primary"
      @mouseenter="stopHeroCycle"
      @mouseleave="startHeroCycle"
    >
      <div class="bobbin-hero-grid pointer-events-none absolute inset-0" aria-hidden="true" />

      <div class="relative mx-auto max-w-7xl px-5 pt-14 pb-24 sm:px-8 sm:pt-18 sm:pb-28 lg:px-12 lg:pt-20 lg:pb-30">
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

        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">
          <!-- Left Editorial Display Copy & Pill CTAs -->
          <div class="space-y-6 lg:col-span-7">
            <div data-gsap="hero-item" class="inline-flex items-center gap-3">
              <span class="inline-flex items-center gap-2 rounded-full border border-on-primary/18 bg-on-primary/8 px-3.5 py-1.5 text-[11px] font-bold tracking-[0.16em] text-luminous-gold uppercase">
                <span class="h-1.5 w-1.5 rounded-full bg-luminous-gold" aria-hidden="true" />
                <span>Dream &bull; Study &bull; Graduate</span>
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

            <h1 data-gsap="hero-item" class="space-y-1">
              <span class="block font-sans text-4xl leading-[1.04] font-normal tracking-[-0.03em] text-on-primary sm:text-5xl lg:text-[4rem]">
                <span>{{ currentHeroPhrase }}</span>
                <span
                  aria-hidden="true"
                  class="cursor-blink ml-1 inline-block font-light text-luminous-gold"
                >|</span>
              </span>
              <span class="block font-editorial text-4xl leading-[1.05] font-normal tracking-[-0.025em] text-luminous-gold sm:text-5xl lg:text-[4.15rem]">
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

            <div data-gsap="hero-item" class="flex flex-wrap items-center gap-3.5 pt-1">
              <RouterLink
                to="/donate"
                class="btn-bobbin-gold group inline-flex min-h-13 items-center gap-2.5 rounded-full px-7 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none sm:text-base"
              >
                <HeartIcon class="h-4.5 w-4.5" aria-hidden="true" />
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

            <p
              data-gsap="hero-item"
              class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-xs text-dark-subtle"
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

          <!-- Right Personal Framed Portrait (or Refractive Glass Ring fallback when no photo uploaded yet) -->
          <div data-gsap="hero-card" class="lg:col-span-5">
            <div
              v-if="siteStore.settings?.portrait_url"
              class="glass-bevel mx-auto max-w-sm rounded-[28px] p-3 lg:ml-auto lg:mr-0"
            >
              <div class="relative overflow-hidden rounded-[22px] bg-dark-surface">
                <img
                  :src="siteStore.settings.portrait_url"
                  :alt="siteStore.settings.owner_display_name || 'Graduation fundraiser owner portrait'"
                  class="aspect-4/5 w-full object-cover object-top"
                />
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-dark/90 via-ink-dark/35 to-transparent p-5">
                  <div class="flex items-end justify-between gap-3">
                    <div>
                      <p class="font-editorial text-lg font-medium text-on-primary">
                        {{ siteStore.settings.owner_display_name || 'My Graduation Journey' }}
                      </p>
                      <p class="text-[11px] font-medium text-dark-muted">
                        Personal Graduation Fund
                      </p>
                    </div>
                    <span class="font-editorial text-lg italic text-luminous-gold">
                      Thank you!
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <ProgressBar
              v-else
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
         BAND 2: 3-CARD BENTO DASHBOARD STRIP (OVERLAPPING HERO CLEANLY)
         ==================================================================== -->
    <section
      aria-labelledby="overview-strip-heading"
      class="relative z-10 mx-auto -mt-12 max-w-7xl px-5 sm:px-8 lg:px-12"
    >
      <h2 id="overview-strip-heading" class="sr-only">Live Fundraising Snapshot</h2>

      <div
        data-gsap="stagger-group"
        class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
      >
        <!-- Bento Card 1: Verified Donation Progress Ring -->
        <div data-gsap="stagger-item">
          <ProgressBar
            variant="bento-ring"
            :total-raised="siteStore.progress?.total_raised ?? '0.00'"
            :goal-amount="siteStore.progress?.goal_amount ?? '30000.00'"
            :remaining-goal="siteStore.progress?.remaining_goal ?? '30000.00'"
            :progress-percent="siteStore.progress?.progress_percent ?? 0"
            :verified-count="siteStore.progress?.verified_count ?? 0"
          />
        </div>

        <!-- Bento Card 2: Recent Verified Supporters (100% Real API Data, Opt-In Only) -->
        <article
          data-gsap="stagger-item"
          class="bento-card flex h-full flex-col justify-between rounded-[24px] p-6"
        >
          <div>
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-surface-subtle text-foreground">
                  <UserGroupIcon class="h-4 w-4" aria-hidden="true" />
                </span>
                <h3 class="font-sans text-sm font-bold text-foreground">Recent Verified Gifts</h3>
              </div>
              <a
                href="#supporters"
                class="inline-flex items-center gap-1 text-xs font-bold text-accent underline-offset-4 hover:underline"
              >
                <span>View all</span>
                <ArrowRightIcon class="h-3.5 w-3.5" aria-hidden="true" />
              </a>
            </div>

            <ul
              v-if="recentSupporters.length > 0"
              class="mt-4 divide-y divide-border/60"
            >
              <li
                v-for="supporter in recentSupporters"
                :key="supporter.reference_code"
                class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-0"
              >
                <div class="flex min-w-0 items-center gap-3">
                  <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-surface-subtle font-editorial text-xs font-bold text-foreground"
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
                <span class="shrink-0 font-mono text-sm font-bold text-foreground tabular-nums">
                  {{ formatPhp(supporter.verified_amount) }}
                </span>
              </li>
            </ul>

            <div
              v-else
              class="mt-5 rounded-2xl bg-surface-subtle/80 p-5 text-center"
            >
              <p class="text-sm font-bold text-foreground">
                No public supporter listings yet
              </p>
              <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                Verified gifts from donors who opt into public recognition appear here. Anonymous and private gifts stay private.
              </p>
            </div>
          </div>

          <p class="mt-4 border-t border-border/60 pt-3 text-xs text-muted-foreground">
            Total verified contributions:
            <strong class="font-mono font-bold text-foreground tabular-nums">
              {{ siteStore.progress?.verified_count ?? 0 }}
            </strong>
          </p>
        </article>

        <!-- Bento Card 3: Luminous Gold Quick-Donate CTA Card -->
        <article
          data-gsap="stagger-item"
          class="relative flex h-full flex-col justify-between overflow-hidden rounded-[24px] bg-luminous-gold p-6 text-ink-dark shadow-sm md:col-span-2 lg:col-span-1"
        >
          <div class="relative z-10 space-y-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-ink-dark/10 text-ink-dark">
              <HeartIcon class="h-5 w-5" aria-hidden="true" />
            </span>
            <h3 class="font-editorial text-2xl leading-tight font-medium text-ink-dark sm:text-[1.7rem]">
              Your support helps me reach graduation.
            </h3>
            <p class="max-w-[30ch] text-sm leading-relaxed text-ink-dark/80">
              Every voluntary gift via GCash, Maya, or bank transfer goes directly to documented graduation costs.
            </p>
          </div>

          <div class="relative z-10 mt-6 flex items-end justify-between gap-3">
            <RouterLink
              to="/donate"
              class="btn-bobbin-dark group inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full px-5 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ink-dark focus-visible:ring-offset-2 focus-visible:ring-offset-luminous-gold focus-visible:outline-none sm:text-sm"
            >
              <span>Donate now</span>
              <ArrowRightIcon
                class="h-4 w-4 text-luminous-gold transition-transform duration-200 group-hover:translate-x-1"
                aria-hidden="true"
              />
            </RouterLink>

            <img
              :src="capIllustrationUrl"
              alt=""
              aria-hidden="true"
              class="pointer-events-none -mr-2 -mb-2 w-28 shrink-0 rounded-xl object-contain mix-blend-multiply sm:w-32"
            />
          </div>
        </article>
      </div>
    </section>

    <!-- ====================================================================
         BAND 3: PERSONAL SOLICITATION LETTER + EDITORIAL PULL QUOTE
         ==================================================================== -->
    <section
      id="story"
      aria-labelledby="story-heading"
      class="mx-auto max-w-7xl px-5 py-18 sm:px-8 sm:py-22 lg:px-12"
    >
      <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-14">
        <!-- Left Personal Narrative -->
        <div data-gsap="reveal" class="space-y-5 lg:col-span-7">
          <div class="flex items-center gap-3">
            <div class="relative inline-flex items-center">
              <span aria-hidden="true" class="absolute -inset-1 rotate-12 rounded-[12px] bg-muted" />
              <span class="relative flex h-11 w-11 items-center justify-center rounded-[10px] bg-luminous-gold text-ink-dark shadow-xs">
                <AcademicCapIcon class="h-6 w-6" aria-hidden="true" />
              </span>
            </div>
            <p class="eyebrow text-accent">About Me &middot; Personal Letter</p>
          </div>

          <h2
            id="story-heading"
            class="font-editorial text-4xl leading-[1.08] font-normal text-foreground sm:text-5xl"
          >
            {{ siteStore.settings?.story_title || 'A Note on My Graduation Journey' }}
          </h2>

          <div class="editorial-rule" aria-hidden="true" />

          <div
            v-if="storyParagraphs.length > 0"
            class="max-w-[62ch] space-y-4 text-base leading-[1.75] text-foreground/90"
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
            class="max-w-[62ch] space-y-4 text-base leading-[1.75] text-foreground/90"
          >
            <p class="editorial-dropcap">
              Thank you for taking a moment to visit this page. Reaching graduation is a milestone built on years of study, late nights, perseverance, and the encouragement of family, mentors, and friends who believed in this dream along the way.
            </p>
            <p>
              To help cover essential graduation requirements transparently, every intended expense is itemized below and every voluntary transfer—via GCash, Maya, or bank transfer—is checked directly against the receiving account before being added to the public fundraising total.
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
            <div>
              <p class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                With sincere gratitude
              </p>
              <p class="mt-0.5 font-editorial text-2xl font-medium text-foreground">
                {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
              </p>
            </div>
            <a
              href="#expenses"
              class="glass-pill group inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <span>See expense breakdown</span>
              <ArrowRightIcon
                class="h-3.5 w-3.5 text-accent transition-transform duration-200 group-hover:translate-x-0.5"
                aria-hidden="true"
              />
            </a>
          </div>
        </div>

        <!-- Right Editorial Pull-Quote & Live Milestone Facts -->
        <aside data-gsap="reveal" class="lg:col-span-5">
          <div class="bento-card rounded-[26px] p-7 sm:p-9">
            <span
              aria-hidden="true"
              class="block font-editorial text-6xl leading-none text-brand-gold select-none"
            >“</span>
            <blockquote class="-mt-2 font-editorial text-2xl leading-snug font-normal italic text-foreground sm:text-[1.75rem]">
              Every milestone is carried forward by the kindness, faith, and generosity of the people around us.
            </blockquote>
            <p class="mt-4 text-xs font-bold tracking-wider text-muted-foreground uppercase">
              — {{ siteStore.settings?.owner_display_name || 'The Graduating Student' }}
            </p>

            <div class="my-6 h-px bg-border/70" aria-hidden="true" />

            <p class="eyebrow text-accent">At a Glance</p>
            <div class="mt-3.5 flex flex-wrap gap-2">
              <span class="rounded-full bg-surface-subtle px-3.5 py-1.5 font-mono text-xs font-medium text-foreground tabular-nums">
                {{ formatPhp(siteStore.progress?.goal_amount ?? '30000.00') }} Goal
              </span>
              <span class="rounded-full bg-surface-subtle px-3.5 py-1.5 text-xs font-medium text-foreground tabular-nums">
                {{ siteStore.progress?.verified_count ?? 0 }} Verified
                {{ (siteStore.progress?.verified_count ?? 0) === 1 ? 'Contribution' : 'Contributions' }}
              </span>
              <span class="rounded-full bg-surface-subtle px-3.5 py-1.5 text-xs font-medium text-foreground tabular-nums">
                {{ siteStore.expenses.length }} Published Expense
                {{ siteStore.expenses.length === 1 ? 'Item' : 'Items' }}
              </span>
              <span class="rounded-full bg-luminous-gold px-3.5 py-1.5 text-xs font-bold text-ink-dark">
                100% Manual Verification
              </span>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <!-- ====================================================================
         BAND 4: COMPACT ROUNDED OBSIDIAN-NAVY TRUST RIBBON
         ==================================================================== -->
    <section
      aria-labelledby="trust-heading"
      class="mx-auto max-w-7xl px-5 py-4 sm:px-8 lg:px-12"
    >
      <div
        data-gsap="reveal"
        class="bobbin-hero-bg relative overflow-hidden rounded-[28px] p-7 text-on-primary shadow-(--shadow-elevated) sm:p-10"
      >
        <div class="bobbin-hero-grid pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
          <div class="space-y-3 lg:col-span-4">
            <p class="eyebrow text-luminous-gold">Why Trust This Fund</p>
            <h2
              id="trust-heading"
              class="font-editorial text-3xl leading-[1.08] font-normal text-on-primary sm:text-4xl"
            >
              Built for honest giving.
            </h2>
            <p class="text-sm leading-relaxed text-dark-muted">
              Every safeguard protects donor privacy and ensures public figures reflect verified reality.
            </p>
            <div class="pt-2">
              <RouterLink
                to="/donate"
                class="btn-bobbin-gold group inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
              >
                <span>Support now</span>
                <ArrowRightIcon
                  class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-1"
                  aria-hidden="true"
                />
              </RouterLink>
            </div>
          </div>

          <div
            data-gsap="stagger-group"
            class="grid grid-cols-2 gap-6 sm:grid-cols-4 lg:col-span-8 lg:divide-x lg:divide-dark-border"
          >
            <div
              v-for="pillar in trustPillars"
              :key="pillar.title"
              data-gsap="stagger-item"
              class="flex flex-col items-center text-center lg:px-4 first:lg:pl-0"
            >
              <span class="flex h-12 w-12 items-center justify-center rounded-full border border-luminous-gold/45 bg-on-primary/6 text-luminous-gold">
                <component :is="pillar.icon" class="h-5.5 w-5.5" aria-hidden="true" />
              </span>
              <h3 class="mt-3.5 font-sans text-sm font-bold text-on-primary">
                {{ pillar.title }}
              </h3>
              <p class="mt-1 text-xs leading-relaxed text-dark-subtle">
                {{ pillar.caption }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 5: COMPACT 4-STEP VERIFICATION STRIP + ITEMIZED EXPENSE LEDGER
         ==================================================================== -->
    <section
      id="expenses"
      aria-labelledby="expenses-heading"
      class="mx-auto max-w-7xl space-y-12 px-5 py-18 sm:px-8 sm:py-22 lg:px-12"
    >
      <!-- Compact 4-Step How It Works Strip -->
      <div id="how-it-works" data-gsap="reveal" class="bento-card rounded-[24px] p-6 sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-5">
          <p class="eyebrow text-accent">How Manual Verification Works</p>
          <RouterLink
            to="/donate"
            class="group inline-flex items-center gap-1.5 text-xs font-bold text-foreground underline underline-offset-4"
          >
            <span>Go to Donate instructions</span>
            <ArrowRightIcon
              class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5"
              aria-hidden="true"
            />
          </RouterLink>
        </div>

        <ol class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <li
            v-for="step in verificationSteps"
            :key="step.number"
            class="flex items-start gap-3"
          >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-luminous-gold font-mono text-xs font-bold text-ink-dark">
              {{ step.number }}
            </span>
            <div>
              <h3 class="font-sans text-sm font-bold text-foreground">{{ step.title }}</h3>
              <p class="mt-1 text-xs leading-relaxed text-muted-foreground">{{ step.detail }}</p>
            </div>
          </li>
        </ol>
      </div>

      <!-- Itemized Expense Header & Segmented Switch -->
      <div class="space-y-8">
        <div data-gsap="reveal" class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
          <div class="max-w-xl space-y-2">
            <p class="eyebrow text-accent">Expense Ledger</p>
            <h2
              id="expenses-heading"
              class="font-editorial text-4xl leading-[1.06] font-normal text-foreground sm:text-5xl"
            >
              Where every contribution goes.
            </h2>
            <p class="text-base text-muted-foreground">
              Planned graduation estimates compared openly against actual paid expenses.
            </p>
          </div>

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

        <div data-gsap="reveal" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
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

          <!-- Highlighted Luminous Gold Budget Snapshot -->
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
                class="h-4 w-4 text-luminous-gold transition-transform duration-200 group-hover:translate-x-1"
                aria-hidden="true"
              />
            </RouterLink>
          </aside>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 6: SIDE-BY-SIDE FAQ ACCORDION + CONSENT-AWARE SUPPORTERS
         ==================================================================== -->
    <section
      aria-label="Frequently asked questions and verified supporters"
      class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-16 lg:px-12"
    >
      <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-12">
        <!-- Left: FAQ Accordion -->
        <div id="faq" data-gsap="reveal" class="space-y-6 lg:col-span-7">
          <div class="space-y-2">
            <p class="eyebrow text-accent">Frequently Asked Questions</p>
            <h2 class="font-editorial text-3xl leading-[1.08] font-normal text-foreground sm:text-4xl">
              Common questions, honest answers.
            </h2>
            <p class="text-sm text-muted-foreground">
              Everything you should know before sending a voluntary contribution.
            </p>
          </div>

          <div class="space-y-2.5">
            <details
              v-for="(item, idx) in faqItems"
              :key="idx"
              class="faq-item bento-card group"
            >
              <summary
                class="flex min-h-13 cursor-pointer list-none items-center justify-between gap-4 rounded-[20px] px-5 py-4 text-left font-sans text-sm font-bold text-foreground transition-colors hover:bg-surface-subtle/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:px-6 sm:text-base"
              >
                <span>{{ item.question }}</span>
                <ChevronDownIcon
                  class="h-4.5 w-4.5 shrink-0 text-muted-foreground transition-transform duration-200 group-open:rotate-180"
                  aria-hidden="true"
                />
              </summary>
              <div class="px-5 pt-0.5 pb-5 text-sm leading-relaxed text-muted-foreground sm:px-6">
                {{ item.answer }}
              </div>
            </details>
          </div>
        </div>

        <!-- Right: Verified Supporters Wall -->
        <div id="supporters" data-gsap="reveal" class="space-y-6 lg:col-span-5">
          <div class="space-y-2">
            <p class="eyebrow text-accent">Our Supporters</p>
            <h2 class="font-editorial text-3xl leading-[1.08] font-normal text-foreground sm:text-4xl">
              Grateful for your support.
            </h2>
            <p class="text-sm text-muted-foreground">
              Only verified contributions whose donors opted into public recognition appear below.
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
              class="bento-card flex items-center justify-between gap-3.5 rounded-[20px] p-4.5"
            >
              <div class="flex min-w-0 items-center gap-3">
                <span
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-luminous-gold font-editorial text-sm font-bold text-ink-dark"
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
              <span class="shrink-0 font-mono text-sm font-bold text-status-verified-fg tabular-nums">
                {{ formatPhp(supporter.verified_amount) }}
              </span>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- ====================================================================
         BAND 7: COMPACT CAP-AND-DIPLOMA CLOSING RIBBON
         ==================================================================== -->
    <section
      aria-labelledby="contact-heading"
      class="mx-auto max-w-7xl px-5 pt-6 pb-20 sm:px-8 sm:pb-24 lg:px-12"
    >
      <div
        data-gsap="reveal"
        class="bobbin-hero-bg relative overflow-hidden rounded-[28px] px-7 py-8 text-on-primary shadow-(--shadow-elevated) sm:px-10 sm:py-9"
      >
        <div class="bobbin-hero-grid pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative flex flex-col items-center justify-between gap-7 text-center md:flex-row md:text-left">
          <div class="flex flex-col items-center gap-5 sm:flex-row sm:text-left">
            <div class="w-28 shrink-0 overflow-hidden rounded-2xl border border-on-primary/15 bg-luminous-gold-soft p-1 shadow-md sm:w-34">
              <img
                :src="capIllustrationUrl"
                alt=""
                aria-hidden="true"
                class="w-full rounded-xl object-cover"
              />
            </div>

            <div class="max-w-xl space-y-2">
              <h2
                id="contact-heading"
                class="font-editorial text-2xl leading-snug font-normal italic text-on-primary sm:text-3xl"
              >
                “Every contribution, no matter how small, brings graduation closer.”
              </h2>
              <p class="text-xs leading-relaxed text-dark-muted sm:text-sm">
                {{
                  siteStore.settings?.contact_note ||
                  'Have a question about a transfer or confirmation code? Reach out anytime.'
                }}
              </p>
              <p v-if="siteStore.settings?.contact_email" class="pt-0.5">
                <a
                  :href="`mailto:${siteStore.settings.contact_email}`"
                  class="inline-flex items-center gap-1.5 text-xs font-bold text-luminous-gold underline underline-offset-4 hover:opacity-90"
                >
                  <EnvelopeIcon class="h-3.5 w-3.5" aria-hidden="true" />
                  <span>{{ siteStore.settings.contact_email }}</span>
                </a>
              </p>
            </div>
          </div>

          <div class="shrink-0 md:border-l md:border-dark-border md:pl-7">
            <RouterLink
              to="/donate"
              class="btn-bobbin-gold group inline-flex min-h-12 items-center gap-2 rounded-full px-7 text-sm font-bold whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none"
            >
              <span>Support My Graduation</span>
              <ArrowRightIcon
                class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                aria-hidden="true"
              />
            </RouterLink>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
