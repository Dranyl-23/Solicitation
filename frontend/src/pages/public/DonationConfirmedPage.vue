<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import {
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  ArrowUpRightIcon,
} from '@heroicons/vue/24/outline'
import StatusBadge from '@/components/StatusBadge.vue'
import { animateHeroEntrance, useGsapScope } from '@/composables/useGsapMotion'
import { formatManilaDateTime, formatPhp } from '@/utils/format'

const route = useRoute()
const copied = ref(false)
const confirmRef = ref<HTMLElement | null>(null)

useGsapScope(confirmRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
})

const referenceCode = computed(() =>
  typeof route.query.ref === 'string' && route.query.ref.trim() !== ''
    ? route.query.ref.trim()
    : null,
)
const submittedAmount = computed(() =>
  typeof route.query.amount === 'string' && route.query.amount.trim() !== ''
    ? route.query.amount.trim()
    : null,
)
const channelName = computed(() =>
  typeof route.query.channel === 'string' && route.query.channel.trim() !== ''
    ? route.query.channel.trim()
    : null,
)
const categoryName = computed(() =>
  typeof route.query.category === 'string' && route.query.category.trim() !== ''
    ? route.query.category.trim()
    : null,
)
const submittedAt = computed(() =>
  typeof route.query.submittedAt === 'string' && route.query.submittedAt.trim() !== ''
    ? route.query.submittedAt.trim()
    : null,
)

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

      <div class="relative z-10">
        <StatusBadge status="processing" />

        <h1 class="mt-5 text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl">
          Thank you — payment proof received.
        </h1>
        <p class="mt-3 max-w-[60ch] text-base leading-relaxed text-muted-foreground">
          Your submission has been recorded and is currently <strong class="text-foreground">awaiting manual verification</strong> against the receiving account. It will be added to the public fundraising total only after verification is complete.
        </p>

        <div
          v-if="referenceCode"
          class="mt-7 rounded-[24px] bg-overtake-teal p-6 text-on-primary sm:p-7"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="font-mono text-xs font-semibold tracking-wider text-overtake-lime uppercase">
                Confirmation Reference Code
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
            Save this code for your records in case you would like to follow up on your contribution.
          </p>
          <span class="sr-only" aria-live="polite">
            {{ copied ? 'Reference code copied to clipboard.' : '' }}
          </span>
        </div>

        <dl
          v-if="submittedAmount || channelName || categoryName || submittedAt"
          class="mt-5 grid grid-cols-1 gap-4 rounded-[22px] bg-card p-5 text-sm sm:grid-cols-2"
          :class="categoryName ? 'lg:grid-cols-4' : 'sm:grid-cols-3'"
        >
          <div v-if="submittedAmount">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Submitted Amount
            </dt>
            <dd class="mt-1 font-mono font-semibold text-foreground tabular-nums">
              {{ formatPhp(submittedAmount) }}
            </dd>
          </div>
          <div v-if="channelName">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Channel
            </dt>
            <dd class="mt-1 font-semibold text-foreground">{{ channelName }}</dd>
          </div>
          <div v-if="categoryName">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Preferred Category
            </dt>
            <dd class="mt-1 font-semibold text-foreground">{{ categoryName }}</dd>
          </div>
          <div v-if="submittedAt">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Submitted At
            </dt>
            <dd class="mt-1 text-foreground">{{ formatManilaDateTime(submittedAt) }}</dd>
          </div>
        </dl>

        <p class="mt-6 text-sm leading-relaxed text-muted-foreground">
          If you provided an optional email address, you will receive an update once your transfer has been reviewed.
        </p>

        <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-border pt-6">
          <RouterLink
            to="/"
            class="btn-overtake-dark group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <span>Return to Overview</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark group-hover:bg-overtake-lime" aria-hidden="true">
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </RouterLink>
          <RouterLink
            to="/donate"
            class="btn-overtake-outline inline-flex min-h-12 items-center rounded-full px-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Submit Another Proof
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
