<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { ClipboardDocumentIcon, ClipboardDocumentCheckIcon } from '@heroicons/vue/24/outline'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatManilaDateTime, formatPhp } from '@/utils/format'

const route = useRoute()
const copied = ref(false)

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
  <section class="mx-auto max-w-2xl rounded-lg border border-border bg-card p-6 shadow-(--shadow-card) sm:p-10">
    <StatusBadge status="processing" />
    <h1 class="mt-4 font-editorial text-3xl font-semibold text-foreground sm:text-4xl">
      Thank You — Payment Proof Received
    </h1>
    <p class="mt-3 text-base leading-relaxed text-muted-foreground">
      Your submission has been recorded and is currently <strong>awaiting manual verification</strong> against the receiving account. It will be reflected in the public fundraising total only after verification is complete.
    </p>

    <div
      v-if="referenceCode"
      class="mt-6 rounded-lg border border-border bg-brand-gold-soft p-5"
    >
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-xs font-bold tracking-wider text-accent uppercase">
            Confirmation Reference Code
          </p>
          <p class="mt-1 font-mono text-2xl font-medium text-foreground">
            {{ referenceCode }}
          </p>
        </div>
        <button
          type="button"
          aria-label="Copy confirmation reference code"
          class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border-strong bg-card px-4 text-xs font-bold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @click="copyReferenceCode"
        >
          <ClipboardDocumentCheckIcon
            v-if="copied"
            class="h-4 w-4 text-status-verified-fg"
            aria-hidden="true"
          />
          <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
          <span>{{ copied ? 'Copied' : 'Copy Code' }}</span>
        </button>
      </div>
      <p class="mt-2 text-xs text-muted-foreground">
        Keep this code for your records in case you want to follow up on your contribution.
      </p>
      <span class="sr-only" aria-live="polite">
        {{ copied ? 'Reference code copied to clipboard.' : '' }}
      </span>
    </div>

    <dl
      v-if="submittedAmount || channelName || submittedAt"
      class="mt-6 grid grid-cols-1 gap-4 rounded-md border border-border bg-background p-4 text-sm sm:grid-cols-3"
    >
      <div v-if="submittedAmount">
        <dt class="text-xs font-bold text-muted-foreground uppercase">Submitted Amount</dt>
        <dd class="mt-1 font-mono font-medium text-foreground tabular-nums">
          {{ formatPhp(submittedAmount) }}
        </dd>
      </div>
      <div v-if="channelName">
        <dt class="text-xs font-bold text-muted-foreground uppercase">Channel</dt>
        <dd class="mt-1 font-medium text-foreground">{{ channelName }}</dd>
      </div>
      <div v-if="submittedAt">
        <dt class="text-xs font-bold text-muted-foreground uppercase">Submitted At</dt>
        <dd class="mt-1 text-foreground">{{ formatManilaDateTime(submittedAt) }}</dd>
      </div>
    </dl>

    <p class="mt-5 text-sm leading-relaxed text-muted-foreground">
      If you provided an optional email address, you will receive an update once your transfer has been reviewed.
    </p>

    <div class="mt-8 flex flex-wrap gap-3">
      <RouterLink
        to="/"
        class="inline-flex min-h-11 items-center rounded-md bg-primary px-5 text-sm font-bold text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
      >
        Return to Overview
      </RouterLink>
      <RouterLink
        to="/donate"
        class="inline-flex min-h-11 items-center rounded-md border border-border-strong bg-card px-5 text-sm font-bold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
      >
        Submit Another Proof
      </RouterLink>
    </div>
  </section>
</template>
