<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api/adminApi'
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
  <div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="font-editorial text-3xl font-semibold text-foreground">
          Audit Logs
        </h1>
        <p class="mt-1 text-sm text-muted-foreground">
          Immutable, append-only history of financial state changes, settings updates, and authentication events.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <label for="audit-action-filter" class="sr-only">Filter by action</label>
        <select
          id="audit-action-filter"
          v-model="actionFilter"
          class="min-h-11 rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @change="loadLogs(1)"
        >
          <option v-for="opt in commonActions" :key="opt.value || 'all'" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
      </div>
    </header>

    <div
      v-if="error"
      role="alert"
      class="rounded-md border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      {{ error }}
    </div>

    <div v-if="loading" class="rounded-lg border border-border bg-card p-8 text-center text-sm text-muted-foreground">
      Loading audit history…
    </div>

    <EmptyState
      v-else-if="logs.length === 0"
      title="No audit events found"
      description="Sensitive administrative actions will automatically appear here."
    />

    <template v-else>
      <div class="overflow-x-auto rounded-lg border border-border bg-card shadow-(--shadow-card)">
        <table class="w-full min-w-170 border-collapse text-left text-xs">
          <thead class="border-b border-border bg-muted font-bold tracking-wider text-muted-foreground uppercase">
            <tr>
              <th scope="col" class="px-4 py-3">Timestamp (PHT)</th>
              <th scope="col" class="px-4 py-3">Action</th>
              <th scope="col" class="px-4 py-3">Target</th>
              <th scope="col" class="px-4 py-3">Reason / Details</th>
              <th scope="col" class="px-4 py-3">IP Address</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border">
            <tr v-for="entry in logs" :key="entry.id" class="hover:bg-background/60">
              <td class="px-4 py-3 whitespace-nowrap text-muted-foreground">
                {{ formatManilaDateTime(entry.created_at) }}
              </td>
              <td class="px-4 py-3">
                <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-foreground">
                  {{ entry.action }}
                </code>
                <span v-if="entry.actor_name" class="mt-0.5 block text-muted-foreground">
                  by {{ entry.actor_name }}
                </span>
              </td>
              <td class="px-4 py-3 font-mono text-muted-foreground">
                {{ entry.auditable_type ? `${entry.auditable_type}#${entry.auditable_id}` : '—' }}
              </td>
              <td class="max-w-md px-4 py-3 text-foreground">
                <p v-if="entry.reason" class="font-medium">{{ entry.reason }}</p>
                <p v-if="entry.new_values" class="mt-0.5 font-mono text-[11px] text-muted-foreground break-all">
                  {{ JSON.stringify(entry.new_values) }}
                </p>
              </td>
              <td class="px-4 py-3 font-mono text-muted-foreground">
                {{ entry.ip_address || '—' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav
        v-if="meta.last_page > 1"
        aria-label="Audit logs pagination"
        class="flex items-center justify-between rounded-lg border border-border bg-card px-4 py-3 text-xs text-muted-foreground"
      >
        <span>Page {{ meta.current_page }} of {{ meta.last_page }} ({{ meta.total }} events)</span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            class="inline-flex min-h-11 items-center rounded-md border border-border-strong bg-background px-3.5 font-bold text-foreground hover:bg-muted disabled:opacity-40"
            @click="loadLogs(meta.current_page - 1)"
          >
            Previous
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            class="inline-flex min-h-11 items-center rounded-md border border-border-strong bg-background px-3.5 font-bold text-foreground hover:bg-muted disabled:opacity-40"
            @click="loadLogs(meta.current_page + 1)"
          >
            Next
          </button>
        </div>
      </nav>
    </template>
  </div>
</template>
