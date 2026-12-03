<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import {
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  ArrowLeftIcon,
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
  <div ref="confirmRef" class="mx-auto max-w-3xl px-5 py-14 sm:px-8 sm:py-20">
    <section data-gsap="hero-card" class="bento-card overflow-hidden rounded-[28px]">
      <div class="p-6 sm:p-10">
        <StatusBadge status="processing" />

        <h1 class="mt-4 font-editorial text-3xl font-normal text-foreground sm:text-4xl">
          Thank You — Payment Proof Received.
        </h1>
        <p class="mt-3 text-base leading-relaxed text-muted-foreground">
          Your submission has been recorded and is currently <strong class="text-foreground">awaiting manual verification</strong> against the receiving account. It will be added to the public fundraising total only after verification is complete.
        </p>

        <div
          v-if="referenceCode"
          class="mt-6 rounded-[20px] border border-brand-gold/45 bg-luminous-gold-soft p-5"
        >
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="eyebrow text-accent">
                Confirmation Reference Code
              </p>
              <p class="mt-1 font-mono text-2xl font-medium tracking-wide text-foreground">
                {{ referenceCode }}
              </p>
            </div>
            <button
              type="button"
              aria-label="Copy confirmation reference code"
              class="inline-flex min-h-11 items-center gap-1.5 rounded-full border px-5 text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              :class="
                copied
                  ? 'border-status-verified-fg/30 bg-status-verified-bg text-status-verified-fg'
                  : 'bg-card border-border-strong text-foreground hover:bg-muted'
              "
              @click="copyReferenceCode"
            >
              <ClipboardDocumentCheckIcon v-if="copied" class="h-4 w-4" aria-hidden="true" />
              <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
              <span>{{ copied ? 'Copied' : 'Copy Code' }}</span>
            </button>
          </div>
          <p class="mt-2.5 text-xs text-muted-foreground">
            Save this code for your records in case you would like to follow up on your contribution.
          </p>
          <span class="sr-only" aria-live="polite">
            {{ copied ? 'Reference code copied to clipboard.' : '' }}
          </span>
        </div>

        <dl
          v-if="submittedAmount || channelName || submittedAt"
          class="mt-6 grid grid-cols-1 gap-4 rounded-[20px] bg-surface-subtle p-5 text-sm sm:grid-cols-3"
        >
          <div v-if="submittedAmount">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Submitted Amount
            </dt>
            <dd class="mt-1 font-mono font-medium text-foreground tabular-nums">
              {{ formatPhp(submittedAmount) }}
            </dd>
          </div>
          <div v-if="channelName">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Channel
            </dt>
            <dd class="mt-1 font-medium text-foreground">{{ channelName }}</dd>
          </div>
          <div v-if="submittedAt">
            <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              Submitted At
            </dt>
            <dd class="mt-1 text-foreground">{{ formatManilaDateTime(submittedAt) }}</dd>
          </div>
        </dl>

        <p class="mt-5 text-sm leading-relaxed text-muted-foreground">
          If you provided an optional email address, you will receive an update once your transfer has been reviewed.
        </p>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-border/70 pt-6">
          <RouterLink
            to="/"
            class="btn-bobbin-dark inline-flex min-h-11 items-center gap-2 rounded-full px-6 text-sm font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <ArrowLeftIcon class="h-4 w-4 text-luminous-gold" aria-hidden="true" />
            <span>Return to Overview</span>
          </RouterLink>
          <RouterLink
            to="/donate"
            class="glass-pill inline-flex min-h-11 items-center rounded-full px-6 text-sm font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Submit Another Proof
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
