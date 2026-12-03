<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api/adminApi'
import BaseSelect from '@/components/BaseSelect.vue'
import EmptyState from '@/components/EmptyState.vue'
import type { AdminAuditLog, PaginationMeta } from '@/types/domain'
import { formatManilaDateTime } from '@/utils/format'

const logs = ref<AdminAuditLog[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: 30, total: 0 })
const actionFilter = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

const commonActions = [
  { value: '', label: 'All Actions' },
  { value: 'donation.verified', label: 'Donation Verified' },
  { value: 'donation.verified_reconciled', label: 'Donation Reconciled' },
  { value: 'donation.rejected', label: 'Donation Rejected' },
  { value: 'donation.refunded', label: 'Donation Refunded' },
  { value: 'settings.updated', label: 'Settings Updated' },
  { value: 'auth.login_succeeded', label: 'Owner Login' },
  { value: 'auth.login_failed', label: 'Failed Login' },
  { value: 'auth.password_changed', label: 'Password Changed' },
]

async function loadLogs(page = 1): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const res = await adminApi.listAuditLogs({
      page,
      per_page: 30,
      action: actionFilter.value,
    })
    logs.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load audit logs.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadLogs(1)
})
</script>

<template>
  <div class="space-y-6">
    <!-- Overtake Header Strip -->
    <header class="overtake-shell-light rounded-[26px] px-5 py-6 sm:px-7">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
        <div class="space-y-2">
          <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1 text-xs font-semibold text-foreground shadow-2xs">
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            <span>Immutable trail</span>
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          </span>
          <h1 class="text-3xl font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
            Audit Logs
          </h1>
          <p class="max-w-2xl text-sm text-muted-foreground">
            Immutable, append-only history of financial state changes, settings updates, and authentication events.
          </p>
        </div>

        <div class="w-full sm:w-64">
          <label for="audit-action-filter" class="sr-only">Filter by action</label>
          <BaseSelect
            id="audit-action-filter"
            :model-value="actionFilter"
            :options="commonActions"
            aria-label="Filter by action"
            @update:model-value="actionFilter = String($event)"
            @change="loadLogs(1)"
          />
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

    <div v-if="loading" class="rounded-[24px] bg-surface-subtle p-8 text-center text-sm text-muted-foreground">
      Loading audit history…
    </div>

    <EmptyState
      v-else-if="logs.length === 0"
      title="No audit events found"
      description="Sensitive administrative actions will automatically appear here."
    />

    <template v-else>
      <div class="overflow-x-auto rounded-[24px] border border-border bg-card">
        <table class="w-full min-w-170 border-collapse text-left text-xs">
          <thead class="border-b border-border bg-surface-subtle font-semibold tracking-wider text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="px-5 py-3.5">Timestamp (PHT)</th>
              <th scope="col" class="px-4 py-3.5">Action</th>
              <th scope="col" class="px-4 py-3.5">Target</th>
              <th scope="col" class="px-4 py-3.5">Reason / Details</th>
              <th scope="col" class="px-5 py-3.5">IP Address</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border/70">
            <tr v-for="entry in logs" :key="entry.id" class="transition-colors hover:bg-surface-subtle/50">
              <td class="px-5 py-3.5 whitespace-nowrap text-muted-foreground">
                {{ formatManilaDateTime(entry.created_at) }}
              </td>
              <td class="px-4 py-3.5">
                <code class="rounded-full bg-surface-subtle px-2.5 py-0.5 font-mono font-semibold text-foreground">
                  {{ entry.action }}
                </code>
                <span v-if="entry.actor_name" class="mt-1 block text-muted-foreground">
                  by {{ entry.actor_name }}
                </span>
              </td>
              <td class="px-4 py-3.5 font-mono text-muted-foreground">
                {{ entry.auditable_type ? `${entry.auditable_type}#${entry.auditable_id}` : '—' }}
              </td>
              <td class="max-w-md px-4 py-3.5 text-foreground">
                <p v-if="entry.reason" class="font-medium">{{ entry.reason }}</p>
                <p v-if="entry.new_values" class="mt-0.5 font-mono text-[11px] text-muted-foreground break-all">
                  {{ JSON.stringify(entry.new_values) }}
                </p>
              </td>
              <td class="px-5 py-3.5 font-mono text-muted-foreground">
                {{ entry.ip_address || '—' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav
        v-if="meta.last_page > 1"
        aria-label="Audit logs pagination"
        class="flex flex-wrap items-center justify-between gap-3 rounded-[22px] bg-surface-subtle px-5 py-3 text-xs text-muted-foreground"
      >
        <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} events)</span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full bg-card px-4 font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="loadLogs(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full bg-card px-4 font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
            @click="loadLogs(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>
