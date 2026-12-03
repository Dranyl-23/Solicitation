<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import type { AdminDonation, DonationStatus, PaginationMeta } from '@/types/domain'
import { formatManilaDateTime, formatPhp } from '@/utils/format'

const donations = ref<AdminDonation[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 20, total: 0 })
const statusFilter = ref<DonationStatus | ''>('')
const searchQuery = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

const statusTabs: Array<{ value: DonationStatus | ''; label: string }> = [
  { value: '', label: 'All' },
  { value: 'processing', label: 'Awaiting Verification' },
  { value: 'verified', label: 'Verified' },
  { value: 'rejected', label: 'Rejected' },
  { value: 'refunded', label: 'Refunded' },
]

async function fetchDonations(page = 1): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const res = await adminApi.listDonations({
      page,
      per_page: 20,
      status: statusFilter.value,
      search: searchQuery.value,
    })
    donations.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value =
      err instanceof Error ? err.message : 'Unable to load donation submissions.'
  } finally {
    loading.value = false
  }
}

function selectStatus(status: DonationStatus | ''): void {
  statusFilter.value = status
  void fetchDonations(1)
}

function handleSearch(): void {
  void fetchDonations(1)
}

onMounted(() => {
  void fetchDonations(1)
})
</script>

<template>
  <div class="space-y-5">
    <header>
      <h1 class="font-editorial text-3xl font-semibold text-foreground">
        Donation Verification Queue
      </h1>
      <p class="mt-1 text-sm text-muted-foreground">
        Inspect each submission's private receipt and compare against your receiving account before verifying.
      </p>
    </header>

    <!-- Filter Pills & Search -->
    <div class="glass-surface flex flex-col gap-3 rounded-2xl p-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by donation status">
        <button
          v-for="tab in statusTabs"
          :key="tab.value || 'all'"
          type="button"
          class="inline-flex min-h-11 items-center rounded-xl px-3.5 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          :class="
            statusFilter === tab.value
              ? 'btn-glass-primary'
              : 'glass-pill text-foreground'
          "
          @click="selectStatus(tab.value)"
        >
          {{ tab.label }}
        </button>
      </div>

      <form class="flex w-full gap-2 lg:w-80" @submit.prevent="handleSearch">
        <label for="donation-search" class="sr-only">Search donations</label>
        <div class="relative flex-1">
          <MagnifyingGlassIcon
            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
          />
          <input
            id="donation-search"
            v-model.trim="searchQuery"
            type="search"
            placeholder="Code, donor, or transfer ref…"
            class="glass-input block min-h-11 w-full rounded-xl pr-3 pl-9 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>
        <button
          type="submit"
          class="btn-glass-primary inline-flex min-h-11 items-center rounded-xl px-4 text-xs font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
          Search
        </button>
      </form>
    </div>

    <div
      v-if="error"
      role="alert"
      class="rounded-md border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      {{ error }}
    </div>

    <div v-if="loading" class="glass-surface rounded-2xl p-8 text-center text-sm text-muted-foreground">
      Loading donation submissions…
    </div>

    <EmptyState
      v-else-if="donations.length === 0"
      title="No matching donations"
      description="Try clearing your search query or switching to a different status filter."
    />

    <template v-else>
      <!-- Desktop Table -->
      <div class="glass-surface hidden overflow-x-auto rounded-2xl md:block">
        <table class="w-full border-collapse text-left text-sm">
          <thead class="glass-subtle border-b border-border/70 text-xs font-bold tracking-wider text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="px-4 py-3">Reference &amp; Donor</th>
              <th scope="col" class="px-4 py-3">Channel &amp; Ref #</th>
              <th scope="col" class="px-4 py-3 text-right">Submitted</th>
              <th scope="col" class="px-4 py-3 text-right">Verified</th>
              <th scope="col" class="px-4 py-3">Status</th>
              <th scope="col" class="px-4 py-3">Submitted At</th>
              <th scope="col" class="px-4 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border">
            <tr v-for="item in donations" :key="item.id" class="hover:bg-background/60">
              <td class="px-4 py-3">
                <p class="font-mono text-xs font-medium text-foreground">
                  {{ item.reference_code }}
                </p>
                <p class="text-xs text-muted-foreground">
                  {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
                </p>
              </td>
              <td class="px-4 py-3">
                <p class="font-medium text-foreground">{{ item.submission?.method_name || '—' }}</p>
                <p class="font-mono text-xs text-muted-foreground">
                  {{ item.submission?.donor_reference_number || '—' }}
                </p>
              </td>
              <td class="px-4 py-3 text-right font-mono text-foreground tabular-nums">
                {{ formatPhp(item.submitted_amount) }}
              </td>
              <td class="px-4 py-3 text-right font-mono text-foreground tabular-nums">
                {{ item.verified_amount !== null ? formatPhp(item.verified_amount) : '—' }}
              </td>
              <td class="px-4 py-3">
                <StatusBadge :status="item.status" />
              </td>
              <td class="px-4 py-3 text-xs text-muted-foreground">
                {{ formatManilaDateTime(item.submission?.submitted_at || item.created_at) }}
              </td>
              <td class="px-4 py-3 text-right">
                <RouterLink
                  :to="`/admin/donations/${item.id}`"
                  class="glass-pill inline-flex min-h-10 items-center rounded-xl px-3.5 text-xs font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                  Open Review
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Stacked Cards -->
      <div class="space-y-3 md:hidden">
        <article
          v-for="item in donations"
          :key="item.id"
          class="glass-surface rounded-2xl p-4"
        >
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="font-mono text-xs font-bold text-foreground">{{ item.reference_code }}</p>
              <p class="text-xs text-muted-foreground">
                {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
              </p>
            </div>
            <StatusBadge :status="item.status" />
          </div>
          <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
            <div>
              <dt class="text-muted-foreground">Submitted</dt>
              <dd class="font-mono font-medium text-foreground tabular-nums">
                {{ formatPhp(item.submitted_amount) }}
              </dd>
            </div>
            <div>
              <dt class="text-muted-foreground">Channel</dt>
              <dd class="font-medium text-foreground">{{ item.submission?.method_name || '—' }}</dd>
            </div>
          </dl>
          <div class="mt-3 border-t border-border/70 pt-3">
            <RouterLink
              :to="`/admin/donations/${item.id}`"
              class="btn-glass-primary inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              Open Receipt Review
            </RouterLink>
          </div>
        </article>
      </div>

      <!-- Pagination -->
      <nav
        v-if="meta.last_page > 1"
        aria-label="Donations pagination"
        class="glass-surface flex items-center justify-between rounded-2xl px-4 py-3 text-xs text-muted-foreground"
      >
        <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} total)</span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="glass-pill inline-flex min-h-11 items-center rounded-xl px-3.5 font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="fetchDonations(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="glass-pill inline-flex min-h-11 items-center rounded-xl px-3.5 font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="fetchDonations(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>
