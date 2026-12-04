<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import {
  ArrowLeftIcon,
  ArrowDownTrayIcon,
  ExclamationTriangleIcon,
  MagnifyingGlassPlusIcon,
  MagnifyingGlassMinusIcon,
  CheckCircleIcon,
  XCircleIcon,
  ArrowUturnLeftIcon,
} from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import { ApiError, buildApiUrl, type FieldErrors } from '@/api/http'
import BaseSelect, { type SelectOption } from '@/components/BaseSelect.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import type { AdminDonation, AdminExpenseCategory } from '@/types/domain'
import { formatManilaDate, formatManilaDateTime, formatPhp } from '@/utils/format'

const route = useRoute()
const donationId = computed(() => Number(route.params.id))

const donation = ref<AdminDonation | null>(null)
const categories = ref<AdminExpenseCategory[]>([])
const selectedCategoryValue = ref<string>('general')
const categorySaving = ref(false)
const loading = ref(true)
const loadError = ref<string | null>(null)
const receiptZoomed = ref(false)
const receiptImageFailed = ref(false)

const categoryOptions = computed<SelectOption[]>(() => [
  {
    value: 'general',
    label: 'Where Needed Most (General Fund)',
    description: 'General graduation fund allocation',
  },
  ...categories.value.map((cat) => ({
    value: String(cat.id),
    label: cat.name,
    description: cat.description ?? undefined,
  })),
])

const hasCategoryChanged = computed(() => {
  if (!donation.value) return false
  const currentVal =
    donation.value.expense_category_id !== null
      ? String(donation.value.expense_category_id)
      : 'general'
  return selectedCategoryValue.value !== currentVal
})

// Action Form State
const verifiedAmountInput = ref('')
const verifyNotes = ref('')
const rejectionReason = ref('')
const rejectNotes = ref('')
const refundReason = ref('')

const actionError = ref<string | null>(null)
const actionFieldErrors = ref<FieldErrors>({})
const actionSuccess = ref<string | null>(null)
const actionBusy = ref(false)

const pendingDialog = ref<'verify' | 'reject' | 'refund' | null>(null)

const isPdfReceipt = computed(
  () => donation.value?.submission?.receipt_mime_type === 'application/pdf',
)

const isAmountReconciled = computed(() => {
  if (!donation.value) return false
  const submitted = Number(donation.value.submitted_amount)
  const entered = Number(verifiedAmountInput.value.trim())
  if (!Number.isFinite(submitted) || !Number.isFinite(entered)) return false
  return Math.abs(submitted - entered) >= 0.005
})

async function loadDonation(): Promise<void> {
  loading.value = true
  loadError.value = null
  receiptImageFailed.value = false
  try {
    const [data, categoryList] = await Promise.all([
      adminApi.getDonation(donationId.value),
      adminApi.listExpenseCategories().catch(() => []),
    ])
    donation.value = data
    categories.value = categoryList
    selectedCategoryValue.value =
      data.expense_category_id !== null ? String(data.expense_category_id) : 'general'
    verifiedAmountInput.value = data.verified_amount ?? data.submitted_amount
    verifyNotes.value = data.submission?.owner_notes ?? ''
  } catch (err) {
    loadError.value =
      err instanceof Error ? err.message : 'Unable to load donation details.'
  } finally {
    loading.value = false
  }
}

async function saveCategoryUpdate(): Promise<void> {
  if (!donation.value || !hasCategoryChanged.value) return
  categorySaving.value = true
  actionError.value = null
  actionFieldErrors.value = {}
  actionSuccess.value = null
  try {
    const nextId =
      selectedCategoryValue.value === 'general' ? null : Number(selectedCategoryValue.value)
    const updated = await adminApi.updateDonationCategory(donation.value.id, {
      expense_category_id: nextId,
    })
    donation.value = updated
    selectedCategoryValue.value =
      updated.expense_category_id !== null ? String(updated.expense_category_id) : 'general'
    actionSuccess.value = updated.expense_category_name
      ? `Category updated to "${updated.expense_category_name}" and recorded in the audit log.`
      : 'Category updated to "Where Needed Most (General Fund)" and recorded in the audit log.'
  } catch (err) {
    if (err instanceof ApiError) {
      actionError.value = err.message
      actionFieldErrors.value = err.fieldErrors
    } else {
      actionError.value = 'Unable to update donation category right now.'
    }
  } finally {
    categorySaving.value = false
  }
}

