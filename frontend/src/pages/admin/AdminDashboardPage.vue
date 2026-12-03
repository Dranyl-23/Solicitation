<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import gsap from 'gsap'
import { ArrowPathIcon, ArrowUpRightIcon } from '@heroicons/vue/24/outline'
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
  <div class="space-y-6">
    <!-- Overtake Rounded Header Banner -->
    <header class="overtake-shell-light rounded-[26px] px-5 py-6 sm:px-7 sm:py-7">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
        <div class="space-y-2">
          <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1 text-xs font-semibold text-foreground shadow-2xs">
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            <span>Financial overview</span>
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          </span>
          <h1 class="text-3xl font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
            Owner Dashboard
          </h1>
          <p class="max-w-2xl text-sm text-muted-foreground">
            Authoritative server-side totals separating verified net funds from unverified submissions, refunds, and recorded expenses.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <span v-if="lastRefreshed" class="rounded-full bg-card px-3 py-1.5 text-xs font-medium text-muted-foreground">
            Updated {{ formatManilaDateTime(lastRefreshed) }}
          </span>
          <button
            type="button"
            :disabled="loading"
            class="btn-overtake-dark inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
            @click="loadDashboard"
          >
            <ArrowPathIcon class="h-4 w-4 text-overtake-lime" aria-hidden="true" />
            <span>{{ loading ? 'Refreshing…' : 'Refresh' }}</span>
          </button>
        </div>
      </div>
    </header>

    <div
      v-if="error"
      role="alert"
      class="rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      {{ error }}
    </div>

    <!-- Overtake 4-Card Bento Financial Summary Grid -->
    <section
      v-if="dashboard"
      ref="kpiGridRef"
      class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
      aria-label="Financial summary"
    >
      <!-- Card 1: Warm Butter Yellow — Verified Net Raised -->
      <article data-gsap="kpi-card" class="flex flex-col justify-between rounded-[24px] bg-overtake-butter p-5 text-ink-dark">
        <div>
          <span class="inline-flex rounded-full bg-ink-dark px-3 py-1 text-[11px] font-bold text-on-primary">
            Verified Net Raised
          </span>
          <p class="mt-4 font-mono text-2xl font-bold tracking-tight text-ink-dark tabular-nums sm:text-3xl">
            {{ formatPhp(dashboard.summary.verified_net_raised) }}
          </p>
          <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-ink-dark/15" aria-hidden="true">
            <div
              class="h-full rounded-full bg-ink-dark"
              :style="{ width: `${clampProgressPercent(dashboard.summary.progress_percent)}%` }"
            />
          </div>
        </div>
        <div class="mt-3 space-y-0.5 text-xs text-ink-dark/80 tabular-nums">
          <p class="font-semibold">
            {{ dashboard.summary.progress_percent }}% of {{ formatPhp(dashboard.summary.goal_amount) }} &middot; {{ dashboard.summary.verified_count }} verified
          </p>
          <p>Remaining: {{ formatPhp(dashboard.summary.remaining_goal) }}</p>
        </div>
      </article>

      <!-- Card 2: Deep Teal — Awaiting Verification Queue -->
      <article data-gsap="kpi-card" class="flex flex-col justify-between rounded-[24px] bg-overtake-teal p-5 text-on-primary">
        <div>
          <span class="inline-flex rounded-full bg-overtake-lime px-3 py-1 text-[11px] font-bold text-ink-dark">
            Awaiting Verification
          </span>
          <p class="mt-4 font-mono text-2xl font-bold tracking-tight text-overtake-lime tabular-nums sm:text-3xl">
            {{ formatPhp(dashboard.summary.processing_total) }}
          </p>
          <p class="mt-2 text-xs text-dark-muted tabular-nums">
            {{ dashboard.summary.processing_count }} submission{{ dashboard.summary.processing_count === 1 ? '' : 's' }} in review queue
          </p>
        </div>
        <div class="mt-4">
          <span class="inline-block rounded-full bg-overtake-lavender px-3 py-1 text-[11px] font-bold text-ink-dark">
            Not yet counted publicly
          </span>
        </div>
      </article>

      <!-- Card 3: Light Stone — Refunded & Rejected -->
      <article data-gsap="kpi-card" class="flex flex-col justify-between rounded-[24px] bg-surface-subtle p-5 text-foreground">
        <div>
          <span class="inline-flex rounded-full bg-card px-3 py-1 text-[11px] font-bold text-muted-foreground">
            Refunded &amp; Rejected
          </span>
          <p class="mt-4 font-mono text-2xl font-bold tracking-tight text-foreground tabular-nums sm:text-3xl">
            {{ formatPhp(dashboard.summary.refunded_total) }}
          </p>
        </div>
        <div class="mt-3 space-y-0.5 text-xs text-muted-foreground tabular-nums">
          <p>
            Refunded: {{ dashboard.summary.refunded_count }} &middot; Gross: {{ formatPhp(dashboard.summary.verified_gross_total) }}
          </p>
          <p>
            Rejected: {{ dashboard.summary.rejected_count }} ({{ formatPhp(dashboard.summary.rejected_total) }})
          </p>
        </div>
      </article>

      <!-- Card 4: Crisp White Bordered — Recorded Expenses -->
      <article data-gsap="kpi-card" class="flex flex-col justify-between rounded-[24px] border border-border bg-card p-5 text-foreground">
        <div>
          <span class="inline-flex rounded-full bg-surface-subtle px-3 py-1 text-[11px] font-bold text-accent">
            Recorded Expenses
          </span>
          <p class="mt-4 font-mono text-2xl font-bold tracking-tight text-foreground tabular-nums sm:text-3xl">
            {{ formatPhp(dashboard.summary.expenses_actual_paid_total) }}
          </p>
          <p class="mt-2 text-xs text-muted-foreground tabular-nums">
            Actual paid of {{ formatPhp(dashboard.summary.expenses_planned_total) }} planned
          </p>
        </div>
        <div class="mt-4">
          <RouterLink
            to="/admin/expenses"
            class="inline-flex items-center gap-1 text-xs font-bold text-foreground underline decoration-border-strong underline-offset-4 hover:decoration-foreground"
          >
            <span>Manage expenses</span>
            <ArrowUpRightIcon class="h-3.5 w-3.5" aria-hidden="true" />
          </RouterLink>
        </div>
      </article>
    </section>

    <!-- Recent Awaiting Verification Queue -->
    <section v-if="dashboard" aria-labelledby="recent-queue-heading" class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 id="recent-queue-heading" class="text-2xl font-semibold tracking-[-0.025em] text-foreground">
            Recent Submissions Awaiting Verification
          </h2>
        </div>
        <RouterLink
          to="/admin/donations"
          class="btn-overtake-outline inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
          <span>View full queue</span>
          <ArrowUpRightIcon class="h-3.5 w-3.5" aria-hidden="true" />
        </RouterLink>
      </div>

      <EmptyState
        v-if="dashboard.recent_processing.length === 0"
        title="All caught up"
        description="There are currently no donation submissions awaiting manual verification."
      />

      <template v-else>
        <!-- Desktop Table -->
        <div class="hidden overflow-x-auto rounded-[24px] border border-border bg-card md:block">
          <table class="w-full min-w-160 border-collapse text-left text-sm">
            <thead class="border-b border-border bg-surface-subtle text-xs font-semibold tracking-wider text-muted-foreground uppercase">
              <tr>
                <th scope="col" class="px-5 py-3.5">Reference</th>
                <th scope="col" class="px-5 py-3.5">Channel &amp; Ref #</th>
                <th scope="col" class="px-5 py-3.5 text-right">Submitted</th>
                <th scope="col" class="px-5 py-3.5">Status</th>
                <th scope="col" class="px-5 py-3.5">Submitted At</th>
                <th scope="col" class="px-5 py-3.5 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border/70">
              <tr
                v-for="item in dashboard.recent_processing"
                :key="item.id"
                class="transition-colors hover:bg-surface-subtle/50"
              >
                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-foreground">
                  {{ item.reference_code }}
                  <span class="block font-sans text-xs font-normal text-muted-foreground">
                    {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
                  </span>
                </td>
                <td class="px-5 py-3.5">
                  <p class="font-semibold text-foreground">
                    {{ item.submission?.method_name || '—' }}
                  </p>
                  <p class="font-mono text-xs text-muted-foreground">
                    {{ item.submission?.donor_reference_number || '—' }}
                  </p>
                </td>
                <td class="px-5 py-3.5 text-right font-mono font-semibold text-foreground tabular-nums">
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
                    class="btn-overtake-dark inline-flex min-h-10 items-center gap-1.5 rounded-full px-4 text-xs font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  >
                    <span>Review Proof</span>
                    <ArrowUpRightIcon class="h-3.5 w-3.5 text-overtake-lime" aria-hidden="true" />
                  </RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Stacked Cards -->
        <div class="space-y-3 md:hidden">
          <article
            v-for="item in dashboard.recent_processing"
            :key="item.id"
            class="rounded-[22px] bg-surface-subtle p-4.5"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-mono text-xs font-bold text-foreground">{{ item.reference_code }}</p>
                <p class="truncate text-xs text-muted-foreground">
                  {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
                </p>
              </div>
              <StatusBadge :status="item.status" />
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
              <div>
                <dt class="text-muted-foreground">Submitted</dt>
                <dd class="font-mono font-semibold text-foreground tabular-nums">
                  {{ formatPhp(item.submitted_amount) }}
                </dd>
              </div>
              <div>
                <dt class="text-muted-foreground">Channel</dt>
                <dd class="font-semibold text-foreground">{{ item.submission?.method_name || '—' }}</dd>
              </div>
            </dl>
            <div class="mt-3.5">
              <RouterLink
                :to="`/admin/donations/${item.id}`"
                class="btn-overtake-dark inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full px-4 text-xs font-semibold"
              >
                <span>Review Proof</span>
                <ArrowUpRightIcon class="h-3.5 w-3.5 text-overtake-lime" aria-hidden="true" />
              </RouterLink>
            </div>
          </article>
        </div>
      </template>
    </section>
  </div>
</template>
