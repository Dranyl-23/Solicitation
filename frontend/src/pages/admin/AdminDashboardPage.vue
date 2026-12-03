<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import gsap from 'gsap'
import { ArrowPathIcon, ArrowRightIcon } from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import { prefersReducedMotion } from '@/composables/useGsapMotion'
import type { AdminDashboardData } from '@/types/domain'
import { clampProgressPercent, formatManilaDateTime, formatPhp } from '@/utils/format'

const dashboard = ref<AdminDashboardData | null>(null)
const loading = ref(true)
const error = ref<string | null>(null)
const lastRefreshed = ref<string | null>(null)
const kpiGridRef = ref<HTMLElement | null>(null)
let kpiContext: gsap.Context | null = null

async function loadDashboard(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    dashboard.value = await adminApi.getDashboard()
    lastRefreshed.value = new Date().toISOString()
  } catch (err) {
    error.value =
      err instanceof Error ? err.message : 'Unable to load dashboard summary.'
  } finally {
    loading.value = false
  }
}

watch(dashboard, async (val) => {
  if (!val || prefersReducedMotion()) return
  await nextTick()
  const grid = kpiGridRef.value
  if (!grid) return
  kpiContext?.revert()
  kpiContext = gsap.context(() => {
    gsap.from('[data-gsap="kpi-card"]', {
      opacity: 0,
      y: 14,
      duration: 0.42,
      stagger: 0.06,
      ease: 'power2.out',
      clearProps: 'transform,opacity',
    })
  }, grid)
})

onMounted(() => {
  void loadDashboard()
})

onUnmounted(() => {
  kpiContext?.revert()
})
</script>