function openVerifyConfirm(): void {
  actionError.value = null
  actionFieldErrors.value = {}
  actionSuccess.value = null

  const trimmed = verifiedAmountInput.value.trim()
  if (!/^\d+(\.\d{1,2})?$/.test(trimmed) || Number(trimmed) < 0.01) {
    actionFieldErrors.value = {
      verified_amount: ['Enter a valid PHP verified amount of at least 0.01.'],
    }
    actionError.value = 'Please fix the verified amount before continuing.'
    return
  }

  if (isAmountReconciled.value && verifyNotes.value.trim() === '') {
    actionFieldErrors.value = {
      owner_notes: [
        'Reconciliation note is required when the verified amount differs from the submitted amount.',
      ],
    }
    actionError.value = 'Please explain the amount reconciliation before verifying.'
    return
  }

  pendingDialog.value = 'verify'
}

function openRejectConfirm(): void {
  actionError.value = null
  actionFieldErrors.value = {}
  actionSuccess.value = null

  if (rejectionReason.value.trim().length < 5) {
    actionFieldErrors.value = {
      rejection_reason: ['Please provide a clear rejection reason (at least 5 characters).'],
    }
    actionError.value = 'A rejection reason is required.'
    return
  }

  pendingDialog.value = 'reject'
}

function openRefundConfirm(): void {
  actionError.value = null
  actionFieldErrors.value = {}
  actionSuccess.value = null

  if (refundReason.value.trim().length < 5) {
    actionFieldErrors.value = {
      refund_reason: ['Please provide a clear refund reason (at least 5 characters).'],
    }
    actionError.value = 'A refund reason is required.'
    return
  }

  pendingDialog.value = 'refund'
}

async function executeConfirmedAction(): Promise<void> {
  if (!donation.value || !pendingDialog.value) return
  const mode = pendingDialog.value

  actionBusy.value = true
  actionError.value = null
  actionFieldErrors.value = {}
  actionSuccess.value = null

  try {
    if (mode === 'verify') {
      donation.value = await adminApi.verifyDonation(donation.value.id, {
        verified_amount: verifiedAmountInput.value.trim(),
        owner_notes: verifyNotes.value.trim() || undefined,
      })
      actionSuccess.value = 'Donation verified and added to the public fundraising total.'
    } else if (mode === 'reject') {
      donation.value = await adminApi.rejectDonation(donation.value.id, {
        rejection_reason: rejectionReason.value.trim(),
        owner_notes: rejectNotes.value.trim() || undefined,
      })
      actionSuccess.value = 'Donation submission marked as rejected.'
    } else if (mode === 'refund') {
      donation.value = await adminApi.refundDonation(donation.value.id, {
        refund_reason: refundReason.value.trim(),
      })
      actionSuccess.value =
        'Full refund recorded and deducted from the public net total. Audit history preserved.'
    }

    pendingDialog.value = null
  } catch (err) {
    pendingDialog.value = null
    if (err instanceof ApiError) {
      actionError.value = err.message
      actionFieldErrors.value = err.fieldErrors
      if (err.status === 409) {
        await loadDonation()
      }
    } else {
      actionError.value = 'Action failed. Please try again.'
    }
  } finally {
    actionBusy.value = false
  }
}

onMounted(() => {
  void loadDonation()
})
</script>

