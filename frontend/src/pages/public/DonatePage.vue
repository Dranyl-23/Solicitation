<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import {
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  DocumentArrowUpIcon,
  DocumentTextIcon,
  MagnifyingGlassPlusIcon,
  TrashIcon,
  XMarkIcon,
  InformationCircleIcon,
} from '@heroicons/vue/24/outline'
import { publicApi } from '@/api/publicApi'
import { ApiError, type FieldErrors } from '@/api/http'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import EmptyState from '@/components/EmptyState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import type { PaymentChannelType, PublicPaymentMethod } from '@/types/domain'

const router = useRouter()

const paymentMethods = ref<PublicPaymentMethod[]>([])
const loadingMethods = ref(true)
const methodsError = ref<string | null>(null)
const selectedMethodId = ref<number | null>(null)

const copiedAccount = ref(false)
const qrModalOpen = ref(false)

// Atomic Proof Submission Form State (never reset on error!)
const submittedAmount = ref('')
const donorReferenceNumber = ref('')
const receiptFile = ref<File | null>(null)
const receiptPreviewUrl = ref<string | null>(null)
const donorName = ref('')
const donorEmail = ref('')
const donorMessage = ref('')
const isAnonymous = ref(false)
const publicDisplayConsent = ref(false)
const websiteHoneypot = ref('')

const submitting = ref(false)
const submitErrorSummary = ref<string | null>(null)
const fieldErrors = ref<FieldErrors>({})
const fileInputRef = ref<HTMLInputElement | null>(null)

const quickAmounts = ['100', '250', '500', '1000', '2000']

const fieldIdMap: Record<string, string> = {
  submitted_amount: 'donate-amount',
  payment_method_id: 'payment-channel-group',
  donor_reference_number: 'donate-reference',
  receipt: 'donate-receipt',
  donor_name: 'donate-name',
  donor_email: 'donate-email',
  donor_message: 'donate-message',
}

const channelLabels: Record<PaymentChannelType, string> = {
  gcash: 'GCash',
  maya: 'Maya',
  bank_transfer: 'Bank Transfer',
}

const selectedMethod = computed(
  () => paymentMethods.value.find((m) => m.id === selectedMethodId.value) ?? null,
)

const canOptIntoSupportersWall = computed(
  () => !isAnonymous.value && donorName.value.trim().length > 0,
)

watch([isAnonymous, donorName], () => {
  if (!canOptIntoSupportersWall.value) {
    publicDisplayConsent.value = false
  }
})

async function loadMethods(): Promise<void> {
  loadingMethods.value = true
  methodsError.value = null
  try {
    paymentMethods.value = await publicApi.getPaymentMethods()
    if (paymentMethods.value.length > 0 && selectedMethodId.value === null) {
      selectedMethodId.value = paymentMethods.value[0].id
    }
  } catch (err) {
    methodsError.value =
      err instanceof Error
        ? err.message
        : 'Unable to load payment instructions right now.'
  } finally {
    loadingMethods.value = false
  }
}

async function copyAccountNumber(): Promise<void> {
  if (!selectedMethod.value) return
  try {
    await navigator.clipboard.writeText(selectedMethod.value.account_number)
    copiedAccount.value = true
    window.setTimeout(() => {
      copiedAccount.value = false
    }, 2500)
  } catch {
    copiedAccount.value = false
  }
}

function clearReceiptPreview(): void {
  if (receiptPreviewUrl.value) {
    URL.revokeObjectURL(receiptPreviewUrl.value)
    receiptPreviewUrl.value = null
  }
}

function handleFileChange(event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] ?? null
  clearReceiptPreview()

  if (!file) {
    receiptFile.value = null
    return
  }

  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']
  if (file.size > 5_242_880) {
    fieldErrors.value = {
      ...fieldErrors.value,
      receipt: ['Receipt file must be 5 MB or smaller.'],
    }
    receiptFile.value = null
    return
  }

  if (file.type && !allowedTypes.includes(file.type)) {
    fieldErrors.value = {
      ...fieldErrors.value,
      receipt: ['Receipt must be a JPG, PNG, WebP image, or PDF document.'],
    }
    receiptFile.value = null
    return
  }

  // Clear previous receipt error once valid file selected
  const nextErrors = { ...fieldErrors.value }
  delete nextErrors.receipt
  fieldErrors.value = nextErrors

  receiptFile.value = file
  if (file.type.startsWith('image/')) {
    receiptPreviewUrl.value = URL.createObjectURL(file)
  }
}