<template>
  <div class="space-y-7">
    <header class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl">
          Owner Dashboard
        </h1>
        <p class="mt-1 text-sm text-muted-foreground">
          Authoritative server-side totals separating verified net funds from unverified submissions, refunds, and recorded expenses.
        </p>
      </div>
      <div class="flex items-center gap-3">
        <span v-if="lastRefreshed" class="text-xs text-muted-foreground">
          Updated {{ formatManilaDateTime(lastRefreshed) }}
        </span>
        <button
          type="button"
          :disabled="loading"
          class="glass-pill inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
          @click="loadDashboard"
        >
          <ArrowPathIcon class="h-4 w-4 text-accent" aria-hidden="true" />
          <span>{{ loading ? 'Refreshing…' : 'Refresh' }}</span>
        </button>
      </div>
    </header>

    <div
      v-if="error"
      role="alert"
      class="rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg/95 p-4 text-sm text-status-rejected-fg"
    >
      {{ error }}
    </div>

    <!-- Financial KPI Summary Cards -->
    <section
      v-if="dashboard"
      ref="kpiGridRef"
      class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
      aria-label="Financial summary"
    >
      <article data-gsap="kpi-card" class="bento-card overflow-hidden rounded-[22px] p-5">
        <p class="text-[11px] font-bold tracking-wider text-status-verified-fg uppercase">
          Verified Net Raised
        </p>
        <p class="mt-2 font-mono text-2xl font-medium text-foreground tabular-nums">
          {{ formatPhp(dashboard.summary.verified_net_raised) }}
        </p>
        <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-muted" aria-hidden="true">
          <div
            class="h-full rounded-full bg-ink-dark"
            :style="{ width: `${clampProgressPercent(dashboard.summary.progress_percent)}%` }"
          />
        </div>
        <p class="mt-2 text-xs text-muted-foreground tabular-nums">
          {{ dashboard.summary.progress_percent }}% of {{ formatPhp(dashboard.summary.goal_amount) }} · {{ dashboard.summary.verified_count }} verified
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
          Remaining: {{ formatPhp(dashboard.summary.remaining_goal) }}
        </p>
      </article>

      <article data-gsap="kpi-card" class="bento-card overflow-hidden rounded-[22px] p-5">
        <p class="text-[11px] font-bold tracking-wider text-status-processing-fg uppercase">
          Awaiting Verification
        </p>
        <p class="mt-2 font-mono text-2xl font-medium text-foreground tabular-nums">
          {{ formatPhp(dashboard.summary.processing_total) }}
        </p>
        <p class="mt-2 text-xs text-muted-foreground tabular-nums">
          {{ dashboard.summary.processing_count }} submission{{ dashboard.summary.processing_count === 1 ? '' : 's' }} in review queue
        </p>
        <p class="mt-1 inline-block rounded-full bg-status-processing-bg px-2.5 py-0.5 text-[11px] font-bold text-status-processing-fg">
          Not yet counted publicly
        </p>
      </article>

      <article data-gsap="kpi-card" class="bento-card overflow-hidden rounded-[22px] p-5">
        <p class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Refunded &amp; Rejected
        </p>
        <p class="mt-2 font-mono text-2xl font-medium text-foreground tabular-nums">
          {{ formatPhp(dashboard.summary.refunded_total) }}
        </p>
        <p class="mt-2 text-xs text-muted-foreground tabular-nums">
          Refunded: {{ dashboard.summary.refunded_count }} · Gross verified: {{ formatPhp(dashboard.summary.verified_gross_total) }}
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
          Rejected: {{ dashboard.summary.rejected_count }} ({{ formatPhp(dashboard.summary.rejected_total) }})
        </p>
      </article>

      <article data-gsap="kpi-card" class="bento-card overflow-hidden rounded-[22px] p-5">
        <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
          Recorded Expenses
        </p>
        <p class="mt-2 font-mono text-2xl font-medium text-foreground tabular-nums">
          {{ formatPhp(dashboard.summary.expenses_actual_paid_total) }}
        </p>
        <p class="mt-2 text-xs text-muted-foreground tabular-nums">
          Actual paid of {{ formatPhp(dashboard.summary.expenses_planned_total) }} planned
        </p>
        <RouterLink
          to="/admin/expenses"
          class="mt-1 inline-block text-xs font-bold text-accent underline underline-offset-4"
        >
          Manage expenses
        </RouterLink>
      </article>
    </section>

    <!-- Recent Awaiting Verification Queue -->
    <section v-if="dashboard" aria-labelledby="recent-queue-heading" class="space-y-3.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="recent-queue-heading" class="font-editorial text-2xl font-semibold text-foreground">
          Recent Submissions Awaiting Verification
        </h2>
        <RouterLink
          to="/admin/donations"
          class="inline-flex min-h-11 items-center gap-1.5 text-sm font-bold text-accent underline-offset-4 hover:underline"
        >
          <span>View full queue</span>
          <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
        </RouterLink>
      </div>

      <EmptyState
        v-if="dashboard.recent_processing.length === 0"
        title="All caught up"
        description="There are currently no donation submissions awaiting manual verification."
      />

      <div
        v-else
        class="glass-surface overflow-x-auto rounded-2xl"
      >
        <table class="w-full min-w-160 border-collapse text-left text-sm">
          <thead class="glass-subtle border-b border-border/70 text-xs font-bold tracking-wider text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="px-5 py-3.5">Reference</th>
              <th scope="col" class="px-5 py-3.5">Channel &amp; Ref #</th>
              <th scope="col" class="px-5 py-3.5 text-right">Submitted</th>
              <th scope="col" class="px-5 py-3.5">Status</th>
              <th scope="col" class="px-5 py-3.5">Submitted At</th>
              <th scope="col" class="px-5 py-3.5 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border/60">
            <tr
              v-for="item in dashboard.recent_processing"
              :key="item.id"
              class="transition-colors hover:bg-card/70"
            >
              <td class="px-5 py-3.5 font-mono text-xs font-medium text-foreground">
                {{ item.reference_code }}
                <span class="block font-sans text-xs text-muted-foreground">
                  {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <p class="font-medium text-foreground">
                  {{ item.submission?.method_name || '—' }}
                </p>
                <p class="font-mono text-xs text-muted-foreground">
                  {{ item.submission?.donor_reference_number || '—' }}
                </p>
              </td>
              <td class="px-5 py-3.5 text-right font-mono font-medium text-foreground tabular-nums">
                {{ formatPhp(item.submitted_amount) }}
              </td>
              <td class="px-5 py-3.5">
                <StatusBadge :status="item.status" />
              </td>
              <td class="px-5 py-3.5 text-xs text-muted-foreground">
                {{ formatManilaDateTime(item.submission?.submitted_at || item.created_at) }}
              </td>
              <td class="px-5 py-3.5 text-right">
                <RouterLink
                  :to="`/admin/donations/${item.id}`"
                  class="btn-glass-primary inline-flex min-h-10 items-center rounded-xl px-3.5 text-xs font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                  Review Proof
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>