<template>
  <div class="space-y-6">
    <div>
      <RouterLink
        to="/admin/donations"
        class="btn-overtake-outline inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-semibold transition-colors"
      >
        <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
        <span>Back to Verification Queue</span>
      </RouterLink>
    </div>

    <div
      v-if="loadError"
      role="alert"
      class="rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      {{ loadError }}
    </div>

    <div v-else-if="loading" class="rounded-[24px] bg-surface-subtle p-8 text-center text-sm text-muted-foreground">
      Loading donation details…
    </div>

    <template v-else-if="donation">
      <!-- Overtake Dark Teal Reference Header -->
      <header class="overtake-shell-teal flex flex-wrap items-center justify-between gap-4 rounded-[26px] px-6 py-6 sm:px-7">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />
        <div class="relative z-10">
          <p class="font-mono text-xs font-semibold tracking-wider text-overtake-lime uppercase">
            Donation Reference
          </p>
          <h1 class="mt-1 font-mono text-2xl font-bold tracking-tight text-on-primary sm:text-3xl">
            {{ donation.reference_code }}
          </h1>
        </div>
        <div class="relative z-10">
          <StatusBadge :status="donation.status" />
        </div>
      </header>

      <!-- Duplicate Channel Reference or Reused Receipt File Warning -->
      <div
        v-if="donation.has_duplicate_reference || donation.has_duplicate_receipt"
        role="alert"
        class="flex items-start gap-3 rounded-2xl border border-status-processing-fg/30 bg-status-processing-bg p-4 text-sm text-status-processing-fg"
      >
        <ExclamationTriangleIcon class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
        <div class="space-y-1">
          <p class="font-bold">
            {{
              donation.has_duplicate_reference && donation.has_duplicate_receipt
                ? 'Duplicate transfer reference and matching receipt file detected'
                : donation.has_duplicate_receipt
                  ? 'Matching receipt file detected across another submission'
                  : 'Duplicate transfer reference detected on this payment channel'
            }}
          </p>
          <p class="text-xs leading-relaxed">
            Another record matches this submission
            <template v-if="donation.submission?.donor_reference_number">
              (<span class="font-mono">{{ donation.submission.donor_reference_number }}</span>)
            </template>.
            Confirm carefully against your receiving account statement before verifying — double verification of the same reference or receipt is automatically blocked.
          </p>
          <p
            v-if="donation.duplicate_reference_codes && donation.duplicate_reference_codes.length > 0"
            class="font-mono text-xs font-semibold"
          >
            Related records: {{ donation.duplicate_reference_codes.join(', ') }}
          </p>
          <p
            v-if="donation.submission?.receipt_sha256"
            class="font-mono text-[11px] opacity-85"
          >
            Receipt SHA-256: {{ donation.submission.receipt_sha256.slice(0, 16) }}…
          </p>
        </div>
      </div>

      <div
        v-if="actionSuccess"
        role="status"
        class="rounded-2xl border border-status-verified-fg/30 bg-status-verified-bg p-4 text-sm font-medium text-status-verified-fg"
      >
        {{ actionSuccess }}
      </div>

      <FormErrorSummary
        :summary-message="actionError"
        :field-errors="actionFieldErrors"
        :field-id-map="{
          verified_amount: 'verify-amount',
          owner_notes: 'verify-notes',
          rejection_reason: 'reject-reason',
          refund_reason: 'refund-reason',
        }"
      />

      <!-- Split Receipt & Verification Panel -->
      <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <!-- LEFT: Private Receipt Preview (Authorized Stream Only) -->
        <section
          aria-labelledby="receipt-preview-heading"
          class="rounded-[26px] bg-surface-subtle p-5 sm:p-6 lg:col-span-6"
        >
          <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
            <h2 id="receipt-preview-heading" class="text-xl font-semibold tracking-[-0.02em] text-foreground">
              Private Payment Receipt
            </h2>
            <div v-if="donation.submission" class="flex items-center gap-2">
              <button
                v-if="!isPdfReceipt"
                type="button"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-card px-3.5 text-xs font-semibold text-foreground shadow-2xs hover:bg-muted"
                @click="receiptZoomed = !receiptZoomed"
              >
                <MagnifyingGlassMinusIcon v-if="receiptZoomed" class="h-4 w-4" aria-hidden="true" />
                <MagnifyingGlassPlusIcon v-else class="h-4 w-4" aria-hidden="true" />
                <span>{{ receiptZoomed ? 'Fit' : 'Zoom' }}</span>
              </button>
              <a
                :href="buildApiUrl(`${donation.submission.receipt_stream_url}?download=1`)"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-full bg-ink-dark px-3.5 text-xs font-semibold text-on-primary hover:bg-overtake-teal"
              >
                <ArrowDownTrayIcon class="h-4 w-4 text-overtake-lime" aria-hidden="true" />
                <span>Download</span>
              </a>
            </div>
          </div>

          <div v-if="!donation.submission" class="rounded-[20px] bg-card py-10 text-center text-sm text-muted-foreground">
            No receipt submission attached.
          </div>

          <div v-else>
            <div v-if="isPdfReceipt" class="space-y-3">
              <iframe
                :src="buildApiUrl(donation.submission.receipt_stream_url)"
                title="Private PDF payment receipt preview"
                class="h-120 w-full rounded-[20px] border border-border bg-card"
              />
              <p class="text-xs text-muted-foreground">
                If your browser does not display embedded PDFs, use the Download button above.
              </p>
            </div>

            <div
              v-else-if="!receiptImageFailed"
              class="overflow-auto rounded-[20px] border border-border bg-card p-2.5"
            >
              <img
                :src="buildApiUrl(donation.submission.receipt_stream_url)"
                :alt="`Uploaded receipt proof for ${donation.reference_code}`"
                class="mx-auto rounded-xl object-contain"
                :class="receiptZoomed ? 'max-w-none' : 'max-h-120 w-full'"
                @error="receiptImageFailed = true"
              />
            </div>

            <div
              v-else
              role="alert"
              class="rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
            >
              Unable to render receipt preview inline. Use the Download button to inspect the file directly.
            </div>

            <p class="mt-3 text-xs text-muted-foreground">
              Evidence only — always verify funds directly in your receiving account before approving.
            </p>
          </div>
        </section>

        <!-- RIGHT: Submission Metadata & Owner Decision Controls -->
        <div class="space-y-6 lg:col-span-6">
          <section
            aria-labelledby="submission-meta-heading"
            class="rounded-[26px] border border-border bg-card p-5 sm:p-6"
          >
            <h2 id="submission-meta-heading" class="text-xl font-semibold tracking-[-0.02em] text-foreground">
              Submission Details
            </h2>

            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
              <div class="rounded-2xl bg-surface-subtle p-3.5">
                <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">Submitted Amount</dt>
                <dd class="mt-1 font-mono text-lg font-bold text-foreground tabular-nums">
                  {{ formatPhp(donation.submitted_amount) }}
                </dd>
              </div>
              <div class="rounded-2xl bg-overtake-butter/60 p-3.5">
                <dt class="text-[11px] font-bold tracking-wider text-ink-dark/75 uppercase">Verified Amount</dt>
                <dd class="mt-1 font-mono text-lg font-bold text-ink-dark tabular-nums">
                  {{ donation.verified_amount !== null ? formatPhp(donation.verified_amount) : '—' }}
                </dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Payment Channel</dt>
                <dd class="mt-0.5 font-semibold text-foreground">
                  {{ donation.submission?.method_name || '—' }}
                </dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Transfer Reference #</dt>
                <dd class="mt-0.5 font-mono text-foreground break-all">
                  {{ donation.submission?.donor_reference_number || '—' }}
                </dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Donor Name</dt>
                <dd class="mt-0.5 text-foreground">
                  {{ donation.donor_name || '—' }}
                  <span v-if="donation.is_anonymous" class="text-xs text-muted-foreground">(Anonymous)</span>
                </dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Donor Email (Private)</dt>
                <dd class="mt-0.5 text-foreground break-all">{{ donation.donor_email || '—' }}</dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Supporters Wall Consent</dt>
                <dd class="mt-0.5 text-foreground">
                  {{ donation.public_display_consent ? 'Opted in (Public once verified)' : 'Private (Off)' }}
                </dd>
              </div>
              <div>
                <dt class="text-xs font-bold text-muted-foreground uppercase">Submitted At</dt>
                <dd class="mt-0.5 text-foreground">
                  {{ formatManilaDateTime(donation.submission?.submitted_at || donation.created_at) }}
                </dd>
              </div>
              <div v-if="donation.submission?.transaction_date">
                <dt class="text-xs font-bold text-muted-foreground uppercase">Transfer Date (Donor-Reported)</dt>
                <dd class="mt-0.5 text-foreground">
                  {{ formatManilaDate(donation.submission.transaction_date) }}
                </dd>
              </div>
            </dl>

            <div class="mt-4 border-t border-border pt-4">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="detail-category-select" class="text-xs font-bold text-muted-foreground uppercase">
                  Preferred Graduation Category
                </label>
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                  :class="
                    donation.expense_category_name
                      ? 'bg-overtake-butter/75 text-ink-dark'
                      : 'bg-surface-subtle text-muted-foreground'
                  "
                >
                  {{ donation.expense_category_name || 'Where Needed Most (General Fund)' }}
                </span>
              </div>
              <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="flex-1">
                  <BaseSelect
                    id="detail-category-select"
                    :model-value="selectedCategoryValue"
                    :options="categoryOptions"
                    aria-label="Assign donation category"
                    :disabled="categorySaving"
                    @update:model-value="selectedCategoryValue = String($event)"
                  />
                </div>
                <button
                  type="button"
                  :disabled="categorySaving || !hasCategoryChanged"
                  class="btn-overtake-dark inline-flex min-h-11 shrink-0 items-center justify-center rounded-full px-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-45"
                  @click="saveCategoryUpdate"
                >
                  {{ categorySaving ? 'Saving…' : 'Save Category' }}
                </button>
              </div>
              <p class="mt-1.5 text-xs text-muted-foreground">
                Reassigning a category does not alter verified amounts and is recorded in the audit log.
              </p>
            </div>

            <div v-if="donation.donor_message" class="mt-4 border-t border-border pt-4">
              <p class="text-xs font-bold text-muted-foreground uppercase">Donor Note (Private)</p>
              <p class="mt-1 whitespace-pre-line text-sm text-foreground">
                {{ donation.donor_message }}
              </p>
            </div>
          </section>

          <!-- Verify / Reject Actions (Only when processing or pending) -->
          <section
            v-if="donation.status === 'processing' || donation.status === 'pending'"
            aria-labelledby="decision-heading"
            class="space-y-5 rounded-[26px] bg-surface-subtle p-5 sm:p-6"
          >
            <h2 id="decision-heading" class="text-xl font-semibold tracking-[-0.02em] text-foreground">
              Owner Verification Decision
            </h2>

            <!-- Verify Form -->
            <div class="space-y-3.5 rounded-[20px] bg-card p-5">
              <h3 class="text-sm font-bold text-foreground">Approve &amp; Verify Transfer</h3>
              <div>
                <label for="verify-amount" class="block text-xs font-bold text-foreground">
                  Actual PHP Amount Received
                </label>
                <input
                  id="verify-amount"
                  v-model.trim="verifiedAmountInput"
                  type="text"
                  inputmode="decimal"
                  class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 font-mono text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
                <p
                  v-if="isAmountReconciled"
                  class="mt-1 text-xs font-bold text-status-processing-fg"
                >
                  Differs from submitted amount ({{ formatPhp(donation.submitted_amount) }}) — reconciliation note required below.
                </p>
              </div>

              <div>
                <label for="verify-notes" class="block text-xs font-bold text-foreground">
                  Owner Verification Notes {{ isAmountReconciled ? '(Required for reconciliation)' : '(Optional)' }}
                </label>
                <textarea
                  id="verify-notes"
                  v-model="verifyNotes"
                  rows="2"
                  placeholder="e.g. Confirmed in GCash history on Dec 3"
                  class="glass-input mt-1 block w-full rounded-xl p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
              </div>

              <button
                type="button"
                :disabled="actionBusy"
                class="btn-overtake-dark inline-flex min-h-12 items-center gap-2.5 rounded-full px-5 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                @click="openVerifyConfirm"
              >
                <CheckCircleIcon class="h-5 w-5 text-overtake-lime" aria-hidden="true" />
                <span>Verify &amp; Count Toward Total</span>
              </button>
            </div>

            <!-- Reject Form -->
            <div class="space-y-3.5 rounded-[20px] border border-status-rejected-fg/20 bg-status-rejected-bg/55 p-5">
              <h3 class="text-sm font-bold text-status-rejected-fg">Reject Submission</h3>
              <div>
                <label for="reject-reason" class="block text-xs font-bold text-foreground">
                  Rejection Reason <span class="text-destructive">*</span>
                </label>
                <textarea
                  id="reject-reason"
                  v-model="rejectionReason"
                  rows="2"
                  placeholder="e.g. No matching transfer found in receiving account or unreadable receipt"
                  class="glass-input mt-1 block w-full rounded-xl p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
              </div>
              <div>
                <label for="reject-notes" class="block text-xs font-bold text-foreground">
                  Internal Notes (Optional)
                </label>
                <input
                  id="reject-notes"
                  v-model="rejectNotes"
                  type="text"
                  class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
              </div>
              <button
                type="button"
                :disabled="actionBusy"
                class="inline-flex min-h-12 items-center gap-2 rounded-full bg-destructive px-5 text-sm font-semibold text-on-destructive shadow-xs transition-all hover:opacity-90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                @click="openRejectConfirm"
              >
                <XCircleIcon class="h-5 w-5" aria-hidden="true" />
                <span>Reject Submission</span>
              </button>
            </div>
          </section>

          <!-- Refund Action (Only visible on verified donations) -->
          <section
            v-else-if="donation.status === 'verified'"
            aria-labelledby="refund-heading"
            class="space-y-4 rounded-[26px] border border-border bg-card p-5 sm:p-6"
          >
            <h2 id="refund-heading" class="text-xl font-semibold tracking-[-0.02em] text-foreground">
              Verified Record &amp; Full Refund
            </h2>
            <p class="text-xs text-muted-foreground">
              Verified at {{ formatManilaDateTime(donation.verified_at) }}. Verified records cannot be deleted; if funds were returned in full, record a refund below.
            </p>
            <div>
              <label for="refund-reason" class="block text-xs font-bold text-foreground">
                Refund Reason <span class="text-destructive">*</span>
              </label>
              <textarea
                id="refund-reason"
                v-model="refundReason"
                rows="2"
                placeholder="Explain why the full verified amount was refunded"
                class="glass-input mt-1 block w-full rounded-xl p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>
            <button
              type="button"
              :disabled="actionBusy"
              class="inline-flex min-h-12 items-center gap-2 rounded-full border border-destructive/40 bg-card px-5 text-sm font-semibold text-destructive transition-all hover:bg-status-rejected-bg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
              @click="openRefundConfirm"
            >
              <ArrowUturnLeftIcon class="h-5 w-5" aria-hidden="true" />
              <span>Record Full Refund</span>
            </button>
          </section>

          <!-- Terminal States (Rejected or Refunded) -->
          <section
            v-else
            class="rounded-[26px] bg-surface-subtle p-5 sm:p-6"
          >
            <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
              Audit Record
            </h2>
            <p v-if="donation.status === 'rejected'" class="mt-2 text-sm text-muted-foreground">
              Rejected on {{ formatManilaDateTime(donation.rejected_at) }}. Reason:
              <strong class="text-foreground">{{ donation.rejection_reason }}</strong>
            </p>
            <p v-if="donation.status === 'refunded'" class="mt-2 text-sm text-muted-foreground">
              Refunded on {{ formatManilaDateTime(donation.refunded_at) }}. Reason:
              <strong class="text-foreground">{{ donation.refund_reason }}</strong>
            </p>
          </section>
        </div>
      </div>

      <!-- Explicit Confirmation Dialog for Verify / Reject / Refund -->
      <ConfirmDialog
        :open="pendingDialog === 'verify'"
        title="Confirm Transfer Verification"
        :description="`Mark ${donation.reference_code} as Payment Verified for ${formatPhp(verifiedAmountInput)}? This immediately adds the verified amount to the public fundraising total and logs an audit entry.`"
        confirm-label="Confirm Verification"
        variant="primary"
        :loading="actionBusy"
        @confirm="executeConfirmedAction"
        @cancel="pendingDialog = null"
      />

      <ConfirmDialog
        :open="pendingDialog === 'reject'"
        title="Confirm Submission Rejection"
        :description="`Reject ${donation.reference_code}? Rejected submissions cannot be verified later and are not counted toward the fundraising total.`"
        confirm-label="Confirm Rejection"
        variant="destructive"
        :loading="actionBusy"
        @confirm="executeConfirmedAction"
        @cancel="pendingDialog = null"
      />

      <ConfirmDialog
        :open="pendingDialog === 'refund'"
        title="Confirm Full Refund"
        :description="`Record a full refund of ${formatPhp(donation.verified_amount)} for ${donation.reference_code}? This immediately deducts the amount from the public net total while preserving immutable financial audit history.`"
        confirm-label="Record Full Refund"
        variant="destructive"
        :loading="actionBusy"
        @confirm="executeConfirmedAction"
        @cancel="pendingDialog = null"
      />
    </template>
  </div>
</template>