function removeReceipt(): void {
  clearReceiptPreview()
  receiptFile.value = null
  if (fileInputRef.value) {
    fileInputRef.value.value = ''
  }
}

function formatFileSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
}

function validateBeforeSubmit(): FieldErrors {
  const errors: FieldErrors = {}
  const amountTrimmed = submittedAmount.value.trim()

  if (!selectedMethodId.value) {
    errors.payment_method_id = ['Please select a payment channel first.']
  }

  if (!amountTrimmed || !/^\d+(\.\d{1,2})?$/.test(amountTrimmed) || Number(amountTrimmed) < 1) {
    errors.submitted_amount = ['Enter a valid PHP amount of at least 1.00 (up to 2 decimal places).']
  }

  if (donorReferenceNumber.value.trim().length < 3) {
    errors.donor_reference_number = ['Enter the transfer reference number from your receipt (at least 3 characters).']
  }

  if (!receiptFile.value) {
    errors.receipt = ['Upload a receipt screenshot (JPG, PNG, WebP) or bank transfer PDF (up to 5 MB).']
  }

  if (donorEmail.value.trim() !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(donorEmail.value.trim())) {
    errors.donor_email = ['Enter a valid email address or leave this field blank.']
  }

  return errors
}

async function handleSubmit(): Promise<void> {
  submitErrorSummary.value = null
  fieldErrors.value = {}

  const clientErrors = validateBeforeSubmit()
  if (Object.keys(clientErrors).length > 0) {
    fieldErrors.value = clientErrors
    submitErrorSummary.value = 'Please fix the highlighted fields before submitting your proof.'
    return
  }

  if (!receiptFile.value || !selectedMethodId.value) return

  submitting.value = true
  try {
    const formData = new FormData()
    formData.append('submitted_amount', submittedAmount.value.trim())
    formData.append('payment_method_id', String(selectedMethodId.value))
    formData.append('donor_reference_number', donorReferenceNumber.value.trim())
    formData.append('receipt', receiptFile.value)
    formData.append('is_anonymous', isAnonymous.value ? '1' : '0')
    formData.append(
      'public_display_consent',
      canOptIntoSupportersWall.value && publicDisplayConsent.value ? '1' : '0',
    )
    formData.append('website', websiteHoneypot.value)

    if (donorName.value.trim() !== '') {
      formData.append('donor_name', donorName.value.trim())
    }
    if (donorEmail.value.trim() !== '') {
      formData.append('donor_email', donorEmail.value.trim())
    }
    if (donorMessage.value.trim() !== '') {
      formData.append('donor_message', donorMessage.value.trim())
    }

    const confirmation = await publicApi.submitDonation(formData)

    await router.push({
      name: 'donate-confirmed',
      query: {
        ref: confirmation.reference_code,
        amount: confirmation.submitted_amount,
        channel: confirmation.payment_method_name || selectedMethod.value?.name || '',
        submittedAt: confirmation.submitted_at || '',
      },
    })
  } catch (err) {
    // Preserve all user inputs on failure per UI UX Pro Max Form UX rules.
    if (err instanceof ApiError) {
      submitErrorSummary.value = err.message
      fieldErrors.value = err.fieldErrors
    } else {
      submitErrorSummary.value =
        'Unable to submit your proof right now. Please check your connection and try again.'
    }
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  void loadMethods()
})

onBeforeUnmount(() => {
  clearReceiptPreview()
})
</script>

