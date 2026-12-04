<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { MagnifyingGlassIcon, ArrowUpRightIcon } from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import BaseSelect, { type SelectOption } from '@/components/BaseSelect.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import type {
  AdminDonation,
  AdminExpenseCategory,
  DonationStatus,
  PaginationMeta,
} from '@/types/domain'
import { formatManilaDateTime, formatPhp } from '@/utils/format'

const route = useRoute()
const donations = ref<AdminDonation[]>([])
const categories = ref<AdminExpenseCategory[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 20, total: 0 })
const statusFilter = ref<DonationStatus | ''>('')
const categoryFilter = ref<string>('')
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

const categoryFilterOptions = computed<SelectOption[]>(() => [
  { value: '', label: 'All Categories' },
  { value: 'general', label: 'Where Needed Most (General Fund)' },
  ...categories.value.map((cat) => ({
    value: String(cat.id),
    label: cat.name,
  })),
])

async function fetchDonations(page = 1): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const categoryParam =
      categoryFilter.value === 'general'
        ? 'general'
        : categoryFilter.value !== ''
          ? Number(categoryFilter.value)
          : ''

    const res = await adminApi.listDonations({
      page,
      per_page: 20,
      status: statusFilter.value,
      expense_category_id: categoryParam,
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

async function loadCategories(): Promise<void> {
  try {
    categories.value = await adminApi.listExpenseCategories()
  } catch {
    categories.value = []
  }
}

function selectStatus(status: DonationStatus | ''): void {
  statusFilter.value = status
  void fetchDonations(1)
}

function handleCategoryFilterChange(val: string | number): void {
  categoryFilter.value = String(val)
  void fetchDonations(1)
}

function handleSearch(): void {
  void fetchDonations(1)
}

onMounted(() => {
  const initialCategory = route.query.category
  if (typeof initialCategory === 'string' && initialCategory.trim() !== '') {
    categoryFilter.value = initialCategory.trim()
  }
  void loadCategories()
  void fetchDonations(1)
})
</script>

<template>
  <div class="space-y-6">
    <!-- Overtake Header Strip -->
    <header class="overtake-shell-light rounded-[26px] px-5 py-6 sm:px-7">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10 space-y-2">
        <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1 text-xs font-semibold text-foreground shadow-2xs">
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          <span>Manual review</span>
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
        </span>
        <h1 class="text-3xl font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
          Donation Verification Queue
        </h1>
        <p class="max-w-2xl text-sm text-muted-foreground">
          Inspect each submission's private receipt and compare against your receiving account before verifying.
        </p>
      </div>
    </header>

    <!-- Filter Pills, Category Select & Search -->
    <div class="flex flex-col gap-3 rounded-[24px] bg-surface-subtle p-4 xl:flex-row xl:items-center xl:justify-between">
      <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by donation status">
        <button
          v-for="tab in statusTabs"
          :key="tab.value || 'all'"
          type="button"
          class="inline-flex min-h-11 items-center rounded-full px-4 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          :class="
            statusFilter === tab.value
              ? 'bg-ink-dark text-overtake-lime shadow-xs'
              : 'bg-card text-foreground hover:bg-muted/70'
          "
          @click="selectStatus(tab.value)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        <div class="w-full sm:w-56">
          <label for="donation-category-filter" class="sr-only">Filter by category</label>
          <BaseSelect
            id="donation-category-filter"
            :model-value="categoryFilter"
            :options="categoryFilterOptions"
            placeholder="All Categories"
            aria-label="Filter by expense category"
            @update:model-value="handleCategoryFilterChange"
          />
        </div>

        <form class="flex w-full gap-2 sm:w-76" @submit.prevent="handleSearch">
          <label for="donation-search" class="sr-only">Search donations</label>
          <div class="relative flex-1">
            <MagnifyingGlassIcon
              class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
              aria-hidden="true"
            />
            <input
              id="donation-search"
              v-model.trim="searchQuery"
              type="search"
              placeholder="Code, donor, or transfer ref…"
              class="glass-input block min-h-11 w-full rounded-full pr-3.5 pl-9 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
          </div>
          <button
            type="submit"
            class="btn-overtake-dark inline-flex min-h-11 shrink-0 items-center rounded-full px-5 text-xs font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Search
          </button>
        </form>
      </div>
    </div>

    <div
      v-if="error"
      role="alert"
      class="rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      {{ error }}
    </div>

    <div v-if="loading" class="rounded-[24px] bg-surface-subtle p-8 text-center text-sm text-muted-foreground">
      Loading donation submissions…
    </div>

    <EmptyState
      v-else-if="donations.length === 0"
      title="No matching donations"
      description="Try clearing your search query or switching to a different status or category filter."
    />

    <template v-else>
      <!-- Desktop Table -->
      <div class="hidden overflow-x-auto rounded-[24px] border border-border bg-card md:block">
        <table class="w-full border-collapse text-left text-sm">
          <thead class="border-b border-border bg-surface-subtle text-xs font-semibold tracking-wider text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="px-5 py-3.5">Reference &amp; Donor</th>
              <th scope="col" class="px-4 py-3.5">Category</th>
              <th scope="col" class="px-4 py-3.5">Channel &amp; Ref #</th>
              <th scope="col" class="px-4 py-3.5 text-right">Submitted</th>
              <th scope="col" class="px-4 py-3.5 text-right">Verified</th>
              <th scope="col" class="px-4 py-3.5">Status</th>
              <th scope="col" class="px-4 py-3.5">Submitted At</th>
              <th scope="col" class="px-5 py-3.5 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border/70">
            <tr v-for="item in donations" :key="item.id" class="transition-colors hover:bg-surface-subtle/50">
              <td class="px-5 py-3.5">
                <p class="font-mono text-xs font-semibold text-foreground">
                  {{ item.reference_code }}
                </p>
                <p class="text-xs text-muted-foreground">
                  {{ item.is_anonymous ? 'Anonymous' : item.donor_name || 'Unnamed donor' }}
                </p>
              </td>
              <td class="px-4 py-3.5">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="
                    item.expense_category_name
                      ? 'bg-overtake-butter/75 text-ink-dark'
                      : 'bg-surface-subtle text-muted-foreground'
                  "
                >
                  {{ item.expense_category_name || 'General Fund' }}
                </span>
              </td>
              <td class="px-4 py-3.5">
                <p class="font-semibold text-foreground">{{ item.submission?.method_name || '—' }}</p>
                <p class="font-mono text-xs text-muted-foreground">
                  {{ item.submission?.donor_reference_number || '—' }}
                </p>
              </td>
              <td class="px-4 py-3.5 text-right font-mono text-foreground tabular-nums">
                {{ formatPhp(item.submitted_amount) }}
              </td>
              <td class="px-4 py-3.5 text-right font-mono font-semibold text-foreground tabular-nums">
                {{ item.verified_amount !== null ? formatPhp(item.verified_amount) : '—' }}
              </td>
              <td class="px-4 py-3.5">
                <div class="flex flex-col items-start gap-1">
                  <StatusBadge :status="item.status" />
                  <span
                    v-if="item.has_duplicate_reference || item.has_duplicate_receipt"
                    class="inline-flex items-center rounded-full border border-status-processing-fg/30 bg-status-processing-bg px-2 py-0.5 text-[10px] font-bold text-status-processing-fg"
                  >
                    {{ item.has_duplicate_receipt ? 'Matching Receipt' : 'Matching Ref #' }}
                  </span>
                </div>
              </td>
              <td class="px-4 py-3.5 text-xs text-muted-foreground">
                {{ formatManilaDateTime(item.submission?.submitted_at || item.created_at) }}
              </td>
              <td class="px-5 py-3.5 text-right">
                <RouterLink
                  :to="`/admin/donations/${item.id}`"
                  class="btn-overtake-outline inline-flex min-h-10 items-center gap-1.5 rounded-full px-4 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                  <span>Open Review</span>
                  <ArrowUpRightIcon class="h-3.5 w-3.5" aria-hidden="true" />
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
          <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
            <span
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
              :class="
                item.expense_category_name
                  ? 'bg-overtake-butter/75 text-ink-dark'
                  : 'bg-card text-muted-foreground'
              "
            >
              {{ item.expense_category_name || 'Where Needed Most (General Fund)' }}
            </span>
            <span
              v-if="item.has_duplicate_reference || item.has_duplicate_receipt"
              class="inline-flex items-center rounded-full border border-status-processing-fg/30 bg-status-processing-bg px-2 py-0.5 text-[10px] font-bold text-status-processing-fg"
            >
              {{ item.has_duplicate_receipt ? 'Matching Receipt' : 'Matching Ref #' }}
            </span>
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
          <div class="mt-3.5 border-t border-border/70 pt-3">
            <RouterLink
              :to="`/admin/donations/${item.id}`"
              class="btn-overtake-dark inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full px-4 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <span>Open Receipt Review</span>
              <ArrowUpRightIcon class="h-3.5 w-3.5 text-overtake-lime" aria-hidden="true" />
            </RouterLink>
          </div>
        </article>
      </div>

      <!-- Pagination -->
      <nav
        v-if="meta.last_page > 1"
        aria-label="Donations pagination"
        class="flex flex-wrap items-center justify-between gap-3 rounded-[22px] bg-surface-subtle px-5 py-3 text-xs text-muted-foreground"
      >
        <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} total)</span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full bg-card px-4 font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="fetchDonations(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full bg-card px-4 font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="fetchDonations(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>
