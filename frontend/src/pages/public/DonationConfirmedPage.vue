<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  ArrowUpRightIcon,
} from '@heroicons/vue/24/outline'
import { publicApi } from '@/api/publicApi'
import GratitudeSeal from '@/components/GratitudeSeal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { useDonationConfirmationState } from '@/composables/useDonationConfirmationState'
import {
  animateGratitudeSeal,
  animateHeroEntrance,
  useGsapScope,
} from '@/composables/useGsapMotion'
import { formatManilaDate, formatManilaDateTime, formatPhp } from '@/utils/format'

const { confirmation } = useDonationConfirmationState()
const copied = ref(false)
const confirmRef = ref<HTMLElement | null>(null)
const ownerDisplayName = ref<string | null>(null)

useGsapScope(confirmRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
  animateGratitudeSeal(root, reducedMotion)
})

const ownerSignature = computed(
  () => ownerDisplayName.value?.trim() || 'My Graduation Journey',
)

onMounted(async () => {
  try {
    const settings = await publicApi.getSettings?.()
    if (settings?.owner_display_name) {
      ownerDisplayName.value = settings.owner_display_name
    }
  } catch {
    // Keep graceful fallback signature when settings cannot be fetched.
  }
})

const referenceCode = computed(() => confirmation.value?.referenceCode?.trim() || null)
const submittedAmount = computed(() => confirmation.value?.submittedAmount?.trim() || null)
const channelName = computed(() => confirmation.value?.channelName?.trim() || null)
const categoryName = computed(() => confirmation.value?.categoryName?.trim() || null)
const transactionDate = computed(() => confirmation.value?.transactionDate?.trim() || null)
const submittedAt = computed(() => confirmation.value?.submittedAt?.trim() || null)
const hasConfirmation = computed(() => referenceCode.value !== null)

async function copyReferenceCode(): Promise<void> {
  if (!referenceCode.value) return
  try {
    await navigator.clipboard.writeText(referenceCode.value)
    copied.value = true
    window.setTimeout(() => {
      copied.value = false
    }, 2500)
  } catch {
    copied.value = false
  }
}
</script>