<template>
  <div class="space-y-8">
    <!-- Header & Calm Verification Disclosure -->
    <header class="max-w-3xl space-y-3">
      <p class="text-xs font-bold tracking-widest text-accent uppercase">
        Manual Transfer &amp; Proof Submission
      </p>
      <h1 class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl">
        Support My Graduation
      </h1>
      <div class="flex items-start gap-3 rounded-lg border border-border bg-brand-gold-soft p-4 text-sm text-foreground">
        <InformationCircleIcon class="mt-0.5 h-5 w-5 shrink-0 text-accent" aria-hidden="true" />
        <p class="leading-relaxed">
          Transfers are sent directly from your GCash, Maya, or banking app. After submitting your reference number and receipt below, your contribution is recorded as
          <span class="mx-1 inline-block align-middle">
            <StatusBadge status="processing" />
          </span>
          and added to the fundraising total once verified against the receiving account.
        </p>
      </div>
    </header>

    <div
      v-if="methodsError"
      role="alert"
      class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      <span>{{ methodsError }}</span>
      <button
        type="button"
        class="inline-flex min-h-11 items-center rounded-md border border-status-rejected-fg/40 bg-card px-4 text-xs font-bold text-foreground hover:bg-muted"
        @click="loadMethods()"
      >
        Retry
      </button>
    </div>

    <EmptyState
      v-else-if="!loadingMethods && paymentMethods.length === 0"
      title="Payment channels are not yet published"
      description="The site owner has not activated GCash, Maya, or bank transfer instructions yet. Please check back shortly."
    />

    <div v-else class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
      <!-- STEP 1: Transfer Instructions Panel (Sticky on Desktop) -->
      <section
        aria-labelledby="transfer-instructions-heading"
        class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card) lg:sticky lg:top-24 lg:col-span-5"
      >
        <p class="text-xs font-bold tracking-widest text-accent uppercase">Step 1 of 2</p>
        <h2 id="transfer-instructions-heading" class="mt-1 font-editorial text-2xl font-semibold text-foreground">
          Send Your Transfer Externally
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          Choose a channel below, complete your transfer in your app, and keep a screenshot or PDF receipt.
        </p>

        <!-- Channel Selector -->
        <div
          id="payment-channel-group"
          role="radiogroup"
          aria-label="Select payment channel"
          class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-1"
        >
          <button
            v-for="method in paymentMethods"
            :key="method.id"
            type="button"
            role="radio"
            :aria-checked="selectedMethodId === method.id"
            class="flex min-h-11 items-center justify-between rounded-md border px-4 py-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            :class="
              selectedMethodId === method.id
                ? 'border-primary bg-primary text-on-primary'
                : 'border-border-strong bg-card text-foreground hover:bg-muted'
            "
            @click="selectedMethodId = method.id"
          >
            <span class="text-sm font-bold">{{ method.name }}</span>
            <span
              class="text-xs font-medium"
              :class="selectedMethodId === method.id ? 'text-brand-gold' : 'text-muted-foreground'"
            >
              {{ channelLabels[method.channel_type] }}
            </span>
          </button>
        </div>

        <!-- Selected Channel Details -->
        <div
          v-if="selectedMethod"
          class="mt-5 space-y-4 rounded-md border border-border bg-background p-4"
        >
          <div>
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              Account Name
            </p>
            <p class="mt-0.5 text-base font-bold text-foreground">
              {{ selectedMethod.account_name }}
            </p>
          </div>

          <div v-if="selectedMethod.bank_name">
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              Bank Name
            </p>
            <p class="mt-0.5 text-sm font-medium text-foreground">
              {{ selectedMethod.bank_name }}
            </p>
          </div>

          <div>
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              Account / Mobile Number
            </p>
            <div class="mt-1 flex items-center justify-between gap-2 rounded-md border border-border bg-card px-3 py-2">
              <span class="font-mono text-base font-medium text-foreground break-all">
                {{ selectedMethod.account_number }}
              </span>
              <button
                type="button"
                aria-label="Copy account number"
                class="inline-flex h-11 shrink-0 items-center gap-1.5 rounded-md border border-border-strong bg-background px-3 text-xs font-bold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="copyAccountNumber"
              >
                <ClipboardDocumentCheckIcon
                  v-if="copiedAccount"
                  class="h-4 w-4 text-status-verified-fg"
                  aria-hidden="true"
                />
                <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
                <span>{{ copiedAccount ? 'Copied' : 'Copy' }}</span>
              </button>
            </div>
            <span class="sr-only" aria-live="polite">
              {{ copiedAccount ? 'Account number copied to clipboard.' : '' }}
            </span>
          </div>

          <div v-if="selectedMethod.instructions">
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              Transfer Notes
            </p>
            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-muted-foreground">
              {{ selectedMethod.instructions }}
            </p>
          </div>

          <div v-if="selectedMethod.qr_image_url" class="pt-2">
            <p class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
              QR Code
            </p>
            <div class="mt-2 flex flex-col items-start gap-2">
              <img
                :src="selectedMethod.qr_image_url"
                :alt="`${selectedMethod.name} payment QR code`"
                class="h-44 w-44 rounded-md border border-border bg-card object-contain p-2"
              />
              <button
                type="button"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border-strong bg-card px-3 text-xs font-bold text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="qrModalOpen = true"
              >
                <MagnifyingGlassPlusIcon class="h-4 w-4" aria-hidden="true" />
                <span>Enlarge QR Code</span>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- STEP 2: Atomic Proof Submission Form -->
      <section
        aria-labelledby="proof-submission-heading"
        class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card) sm:p-8 lg:col-span-7"
      >
        <p class="text-xs font-bold tracking-widest text-accent uppercase">Step 2 of 2</p>
        <h2 id="proof-submission-heading" class="mt-1 font-editorial text-2xl font-semibold text-foreground">
          Submit Payment Proof
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          No account needed. Enter your transferred amount, reference number, and receipt below.
        </p>

        <form class="mt-6 space-y-6" novalidate @submit.prevent="handleSubmit">
          <FormErrorSummary
            :summary-message="submitErrorSummary"
            :field-errors="fieldErrors"
            :field-id-map="fieldIdMap"
          />

          <!-- Hidden Anti-Spam Honeypot -->
          <div class="sr-only" aria-hidden="true">
            <label for="donate-website">Leave this field empty</label>
            <input
              id="donate-website"
              v-model="websiteHoneypot"
              type="text"
              name="website"
              tabindex="-1"
              autocomplete="off"
            />
          </div>

          <!-- Amount -->
          <div>
            <label for="donate-amount" class="block text-sm font-bold text-foreground">
              Amount Transferred (PHP) <span class="text-destructive" aria-hidden="true">*</span>
            </label>
            <div class="mt-2 flex flex-wrap gap-2">
              <button
                v-for="preset in quickAmounts"
                :key="preset"
                type="button"
                class="inline-flex min-h-11 items-center rounded-md border px-3.5 font-mono text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                  submittedAmount === preset
                    ? 'border-primary bg-primary text-on-primary'
                    : 'border-border-strong bg-background text-foreground hover:bg-muted'
                "
                @click="submittedAmount = preset"
              >
                ₱{{ Number(preset).toLocaleString('en-PH') }}
              </button>
            </div>
            <input
              id="donate-amount"
              v-model.trim="submittedAmount"
              type="text"
              inputmode="decimal"
              required
              placeholder="e.g. 500.00"
              :aria-invalid="Boolean(fieldErrors.submitted_amount)"
              aria-describedby="donate-amount-help donate-amount-error"
              class="mt-2.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 font-mono text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            <p id="donate-amount-help" class="mt-1 text-xs text-muted-foreground">
              Enter the exact PHP amount you transferred.
            </p>
            <p
              v-if="fieldErrors.submitted_amount"
              id="donate-amount-error"
              class="mt-1 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.submitted_amount[0] }}
            </p>
          </div>

          <!-- Reference Number -->
          <div>
            <label for="donate-reference" class="block text-sm font-bold text-foreground">
              Transfer Reference Number <span class="text-destructive" aria-hidden="true">*</span>
            </label>
            <input
              id="donate-reference"
              v-model.trim="donorReferenceNumber"
              type="text"
              required
              maxlength="120"
              placeholder="e.g. 9012345678901"
              :aria-invalid="Boolean(fieldErrors.donor_reference_number)"
              aria-describedby="donate-reference-help donate-reference-error"
              class="mt-1.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 font-mono text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            <p id="donate-reference-help" class="mt-1 text-xs text-muted-foreground">
              Kept private and used solely to reconcile against the receiving account.
            </p>
            <p
              v-if="fieldErrors.donor_reference_number"
              id="donate-reference-error"
              class="mt-1 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.donor_reference_number[0] }}
            </p>
          </div>

          <!-- Receipt Upload -->
          <div>
            <label for="donate-receipt" class="block text-sm font-bold text-foreground">
              Receipt Screenshot or PDF <span class="text-destructive" aria-hidden="true">*</span>
            </label>
            <p id="donate-receipt-help" class="mt-1 text-xs text-muted-foreground">
              Accepted: JPG, PNG, WebP, or PDF up to 5 MB. Stored privately and never shared publicly.
            </p>

            <div class="mt-2">
              <input
                id="donate-receipt"
                ref="fileInputRef"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                :aria-invalid="Boolean(fieldErrors.receipt)"
                aria-describedby="donate-receipt-help donate-receipt-error"
                class="block w-full cursor-pointer rounded-md border border-border-strong bg-background p-2.5 text-sm text-foreground file:mr-4 file:min-h-10 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary file:px-4 file:text-xs file:font-bold file:text-on-primary hover:file:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @change="handleFileChange"
              />
            </div>

            <div
              v-if="receiptFile"
              class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-md border border-border bg-background p-3"
            >
              <div class="flex min-w-0 items-center gap-3">
                <img
                  v-if="receiptPreviewUrl"
                  :src="receiptPreviewUrl"
                  alt="Selected receipt preview"
                  class="h-14 w-14 shrink-0 rounded border border-border object-cover"
                />
                <div
                  v-else
                  class="flex h-14 w-14 shrink-0 items-center justify-center rounded border border-border bg-card text-accent"
                >
                  <DocumentTextIcon class="h-7 w-7" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                  <p class="truncate text-sm font-bold text-foreground">{{ receiptFile.name }}</p>
                  <p class="text-xs text-muted-foreground">{{ formatFileSize(receiptFile.size) }}</p>
                </div>
              </div>
              <button
                type="button"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border-strong bg-card px-3 text-xs font-bold text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="removeReceipt"
              >
                <TrashIcon class="h-4 w-4" aria-hidden="true" />
                <span>Remove</span>
              </button>
            </div>

            <p
              v-if="fieldErrors.receipt"
              id="donate-receipt-error"
              class="mt-1 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.receipt[0] }}
            </p>
          </div>

          <!-- Optional Supporter Details & Consent -->
          <fieldset class="space-y-4 border-t border-border pt-6">
            <legend class="font-editorial text-xl font-semibold text-foreground">
              Optional Supporter Details
            </legend>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div>
                <label for="donate-name" class="block text-sm font-bold text-foreground">
                  Your Name (optional)
                </label>
                <input
                  id="donate-name"
                  v-model.trim="donorName"
                  type="text"
                  maxlength="160"
                  autocomplete="name"
                  :disabled="isAnonymous"
                  class="mt-1.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:bg-muted disabled:opacity-60"
                />
              </div>

              <div>
                <label for="donate-email" class="block text-sm font-bold text-foreground">
                  Email for Status Updates (optional)
                </label>
                <input
                  id="donate-email"
                  v-model.trim="donorEmail"
                  type="email"
                  maxlength="191"
                  autocomplete="email"
                  :aria-invalid="Boolean(fieldErrors.donor_email)"
                  aria-describedby="donate-email-help donate-email-error"
                  class="mt-1.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
                <p id="donate-email-help" class="mt-1 text-xs text-muted-foreground">
                  Never shown publicly; used only for verification confirmation.
                </p>
                <p
                  v-if="fieldErrors.donor_email"
                  id="donate-email-error"
                  class="mt-1 text-xs font-bold text-status-rejected-fg"
                >
                  {{ fieldErrors.donor_email[0] }}
                </p>
              </div>
            </div>

            <div>
              <label for="donate-message" class="block text-sm font-bold text-foreground">
                Personal Note (optional)
              </label>
              <textarea
                id="donate-message"
                v-model="donorMessage"
                rows="3"
                maxlength="1000"
                placeholder="Share a short graduation wish (private to the owner)"
                class="mt-1.5 block w-full rounded-md border border-border-strong bg-card p-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div class="space-y-3 rounded-md border border-border bg-background p-4">
              <label class="flex min-h-11 cursor-pointer items-start gap-3">
                <input
                  id="donate-anonymous"
                  v-model="isAnonymous"
                  type="checkbox"
                  class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong accent-primary focus-visible:ring-2 focus-visible:ring-ring"
                />
                <span class="text-sm text-foreground">
                  <strong>Donate anonymously</strong>
                  <span class="block text-xs text-muted-foreground">
                    Your name will not be displayed on the public Supporters list.
                  </span>
                </span>
              </label>

              <label
                class="flex min-h-11 items-start gap-3"
                :class="canOptIntoSupportersWall ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'"
              >
                <input
                  id="donate-consent"
                  v-model="publicDisplayConsent"
                  type="checkbox"
                  :disabled="!canOptIntoSupportersWall"
                  class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong accent-primary focus-visible:ring-2 focus-visible:ring-ring"
                />
                <span class="text-sm text-foreground">
                  <strong>Show my name and verified amount on the public Supporters list</strong>
                  <span class="block text-xs text-muted-foreground">
                    Off by default. Only appears after your transfer is manually verified. Email, reference number, and receipt are never shown publicly.
                  </span>
                </span>
              </label>
            </div>
          </fieldset>

          <!-- Policy Acknowledgement & Submit -->
          <div class="space-y-4 border-t border-border pt-5">
            <p class="text-xs leading-relaxed text-muted-foreground">
              By submitting payment proof, you confirm you have reviewed our
              <RouterLink to="/privacy-policy" class="font-bold text-accent underline underline-offset-4">
                Privacy Policy
              </RouterLink>
              and
              <RouterLink to="/donation-policy" class="font-bold text-accent underline underline-offset-4">
                Donation &amp; Refund Policy
              </RouterLink>.
            </p>

            <button
              type="submit"
              :disabled="submitting || !selectedMethodId"
              :aria-busy="submitting"
              class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-md bg-primary px-6 text-sm font-bold text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
            >
              <DocumentArrowUpIcon class="h-5 w-5" aria-hidden="true" />
              <span>{{ submitting ? 'Submitting proof…' : 'Submit Payment Proof for Verification' }}</span>
            </button>
          </div>
        </form>
      </section>
    </div>

    <!-- Accessible QR Enlarge Modal -->
    <Teleport to="body">
      <div
        v-if="qrModalOpen && selectedMethod?.qr_image_url"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Enlarged payment QR code"
      >
        <div
          class="fixed inset-0 bg-primary/60"
          aria-hidden="true"
          @click="qrModalOpen = false"
        />
        <div class="relative z-10 w-full max-w-sm rounded-lg border border-border bg-card p-6 text-center shadow-(--shadow-modal)">
          <div class="flex items-center justify-between gap-2">
            <h3 class="font-editorial text-xl font-semibold text-foreground">
              {{ selectedMethod.name }} QR
            </h3>
            <button
              type="button"
              aria-label="Close QR dialog"
              class="inline-flex h-11 w-11 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              @click="qrModalOpen = false"
            >
              <XMarkIcon class="h-6 w-6" aria-hidden="true" />
            </button>
          </div>
          <img
            :src="selectedMethod.qr_image_url"
            :alt="`${selectedMethod.name} enlarged QR code`"
            class="mx-auto mt-4 max-h-80 w-full rounded-md border border-border object-contain p-2"
          />
          <p class="mt-3 text-sm font-bold text-foreground">{{ selectedMethod.account_name }}</p>
          <p class="font-mono text-sm text-muted-foreground">{{ selectedMethod.account_number }}</p>
        </div>
      </div>
    </Teleport>
  </div>
</template>