<template>
  <div ref="confirmRef" class="mx-auto max-w-[1840px] px-3 pt-2 pb-16 sm:px-5 sm:pt-3 lg:px-6">
    <section
      data-gsap="hero-card"
      class="overtake-shell-light mx-auto max-w-5xl px-6 py-10 sm:px-12 sm:py-14"
    >
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />

      <div v-if="!hasConfirmation" class="relative z-10">
        <h1 class="text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
          No recent submission in this session
        </h1>
        <p class="mt-3 max-w-[60ch] text-base leading-relaxed text-muted-foreground">
          For your privacy and security, receipt summaries are only shown right after submitting on this device. If you already uploaded a receipt and included your email address, please check your inbox for your confirmation note.
        </p>
        <div class="mt-8 flex flex-col gap-3 border-t border-border pt-6 sm:flex-row sm:items-center">
          <RouterLink
            to="/"
            class="btn-overtake-dark group inline-flex min-h-12 items-center justify-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <span>Back to Home</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark group-hover:bg-overtake-lime" aria-hidden="true">
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </RouterLink>
          <RouterLink
            to="/donate"
            class="btn-overtake-outline inline-flex min-h-12 items-center justify-center rounded-full px-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Go to Donate
          </RouterLink>
        </div>
      </div>

      <div v-else class="relative z-10">
        <div class="flex flex-wrap items-center gap-4">
          <GratitudeSeal size="lg" />
          <div data-gsap="gratitude-item" class="space-y-1.5">
            <StatusBadge status="processing" />
            <p class="font-mono text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
              Receipt Received
            </p>
          </div>
        </div>

        <h1
          data-gsap="gratitude-item"
          class="mt-5 text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl"
        >
          Thank you — your receipt is in!
        </h1>
        <p
          data-gsap="gratitude-item"
          class="mt-3 max-w-[60ch] text-base leading-relaxed text-muted-foreground"
        >
          I've received your receipt and will personally check it against my account. Once confirmed, your gift will be added to the public total.
        </p>

        <div
          data-gsap="gratitude-item"
          class="mt-5 rounded-2xl border border-brand-gold/30 bg-card p-4.5 sm:p-5"
        >
          <div class="border-l-2 border-brand-gold pl-3.5">
            <p class="text-sm leading-relaxed text-foreground">
              <template v-if="categoryName">
                Your thoughtful support toward my <strong class="font-semibold">{{ categoryName }}</strong> brings me one meaningful step closer to graduation day. Every bit of encouragement truly means the world.
              </template>
              <template v-else>
                Your thoughtful support brings me one meaningful step closer to graduation day. Every bit of kindness and encouragement truly means the world.
              </template>
            </p>
            <p class="mt-2.5 text-xs font-medium text-muted-foreground">
              <span class="italic">With gratitude,</span>
              <span class="ml-1.5 font-semibold text-foreground not-italic">{{ ownerSignature }}</span>
            </p>
          </div>
        </div>

        <div
          v-if="referenceCode"
          class="mt-6 rounded-[24px] bg-overtake-teal p-5 text-on-primary sm:mt-7 sm:p-7"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="font-mono text-xs font-semibold tracking-wider text-overtake-lime uppercase">
                Your Tracking Code
              </p>
              <p class="mt-1.5 font-mono text-2xl font-bold tracking-wide text-on-primary sm:text-3xl">
                {{ referenceCode }}
              </p>
            </div>
            <button
              type="button"
              aria-label="Copy confirmation reference code"
              class="inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
              :class="
                copied
                  ? 'bg-overtake-lime text-ink-dark'
                  : 'bg-card text-ink-dark hover:bg-overtake-lime'
              "
              @click="copyReferenceCode"
            >
              <ClipboardDocumentCheckIcon v-if="copied" class="h-4 w-4" aria-hidden="true" />
              <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
              <span>{{ copied ? 'Copied' : 'Copy Code' }}</span>
            </button>
          </div>
          <p class="mt-3 text-xs text-dark-muted">
            Save this code in case you ever want to follow up on your gift.
          </p>
          <span class="sr-only" aria-live="polite">
            {{ copied ? 'Tracking code copied to clipboard.' : '' }}
          </span>
        </div>

        <dl
          v-if="submittedAmount || channelName || categoryName || submittedAt"
          class="mt-5 grid grid-cols-2 gap-4 rounded-[22px] bg-card p-5 text-sm lg:grid-cols-4"
        >
          <div v-if="submittedAmount">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Amount Sent
            </dt>
            <dd class="mt-1 font-mono font-semibold text-foreground tabular-nums">
              {{ formatPhp(submittedAmount) }}
            </dd>
          </div>
          <div v-if="channelName">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Sent Via
            </dt>
            <dd class="mt-1 font-semibold text-foreground">{{ channelName }}</dd>
          </div>
          <div v-if="categoryName">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Chosen Category
            </dt>
            <dd class="mt-1 font-semibold text-foreground">{{ categoryName }}</dd>
          </div>
          <div v-if="transactionDate">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Date Sent
            </dt>
            <dd class="mt-1 font-semibold text-foreground">{{ formatManilaDate(transactionDate) }}</dd>
          </div>
          <div v-if="submittedAt" class="col-span-2 sm:col-span-1">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Uploaded On
            </dt>
            <dd class="mt-1 text-foreground">{{ formatManilaDateTime(submittedAt) }}</dd>
          </div>
        </dl>

        <p class="mt-6 text-sm leading-relaxed text-muted-foreground">
          If you added your email address, I'll send you an update once your gift is confirmed.
        </p>

        <div class="mt-8 flex flex-col gap-3 border-t border-border pt-6 sm:flex-row sm:items-center">
          <RouterLink
            to="/"
            class="btn-overtake-dark group inline-flex min-h-12 items-center justify-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <span>Back to Home</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark group-hover:bg-overtake-lime" aria-hidden="true">
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </RouterLink>
          <RouterLink
            to="/donate"
            class="btn-overtake-outline inline-flex min-h-12 items-center justify-center rounded-full px-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Send Another Donation
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
