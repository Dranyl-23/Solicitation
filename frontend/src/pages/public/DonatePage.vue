<script setup lang="ts">
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import gsap from 'gsap'
import {
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  CloudArrowUpIcon,
  DocumentArrowUpIcon,
  DocumentTextIcon,
  MagnifyingGlassPlusIcon,
  QrCodeIcon,
  TrashIcon,
  XMarkIcon,
  CheckIcon,
  ShieldCheckIcon,
} from '@heroicons/vue/24/outline'
import { publicApi } from '@/api/publicApi'
import { ApiError, buildApiUrl, type FieldErrors } from '@/api/http'
import BaseDatePicker from '@/components/BaseDatePicker.vue'
import BaseSelect, { type SelectOption } from '@/components/BaseSelect.vue'
import HowToDonateGuide from '@/components/HowToDonateGuide.vue'
import PaymentBrandBadge from '@/components/PaymentBrandBadge.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import EmptyState from '@/components/EmptyState.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  animateHeroEntrance,
  animateReceiptAttached,
  prefersReducedMotion,
  useGsapScope,
} from '@/composables/useGsapMotion'
import { setDonationConfirmation } from '@/composables/useDonationConfirmationState'
import { isRedundantBrandLabel, resolvePaymentBrand, type PaymentBrandKey } from '@/utils/paymentBrands'
import type {
  DonationThankYouPayload,
  PaymentChannelType,
  PublicExpenseCategory,
  PublicPaymentMethod,
} from '@/types/domain'

const DonationThankYouModal = defineAsyncComponent(
  () => import('@/components/DonationThankYouModal.vue'),
)

function todayManilaIsoDate(): string {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date())
  } catch {
    return new Date().toISOString().slice(0, 10)
  }
}

const route = useRoute()
const router = useRouter()
const donateRootRef = ref<HTMLElement | null>(null)
const channelCardRef = ref<HTMLElement | null>(null)
const proofFormSectionRef = ref<HTMLElement | null>(null)

useGsapScope(donateRootRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
})

const paymentMethods = ref<PublicPaymentMethod[]>([])
const expenseCategories = ref<PublicExpenseCategory[]>([])
const ownerDisplayName = ref<string | null>(null)
const loadingMethods = ref(true)
const methodsError = ref<string | null>(null)
const selectedMethodId = ref<number | null>(null)
const guideDestination = ref<PaymentChannelType>('bank_transfer')
const selectedCategoryValue = ref<string>('general')

const copiedAccount = ref(false)
const copiedName = ref(false)
let copiedAccountTimer: number | null = null
let copiedNameTimer: number | null = null
const qrModalOpen = ref(false)
const isDraggingFile = ref(false)
const thankYouModalOpen = ref(false)
const thankYouPayload = ref<DonationThankYouPayload | null>(null)
const lastSubmittedRecord = ref<DonationThankYouPayload | null>(null)

// Atomic Proof Submission Form State (never reset on error!)
const submittedAmount = ref('')
const donorReferenceNumber = ref('')
const transactionDate = ref(todayManilaIsoDate())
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
const receiptPreviewCardRef = ref<HTMLElement | null>(null)
const receiptAttachedCheckRef = ref<SVGPathElement | null>(null)

const quickAmounts = ['100', '250', '500', '1000', '2000']

const sampleAmountOptions: SelectOption[] = [
  {
    value: 'custom',
    label: 'Custom amount',
    description: 'Type the exact amount from your receipt below',
  },
  ...quickAmounts.map((preset) => ({
    value: preset,
    label: `₱${Number(preset).toLocaleString('en-PH')}`,
    description: 'Sample amount — editable below',
  })),
]

const selectedAmountPreset = computed<string | null>(() => {
  const trimmed = submittedAmount.value.trim()
  if (trimmed === '') return null
  const matched = quickAmounts.find((preset) => {
    const parsed = Number(trimmed)
    return Number.isFinite(parsed) && parsed === Number(preset)
  })
  return matched ?? 'custom'
})

function handleSampleAmountChange(value: string | number): void {
  const next = String(value)
  if (next === 'custom') {
    if (quickAmounts.includes(submittedAmount.value.trim())) {
      submittedAmount.value = ''
    }
    const amountEl = document.getElementById('donate-amount') as HTMLInputElement | null
    amountEl?.focus()
    return
  }
  submittedAmount.value = next
}

const fieldIdMap: Record<string, string> = {
  submitted_amount: 'donate-amount',
  payment_method_id: 'payment-channel-group',
  expense_category_id: 'donate-category',
  donor_reference_number: 'donate-reference',
  transaction_date: 'donate-transaction-date',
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

const channelTaglines: Record<PaymentChannelType, string> = {
  gcash: 'GCash E-Wallet',
  maya: 'Maya Wallet',
  bank_transfer: 'Direct Bank Transfer',
}

const channelNumberLabels: Record<PaymentChannelType, string> = {
  gcash: 'Mobile Number',
  maya: 'Mobile Number',
  bank_transfer: 'Account Number',
}

const channelCardClass: Record<PaymentChannelType, string> = {
  gcash: 'fintech-card fintech-card-gcash',
  maya: 'fintech-card fintech-card-maya',
  bank_transfer: 'fintech-card fintech-card-bank',
}

const channelAccentTextClass: Record<PaymentChannelType, string> = {
  gcash: 'text-channel-gcash-soft',
  maya: 'text-channel-maya-accent',
  bank_transfer: 'text-luminous-gold',
}

const channelMutedTextClass: Record<PaymentChannelType, string> = {
  gcash: 'text-channel-gcash-soft',
  maya: 'text-channel-maya-soft',
  bank_transfer: 'text-dark-muted',
}

const channelBadgeClass: Record<PaymentChannelType, string> = {
  gcash: 'border-channel-gcash-soft/35 bg-channel-gcash-deep/70 text-on-primary',
  maya: 'border-channel-maya-accent/35 bg-channel-maya/85 text-channel-maya-accent',
  bank_transfer: 'border-luminous-gold/30 bg-ink-dark/70 text-luminous-gold',
}

function methodBrand(method: PublicPaymentMethod): PaymentBrandKey {
  return resolvePaymentBrand(method.channel_type, method.bank_name, method.name)
}

function shouldHideDuplicateLabel(method: PublicPaymentMethod, label: string): boolean {
  return isRedundantBrandLabel(methodBrand(method), label)
}

const selectedMethod = computed(
  () => paymentMethods.value.find((m) => m.id === selectedMethodId.value) ?? null,
)

const categoryOptions = computed<SelectOption[]>(() => [
  {
    value: 'general',
    label: 'Where needed most (Recommended)',
    description: 'General graduation fund — supports remaining documented expenses',
  },
  ...expenseCategories.value.map((cat) => ({
    value: String(cat.id),
    label: cat.name,
    description: cat.description ?? undefined,
  })),
])

const selectedCardSubtitle = computed(() => {
  const method = selectedMethod.value
  if (!method) return ''
  const tagline = channelTaglines[method.channel_type]
  if (method.bank_name && method.bank_name.trim().toLowerCase() !== method.name.trim().toLowerCase()) {
    return `${method.name} · ${tagline}`
  }
  return tagline
})

const canOptIntoSupportersWall = computed(
  () => !isAnonymous.value && donorName.value.trim().length > 0,
)

watch([isAnonymous, donorName], () => {
  if (!canOptIntoSupportersWall.value) {
    publicDisplayConsent.value = false
  }
})

watch(selectedMethodId, async (newId, oldId) => {
  copiedAccount.value = false
  copiedName.value = false
  const method = paymentMethods.value.find((m) => m.id === newId)
  if (method) {
    guideDestination.value = method.channel_type
  }
  if (newId === null || oldId === null || newId === oldId || prefersReducedMotion()) {
    return
  }
  await nextTick()
  if (channelCardRef.value) {
    gsap.fromTo(
      channelCardRef.value,
      { opacity: 0.78, y: 8, scale: 0.99 },
      {
        opacity: 1,
        y: 0,
        scale: 1,
        duration: 0.28,
        ease: 'power2.out',
        overwrite: 'auto',
        clearProps: 'transform,opacity',
      },
    )
  }
})

function handleGuideDestinationChange(channel: PaymentChannelType): void {
  guideDestination.value = channel
  const matching = paymentMethods.value.find((m) => m.channel_type === channel)
  if (matching) {
    selectedMethodId.value = matching.id
  }
}

function scrollToProofForm(): void {
  const target = proofFormSectionRef.value
  if (target && typeof target.scrollIntoView === 'function') {
    target.scrollIntoView({
      behavior: prefersReducedMotion() ? 'auto' : 'smooth',
      block: 'start',
    })
  }
  const amountEl = document.getElementById('donate-amount') as HTMLInputElement | null
  if (amountEl) {
    window.setTimeout(() => {
      amountEl.focus({ preventScroll: true })
    }, prefersReducedMotion() ? 0 : 320)
  }
}

async function loadMethods(): Promise<void> {
  loadingMethods.value = true
  methodsError.value = null
  try {
    paymentMethods.value = await publicApi.getPaymentMethods()
    if (paymentMethods.value.length > 0 && selectedMethodId.value === null) {
      selectedMethodId.value = paymentMethods.value[0].id
      guideDestination.value = paymentMethods.value[0].channel_type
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

async function loadCategories(): Promise<void> {
  try {
    const categories = await publicApi.getExpenseCategories()
    expenseCategories.value = categories
    const queryCat = route.query.category
    if (typeof queryCat === 'string' && categories.some((c) => String(c.id) === queryCat.trim())) {
      selectedCategoryValue.value = queryCat.trim()
    }
  } catch {
    expenseCategories.value = []
  }
}

async function loadOwnerSettings(): Promise<void> {
  try {
    const settings = await publicApi.getSettings?.()
    if (settings?.owner_display_name) {
      ownerDisplayName.value = settings.owner_display_name
    }
  } catch {
    // Graceful fallback signature when settings cannot be fetched.
  }
}

async function copyAccountNumber(): Promise<void> {
  if (!selectedMethod.value) return
  try {
    await navigator.clipboard.writeText(selectedMethod.value.account_number)
    copiedAccount.value = true
    if (copiedAccountTimer !== null) {
      window.clearTimeout(copiedAccountTimer)
    }
    copiedAccountTimer = window.setTimeout(() => {
      copiedAccount.value = false
      copiedAccountTimer = null
    }, 2500)
  } catch {
    copiedAccount.value = false
  }
}

async function copyAccountName(): Promise<void> {
  if (!selectedMethod.value) return
  try {
    await navigator.clipboard.writeText(selectedMethod.value.account_name)
    copiedName.value = true
    if (copiedNameTimer !== null) {
      window.clearTimeout(copiedNameTimer)
    }
    copiedNameTimer = window.setTimeout(() => {
      copiedName.value = false
      copiedNameTimer = null
    }, 2500)
  } catch {
    copiedName.value = false
  }
}

function clearReceiptPreview(): void {
  if (receiptPreviewUrl.value) {
    URL.revokeObjectURL(receiptPreviewUrl.value)
    receiptPreviewUrl.value = null
  }
}

function acceptReceiptFile(file: File | null): void {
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

  const nextErrors = { ...fieldErrors.value }
  delete nextErrors.receipt
  fieldErrors.value = nextErrors

  receiptFile.value = file
  if (file.type.startsWith('image/')) {
    receiptPreviewUrl.value = URL.createObjectURL(file)
  }

  void nextTick().then(() => {
    animateReceiptAttached(receiptPreviewCardRef.value, receiptAttachedCheckRef.value)
  })
}

function handleFileChange(event: Event): void {
  const input = event.target as HTMLInputElement
  acceptReceiptFile(input.files?.[0] ?? null)
}

function handleFileDrop(event: DragEvent): void {
  isDraggingFile.value = false
  const file = event.dataTransfer?.files?.[0] ?? null
  if (file) {
    acceptReceiptFile(file)
  }
}

function openFilePicker(): void {
  fileInputRef.value?.click()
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

  if (donorReferenceNumber.value.trim().length < 3 || (donorReferenceNumber.value.match(/[A-Za-z0-9]/g)?.length ?? 0) < 3) {
    errors.donor_reference_number = ['Enter the real reference number from your receipt (at least 3 letters or numbers).']
  }

  if (!receiptFile.value) {
    errors.receipt = ['Upload a receipt screenshot (JPG, PNG, WebP) or PDF (up to 5 MB).']
  }

  if (donorEmail.value.trim() !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(donorEmail.value.trim())) {
    errors.donor_email = ['Enter a valid email address or leave this field blank.']
  }

  return errors
}

async function handleSubmit(): Promise<void> {
  if (submitting.value) return
  submitErrorSummary.value = null
  fieldErrors.value = {}

  const clientErrors = validateBeforeSubmit()
  if (Object.keys(clientErrors).length > 0) {
    fieldErrors.value = clientErrors
    submitErrorSummary.value = 'Please fix the highlighted fields before sending your receipt.'
    return
  }

  if (!receiptFile.value || !selectedMethodId.value) return

  submitting.value = true
  // Prefetch the lazy Thank-You Modal chunk in parallel with the API call for zero-blink reveal.
  const modalPreload = import('@/components/DonationThankYouModal.vue').catch(() => null)
  try {
    const formData = new FormData()
    formData.append('submitted_amount', submittedAmount.value.trim())
    formData.append('payment_method_id', String(selectedMethodId.value))
    if (selectedCategoryValue.value !== 'general' && selectedCategoryValue.value !== '') {
      formData.append('expense_category_id', selectedCategoryValue.value)
    }
    formData.append('donor_reference_number', donorReferenceNumber.value.trim())
    if (transactionDate.value.trim() !== '') {
      formData.append('transaction_date', transactionDate.value.trim())
    }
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
    await modalPreload

    const trimmedDonorName = donorName.value.trim()
    const donorFirstName =
      !isAnonymous.value && trimmedDonorName !== ''
        ? trimmedDonorName.split(/\s+/)[0] || null
        : null

    const methodSnapshot = selectedMethod.value
    const payload: DonationThankYouPayload = {
      referenceCode: confirmation.reference_code,
      submittedAmount: confirmation.submitted_amount,
      channelName: confirmation.payment_method_name || methodSnapshot?.name || 'Manual Transfer',
      channelType: methodSnapshot?.channel_type ?? 'bank_transfer',
      bankName: methodSnapshot?.bank_name ?? null,
      categoryName: confirmation.expense_category_name ?? null,
      transactionDate: confirmation.transaction_date || transactionDate.value.trim() || null,
      submittedAt: confirmation.submitted_at ?? null,
      donorFirstName,
      isAnonymous: isAnonymous.value,
      hasEmail: donorEmail.value.trim() !== '',
      ownerDisplayName: ownerDisplayName.value,
    }

    thankYouPayload.value = payload
    lastSubmittedRecord.value = payload
    thankYouModalOpen.value = true

    // Safely reset the proof form after a verified 201 creation to prevent accidental double-submission.
    resetFormAfterSubmit()
  } catch (err) {
    // Preserve all user inputs on failure per UI UX Pro Max Form UX rules.
    if (err instanceof ApiError) {
      if (err.status === 429) {
        submitErrorSummary.value =
          'Too many receipt uploads in a short time. Please wait a minute before trying again.'
        fieldErrors.value = {}
      } else {
        submitErrorSummary.value = err.message
        fieldErrors.value = err.fieldErrors
      }
    } else {
      submitErrorSummary.value =
        'Unable to send your receipt right now. Please check your internet connection and try again.'
    }
  } finally {
    submitting.value = false
  }
}

function resetFormAfterSubmit(): void {
  submittedAmount.value = ''
  donorReferenceNumber.value = ''
  transactionDate.value = todayManilaIsoDate()
  selectedCategoryValue.value = 'general'
  removeReceipt()
  donorName.value = ''
  donorEmail.value = ''
  donorMessage.value = ''
  isAnonymous.value = false
  publicDisplayConsent.value = false
  websiteHoneypot.value = ''
  submitErrorSummary.value = null
  fieldErrors.value = {}
}

function handleThankYouClose(): void {
  thankYouModalOpen.value = false
}

async function handleThankYouReturnHome(): Promise<void> {
  thankYouModalOpen.value = false
  await router.push('/')
}

async function navigateToConfirmationSummary(record: DonationThankYouPayload | null): Promise<void> {
  if (!record) return
  thankYouModalOpen.value = false
  setDonationConfirmation(record)
  await router.push({ name: 'donate-confirmed' })
}

async function handleThankYouViewSummary(): Promise<void> {
  await navigateToConfirmationSummary(thankYouPayload.value ?? lastSubmittedRecord.value)
}

onMounted(() => {
  void loadMethods()
  void loadCategories()
  void loadOwnerSettings()
})

onBeforeUnmount(() => {
  clearReceiptPreview()
  if (copiedAccountTimer !== null) {
    window.clearTimeout(copiedAccountTimer)
  }
  if (copiedNameTimer !== null) {
    window.clearTimeout(copiedNameTimer)
  }
  if (channelCardRef.value) {
    gsap.killTweensOf(channelCardRef.value)
  }
})
</script>

<template>
  <div ref="donateRootRef" class="mx-auto max-w-[1840px] space-y-6 px-3 pt-2 pb-12 sm:space-y-8 sm:px-5 sm:pt-3 sm:pb-16 lg:px-6">
    <!-- Overtake-Style Architectural Header Container & 3-Step Strip -->
    <header class="overtake-shell-light rounded-3xl px-4 py-7 sm:rounded-xl sm:px-8 sm:py-12 lg:px-12">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />

      <div class="relative z-10 mx-auto max-w-380 space-y-6 sm:space-y-7">
        <div data-gsap="hero-item" class="max-w-3xl space-y-3.5 sm:space-y-4">
          <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1.5 text-xs font-medium text-foreground shadow-2xs sm:px-4">
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            <span>Send directly &middot; Personally checked</span>
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          </span>
          <h1 class="text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl lg:text-[3.5rem]">
            Support my graduation.
          </h1>
          <p class="max-w-[65ch] text-sm leading-relaxed text-muted-foreground sm:text-base">
            Send your gift directly through GCash, Maya, or your bank app. After you upload your receipt, your entry starts as
            <span class="mx-1 inline-block align-middle">
              <StatusBadge status="processing" />
            </span>
            and is added to the total once I confirm it in my account.
          </p>
        </div>

        <!-- Crisp Overtake 3-Step Bento Strip -->
        <ol
          data-gsap="hero-item"
          aria-label="How manual donation works"
          class="grid grid-cols-1 gap-3 rounded-md bg-card p-4 sm:grid-cols-3 sm:rounded-3xl sm:p-5"
        >
          <li class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-overtake-teal font-mono text-xs font-bold text-overtake-lime">
              01
            </span>
            <div>
              <p class="text-sm font-bold text-foreground">Send Your Gift</p>
              <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Transfer using your own GCash, Maya, or bank app and save the receipt.</p>
            </div>
          </li>
          <li class="flex items-start gap-3 border-t border-border/70 pt-3 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-overtake-lime font-mono text-xs font-bold text-ink-dark">
              02
            </span>
            <div>
              <p class="text-sm font-bold text-foreground">Upload Receipt</p>
              <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Enter the amount, reference number, and upload your receipt photo below.</p>
            </div>
          </li>
          <li class="flex items-start gap-3 border-t border-border/70 pt-3 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-overtake-lavender font-mono text-xs font-bold text-ink-dark">
              03
            </span>
            <div>
              <p class="text-sm font-bold text-foreground">Confirmed Live</p>
              <p class="mt-0.5 text-xs leading-relaxed text-muted-foreground">Once I verify your transfer in my account, it counts toward the goal.</p>
            </div>
          </li>
        </ol>
      </div>
    </header>

    <!-- Mobile Quick-Jump Bar (1-tap jump to Guide, Account/QR, or Upload Receipt) -->
    <nav
      aria-label="Quick section jump"
      class="mx-auto grid max-w-380 grid-cols-3 gap-2 rounded-2xl bg-surface-subtle p-1.5 lg:hidden"
    >
      <a
        href="#how-to-donate"
        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-card px-2 text-center text-xs font-bold text-foreground shadow-2xs transition-colors hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
      >
        1. Guide
      </a>
      <a
        href="#receiving-account"
        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-card px-2 text-center text-xs font-bold text-foreground shadow-2xs transition-colors hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
      >
        2. Account &amp; QR
      </a>
      <a
        href="#proof-submission-form"
        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ink-dark px-2 text-center text-xs font-bold text-overtake-lime shadow-2xs transition-opacity hover:opacity-90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
      >
        3. Upload Receipt
      </a>
    </nav>

    <div class="mx-auto max-w-380 space-y-6 sm:space-y-8">
      <!-- Dedicated Interactive 6-Route How to Donate Guide -->
      <HowToDonateGuide
        v-if="!methodsError"
        :payment-methods="paymentMethods"
        :selected-destination="guideDestination"
        @update:destination="handleGuideDestinationChange"
        @proceed-to-form="scrollToProofForm"
      />

    <div
      v-if="methodsError"
      role="alert"
      class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg/90 p-4 text-sm text-status-rejected-fg backdrop-blur-md"
    >
      <span>{{ methodsError }}</span>
      <button
        type="button"
        class="glass-pill inline-flex min-h-11 items-center rounded-xl px-4 text-xs font-bold text-foreground"
        @click="loadMethods()"
      >
        Retry
      </button>
    </div>

    <EmptyState
      v-else-if="!loadingMethods && paymentMethods.length === 0"
      title="Payment details are not published yet"
      description="GCash, Maya, and bank transfer details have not been activated yet. Please check back shortly."
    />

    <div v-else class="grid grid-cols-1 items-start gap-6 sm:gap-8 lg:grid-cols-12">
      <!-- STEP 1: Modern Fintech Channel Transfer Panel -->
      <section
        id="receiving-account"
        aria-labelledby="transfer-instructions-heading"
        class="glass-elevated scroll-mt-24 overflow-hidden rounded-3xl sm:rounded-3xl lg:sticky lg:top-24 lg:col-span-5"
      >
        <div class="p-4.5 sm:p-6">
          <div class="flex items-center justify-between gap-2">
            <p class="font-mono text-xs font-medium text-accent uppercase">Step 1 &middot; Where to Send</p>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-subtle px-2.5 py-1 text-[11px] font-bold text-muted-foreground">
              <ShieldCheckIcon class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
              Direct Transfer
            </span>
          </div>
          <h2 id="transfer-instructions-heading" class="mt-1.5 font-editorial text-2xl font-semibold text-foreground">
            Copy Account or Scan QR
          </h2>
          <p class="mt-1 text-sm text-muted-foreground">
            Pick GCash, Maya, or Bank below to copy my details or scan the QR code.
          </p>

          <!-- Compact Fintech Channel Switcher Pills -->
          <div
            id="payment-channel-group"
            role="radiogroup"
            aria-label="Select payment channel"
            class="mt-5 flex flex-wrap gap-2"
          >
            <button
              v-for="method in paymentMethods"
              :key="method.id"
              type="button"
              role="radio"
              :aria-checked="selectedMethodId === method.id"
              class="inline-flex min-h-11 items-center gap-2 rounded-full px-3 py-1.5 text-left text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:text-sm"
              :class="
                selectedMethodId === method.id
                  ? 'bg-ink-dark text-on-primary shadow-sm'
                  : 'glass-pill text-foreground'
              "
              @click="selectedMethodId = method.id"
            >
              <PaymentBrandBadge
                :brand="methodBrand(method)"
                size="sm"
                :surface="selectedMethodId === method.id ? 'dark' : 'light'"
              />
              <span :class="shouldHideDuplicateLabel(method, method.name) ? 'sr-only' : ''">
                {{ method.name }}
              </span>
              <CheckIcon
                v-if="selectedMethodId === method.id"
                class="h-4 w-4 shrink-0"
                :class="channelAccentTextClass[method.channel_type]"
                aria-hidden="true"
              />
            </button>
          </div>

          <!-- Loading Skeleton while channels fetch -->
          <div
            v-if="loadingMethods"
            class="mt-5 h-56 animate-pulse rounded-3xl bg-surface-subtle"
            aria-label="Loading payment channels"
          />

          <!-- Selected Channel Virtual Fintech Account Card + QR Pass -->
          <div
            v-else-if="selectedMethod"
            class="mt-5 space-y-4"
          >
            <!-- Interactive Channel-Themed Virtual Account Card -->
            <div
              ref="channelCardRef"
              :class="channelCardClass[selectedMethod.channel_type]"
              class="p-5 sm:p-6"
            >
              <div class="relative z-10 space-y-5">
                <!-- Card Header: Brand Emblem + Institution Title + Manual Transfer Badge / EMV Chip -->
                <div class="flex items-start justify-between gap-3">
                  <div class="flex min-w-0 flex-wrap items-center gap-3">
                    <PaymentBrandBadge
                      :brand="methodBrand(selectedMethod)"
                      size="lg"
                      surface="dark"
                    />

                    <div class="min-w-0">
                      <p class="truncate text-base font-bold tracking-tight text-on-primary sm:text-lg">
                        {{ selectedMethod.bank_name || selectedMethod.name }}
                      </p>
                      <p
                        class="truncate text-[11px] font-bold tracking-[0.12em] uppercase"
                        :class="channelMutedTextClass[selectedMethod.channel_type]"
                      >
                        {{ selectedCardSubtitle }}
                      </p>
                    </div>
                  </div>

                  <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <span
                      class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-bold tracking-widest uppercase"
                      :class="channelBadgeClass[selectedMethod.channel_type]"
                    >
                      Manual Transfer
                    </span>
                    <div
                      v-if="selectedMethod.channel_type === 'bank_transfer'"
                      class="fintech-chip mt-1 flex items-center justify-center"
                      aria-hidden="true"
                    >
                      <svg class="h-5 w-7 text-ink-dark/45" viewBox="0 0 28 20" fill="none">
                        <rect x="1" y="1" width="26" height="18" rx="3" stroke="currentColor" stroke-width="1" />
                        <path d="M10 1V19M18 1V19M1 10H10M18 10H27" stroke="currentColor" stroke-width="1" />
                      </svg>
                    </div>
                    <svg
                      v-else
                      class="mt-1 h-5 w-5 opacity-80"
                      :class="channelAccentTextClass[selectedMethod.channel_type]"
                      viewBox="0 0 24 24"
                      fill="none"
                      aria-hidden="true"
                    >
                      <path d="M8.5 14.5C9.7 13.1 9.7 10.9 8.5 9.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                      <path d="M12 16.5C14.1 14 14.1 10 12 7.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                      <path d="M15.5 18.5C18.5 14.9 18.5 9.1 15.5 5.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                    </svg>
                  </div>
                </div>

                <!-- Card Center Well: Embossed Monospace Account / Mobile Number + One-Tap Copy -->
                <div class="fintech-num-well rounded-2xl px-3.5 py-3 sm:px-4 sm:py-3.5">
                  <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                      <p
                        class="text-[10px] font-bold tracking-[0.16em] uppercase"
                        :class="channelMutedTextClass[selectedMethod.channel_type]"
                      >
                        {{ channelNumberLabels[selectedMethod.channel_type] }}
                      </p>
                      <span class="mt-1 block font-mono text-base font-medium tracking-widest text-on-primary tabular-nums select-all break-all sm:text-xl sm:tracking-[0.12em]">
                        {{ selectedMethod.account_number }}
                      </span>
                    </div>
                    <button
                      type="button"
                      aria-label="Copy account number"
                      class="inline-flex min-h-10 min-w-26 shrink-0 items-center justify-center gap-1.5 rounded-[10px] px-3 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
                      :class="
                        copiedAccount
                          ? 'border border-status-verified-fg/30 bg-status-verified-bg text-status-verified-fg shadow-xs'
                          : 'fintech-copy-btn'
                      "
                      @click="copyAccountNumber"
                    >
                      <ClipboardDocumentCheckIcon v-if="copiedAccount" class="h-4 w-4 shrink-0" aria-hidden="true" />
                      <ClipboardDocumentIcon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
                      <span>{{ copiedAccount ? 'Copied' : 'Copy' }}</span>
                    </button>
                  </div>
                  <span class="sr-only" aria-live="polite">
                    {{ copiedAccount ? 'Account number copied to clipboard.' : '' }}
                  </span>
                </div>

                <!-- Card Footer: Account Holder + One-Tap Copy Name (aligned with Number Well) -->
                <div class="flex items-center justify-between gap-3 px-3.5 sm:px-4">
                  <div class="min-w-0 flex-1">
                    <p
                      class="text-[10px] font-bold tracking-[0.16em] uppercase"
                      :class="channelMutedTextClass[selectedMethod.channel_type]"
                    >
                      Account Holder
                    </p>
                    <p class="mt-1 text-sm font-bold tracking-[0.04em] text-on-primary uppercase wrap-break-word sm:text-[15px]">
                      {{ selectedMethod.account_name }}
                    </p>
                  </div>
                  <button
                    type="button"
                    aria-label="Copy account holder name"
                    class="inline-flex min-h-10 min-w-26 shrink-0 items-center justify-center gap-1.5 rounded-[10px] px-3 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
                    :class="
                      copiedName
                        ? 'border border-status-verified-fg/30 bg-status-verified-bg text-status-verified-fg shadow-xs'
                        : 'fintech-copy-btn'
                    "
                    @click="copyAccountName"
                  >
                    <ClipboardDocumentCheckIcon v-if="copiedName" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <ClipboardDocumentIcon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ copiedName ? 'Copied' : 'Copy Name' }}</span>
                  </button>
                  <span class="sr-only" aria-live="polite">
                    {{ copiedName ? 'Account holder name copied to clipboard.' : '' }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Sleek QR Scan Pass Card (when owner uploaded QR) -->
            <div
              v-if="selectedMethod.qr_image_url"
              class="rounded-[22px] border border-border/80 bg-card p-4 shadow-xs"
            >
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-surface-subtle text-accent">
                    <QrCodeIcon class="h-4 w-4" aria-hidden="true" />
                  </span>
                  <div>
                    <p class="text-xs font-bold text-foreground">QR Scan Pass</p>
                    <p class="text-[11px] text-muted-foreground">Scan via QR Ph or your app</p>
                  </div>
                </div>
                <button
                  type="button"
                  class="glass-pill inline-flex min-h-11 items-center gap-1.5 rounded-full px-3.5 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="qrModalOpen = true"
                >
                  <MagnifyingGlassPlusIcon class="h-4 w-4 text-accent" aria-hidden="true" />
                  <span>Enlarge QR</span>
                </button>
              </div>

              <div class="mt-3.5 flex justify-center">
                <div class="relative rounded-2xl border border-border/75 bg-card p-3">
                  <span class="pointer-events-none absolute top-1.5 left-1.5 h-3.5 w-3.5 rounded-tl-md border-t-2 border-l-2 border-brand-gold" aria-hidden="true" />
                  <span class="pointer-events-none absolute top-1.5 right-1.5 h-3.5 w-3.5 rounded-tr-md border-t-2 border-r-2 border-brand-gold" aria-hidden="true" />
                  <span class="pointer-events-none absolute bottom-1.5 left-1.5 h-3.5 w-3.5 rounded-bl-md border-b-2 border-l-2 border-brand-gold" aria-hidden="true" />
                  <span class="pointer-events-none absolute right-1.5 bottom-1.5 h-3.5 w-3.5 rounded-br-md border-r-2 border-b-2 border-brand-gold" aria-hidden="true" />
                  <img
                    :src="buildApiUrl(selectedMethod.qr_image_url)"
                    :alt="`${selectedMethod.name} payment QR code`"
                    class="h-44 w-44 rounded-lg object-contain"
                  />
                </div>
              </div>
            </div>

            <!-- Owner Transfer Notes -->
            <div
              v-if="selectedMethod.instructions"
              class="rounded-2xl border border-border/75 bg-surface-subtle/75 p-4"
            >
              <p class="text-[11px] font-bold tracking-wider text-accent uppercase">
                Transfer Notes
              </p>
              <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-muted-foreground">
                {{ selectedMethod.instructions }}
              </p>
            </div>

            <!-- Manual Transfer Honesty & Safety Cue -->
            <div class="flex items-start gap-2.5 rounded-2xl border border-border/65 bg-card/80 px-3.5 py-3 text-xs leading-relaxed text-muted-foreground sm:text-sm">
              <ShieldCheckIcon class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
              <span>
                Send directly from your GCash, Maya, or bank app. We will never ask for your password, PIN, or OTP.
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- STEP 2: Frosted Glass Proof Submission Form -->
      <section
        id="proof-submission-form"
        ref="proofFormSectionRef"
        aria-labelledby="proof-submission-heading"
        class="glass-surface scroll-mt-24 rounded-3xl p-4.5 sm:rounded-3xl sm:p-8 lg:col-span-7"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="font-mono text-xs font-medium text-accent uppercase">Step 2 &middot; Send Your Receipt</p>
          <span
            v-if="selectedMethod"
            class="inline-flex items-center gap-2 text-xs font-semibold text-foreground"
          >
            <PaymentBrandBadge
              :brand="methodBrand(selectedMethod)"
              size="sm"
              surface="light"
            />
            <span
              :class="
                shouldHideDuplicateLabel(selectedMethod, selectedMethod.bank_name || selectedMethod.name)
                  ? 'sr-only'
                  : ''
              "
            >
              {{ selectedMethod.bank_name || selectedMethod.name }}
            </span>
          </span>
        </div>
        <h2 id="proof-submission-heading" class="mt-1.5 font-editorial text-2xl font-semibold text-foreground sm:text-3xl">
          Upload Your Receipt
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          No sign-up needed. Enter how much you sent, your receipt reference number, and upload your screenshot.
        </p>

        <!-- Discreet Re-Open / Summary Banner if Thank-You Modal was closed -->
        <div
          v-if="lastSubmittedRecord && !thankYouModalOpen"
          role="status"
          class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-gold/35 bg-surface-subtle/90 px-4 py-3 text-xs sm:text-sm"
        >
          <div class="min-w-0">
            <p class="font-semibold text-foreground">
              Thank you — receipt recorded (<span class="font-mono">{{ lastSubmittedRecord.referenceCode }}</span>)
            </p>
            <p class="mt-0.5 text-xs text-muted-foreground">
              Currently awaiting confirmation. You can view your summary or send another donation below.
            </p>
          </div>
          <button
            type="button"
            class="btn-overtake-outline inline-flex min-h-10 shrink-0 items-center rounded-full px-4 text-xs font-semibold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="navigateToConfirmationSummary(lastSubmittedRecord)"
          >
            See Summary
          </button>
        </div>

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

          <!-- Fintech Amount Selection -->
          <div>
            <label for="donate-amount" class="block text-sm font-bold text-foreground">
              Amount Sent (PHP) <span class="text-destructive" aria-hidden="true">*</span>
            </label>
            <div class="mt-2.5 space-y-2.5">
              <div>
                <label for="donate-amount-preset" class="sr-only">
                  Sample donation amount
                </label>
                <BaseSelect
                  id="donate-amount-preset"
                  :model-value="selectedAmountPreset"
                  :options="sampleAmountOptions"
                  placeholder="Choose a sample amount (optional)"
                  aria-label="Choose a sample amount (optional)"
                  @update:model-value="handleSampleAmountChange"
                />
              </div>
              <div class="relative flex items-center">
                <span
                  class="pointer-events-none absolute left-3 inline-flex items-center gap-1 rounded-[8px] bg-surface-subtle px-2.5 py-1 font-mono text-xs font-bold text-foreground"
                  aria-hidden="true"
                >
                  <span>PHP</span>
                  <span class="text-accent">₱</span>
                </span>
                <input
                  id="donate-amount"
                  v-model.trim="submittedAmount"
                  type="text"
                  inputmode="decimal"
                  enterkeyhint="next"
                  required
                  placeholder="500.00"
                  :aria-invalid="Boolean(fieldErrors.submitted_amount)"
                  aria-describedby="donate-amount-help donate-amount-error"
                  class="glass-input block min-h-13 w-full rounded-2xl pr-4 pl-22 font-mono text-lg font-medium tracking-tight text-foreground tabular-nums focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:text-xl"
                />
              </div>
            </div>
            <p id="donate-amount-help" class="mt-1.5 text-xs text-muted-foreground">
              Pick a sample amount above or enter the exact amount shown on your receipt.
            </p>
            <p
              v-if="fieldErrors.submitted_amount"
              id="donate-amount-error"
              class="mt-1 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.submitted_amount[0] }}
            </p>
          </div>

          <!-- Optional Preferred Expense Category -->
          <div v-if="expenseCategories.length > 0">
            <label for="donate-category" class="block text-sm font-bold text-foreground">
              Preferred Graduation Category
              <span class="ml-1 font-normal text-muted-foreground">(Optional)</span>
            </label>
            <div class="mt-1.5">
              <BaseSelect
                id="donate-category"
                :model-value="selectedCategoryValue"
                :options="categoryOptions"
                placeholder="Where needed most (Recommended)"
                aria-label="Preferred graduation expense category"
                @update:model-value="selectedCategoryValue = String($event)"
              />
            </div>
            <p id="donate-category-help" class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
              Optional — if this category is already covered, your gift will help with other graduation expenses.
            </p>
            <p
              v-if="fieldErrors.expense_category_id"
              id="donate-category-error"
              class="mt-1 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.expense_category_id[0] }}
            </p>
          </div>

          <!-- Transfer Reference Number & Transaction Date -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
            <div class="sm:col-span-7">
              <label for="donate-reference" class="block text-sm font-bold text-foreground">
                Receipt Reference Number <span class="text-destructive" aria-hidden="true">*</span>
              </label>
              <input
                id="donate-reference"
                v-model.trim="donorReferenceNumber"
                type="text"
                enterkeyhint="next"
                required
                maxlength="120"
                placeholder="e.g. 9012345678901"
                :aria-invalid="Boolean(fieldErrors.donor_reference_number)"
                aria-describedby="donate-reference-help donate-reference-error"
                class="glass-input mt-1.5 block min-h-12 w-full rounded-xl px-3.5 font-mono text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
              <p id="donate-reference-help" class="mt-1.5 text-xs text-muted-foreground">
                Found on your GCash, Maya, or bank receipt. Kept strictly private.
              </p>
              <p
                v-if="fieldErrors.donor_reference_number"
                id="donate-reference-error"
                class="mt-1 text-xs font-bold text-status-rejected-fg"
              >
                {{ fieldErrors.donor_reference_number[0] }}
              </p>
            </div>

            <div class="sm:col-span-5">
              <label for="donate-transaction-date" class="block text-sm font-bold text-foreground">
                Date Sent
              </label>
              <div class="mt-1.5">
                <BaseDatePicker
                  id="donate-transaction-date"
                  v-model="transactionDate"
                  placeholder="Pick date…"
                  aria-label="Date sent"
                />
              </div>
              <p id="donate-tx-date-help" class="mt-1.5 text-xs text-muted-foreground">
                The date shown on your receipt.
              </p>
              <p
                v-if="fieldErrors.transaction_date"
                id="donate-tx-date-error"
                class="mt-1 text-xs font-bold text-status-rejected-fg"
              >
                {{ fieldErrors.transaction_date[0] }}
              </p>
            </div>
          </div>

          <!-- Frosted Drag-and-Drop Receipt Upload Zone -->
          <div>
            <label for="donate-receipt" class="block text-sm font-bold text-foreground">
              Receipt Screenshot or PDF <span class="text-destructive" aria-hidden="true">*</span>
            </label>
            <p id="donate-receipt-help" class="mt-1 text-xs text-muted-foreground">
              Upload a photo, screenshot, or PDF (up to 5 MB). Kept strictly private and never shown publicly.
            </p>

            <input
              id="donate-receipt"
              ref="fileInputRef"
              type="file"
              accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
              :aria-invalid="Boolean(fieldErrors.receipt)"
              aria-describedby="donate-receipt-help donate-receipt-error"
              class="sr-only"
              @change="handleFileChange"
            />

            <div
              v-if="!receiptFile"
              class="mt-2.5 flex flex-col items-center justify-center rounded-2xl border-2 border-dashed px-4 py-7 text-center transition-colors sm:px-6 sm:py-8"
              :class="
                isDraggingFile
                  ? 'border-primary bg-brand-gold-soft/90'
                  : 'glass-subtle border-border-strong/65 hover:border-primary/70'
              "
              @dragover.prevent="isDraggingFile = true"
              @dragleave.prevent="isDraggingFile = false"
              @drop.prevent="handleFileDrop"
            >
              <span class="glass-elevated flex h-12 w-12 items-center justify-center rounded-2xl text-accent">
                <CloudArrowUpIcon class="h-6 w-6" aria-hidden="true" />
              </span>
              <p class="mt-3 text-sm font-bold text-foreground">
                Tap below to pick your receipt photo or drop it here
              </p>
              <p class="mt-1 text-xs text-muted-foreground">
                JPG, PNG, WebP screenshot or PDF (max 5 MB)
              </p>
              <button
                type="button"
                class="glass-pill mt-4 inline-flex min-h-11 items-center rounded-xl px-5 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="openFilePicker"
              >
                Choose Receipt Photo / PDF
              </button>
            </div>

            <div
              v-else
              ref="receiptPreviewCardRef"
              class="glass-subtle mt-2.5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-status-verified-fg/20 p-3.5"
            >
              <div class="flex min-w-0 items-center gap-3.5">
                <img
                  v-if="receiptPreviewUrl"
                  :src="receiptPreviewUrl"
                  alt="Selected receipt preview"
                  class="h-14 w-14 shrink-0 rounded-xl border border-border object-cover"
                />
                <div
                  v-else
                  class="glass-surface flex h-14 w-14 shrink-0 items-center justify-center rounded-xl text-accent"
                >
                  <DocumentTextIcon class="h-7 w-7" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                  <p class="inline-flex items-center gap-1.5 text-[11px] font-bold text-status-verified-fg">
                    <span
                      class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-status-verified-bg"
                      aria-hidden="true"
                    >
                      <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none">
                        <path
                          ref="receiptAttachedCheckRef"
                          data-length="16"
                          d="M3.5 8.5L6.5 11.5L12.5 4.5"
                          stroke="currentColor"
                          stroke-width="2"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-dasharray="16"
                          stroke-dashoffset="0"
                        />
                      </svg>
                    </span>
                    <span>Receipt attached privately</span>
                  </p>
                  <p class="mt-0.5 truncate text-sm font-bold text-foreground">{{ receiptFile.name }}</p>
                  <p class="text-xs text-muted-foreground">{{ formatFileSize(receiptFile.size) }}</p>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  class="glass-pill inline-flex min-h-11 items-center rounded-xl px-3.5 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="openFilePicker"
                >
                  Replace
                </button>
                <button
                  type="button"
                  class="glass-pill inline-flex min-h-11 items-center gap-1 rounded-xl px-3.5 text-xs font-bold text-destructive hover:bg-status-rejected-bg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="removeReceipt"
                >
                  <TrashIcon class="h-4 w-4" aria-hidden="true" />
                  <span>Remove</span>
                </button>
              </div>
            </div>

            <p
              v-if="fieldErrors.receipt"
              id="donate-receipt-error"
              class="mt-1.5 text-xs font-bold text-status-rejected-fg"
            >
              {{ fieldErrors.receipt[0] }}
            </p>
          </div>

          <!-- Optional Supporter Details & Privacy Consent -->
          <fieldset class="space-y-4 border-t border-border/70 pt-6">
            <legend class="font-editorial text-xl font-semibold text-foreground">
              About You (Optional)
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
                  enterkeyhint="next"
                  :disabled="isAnonymous"
                  class="glass-input mt-1.5 block min-h-12 w-full rounded-xl px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:bg-muted/80 disabled:opacity-60"
                />
              </div>

              <div>
                <label for="donate-email" class="block text-sm font-bold text-foreground">
                  Email for Updates (optional)
                </label>
                <input
                  id="donate-email"
                  v-model.trim="donorEmail"
                  type="email"
                  maxlength="191"
                  autocomplete="email"
                  enterkeyhint="next"
                  :aria-invalid="Boolean(fieldErrors.donor_email)"
                  aria-describedby="donate-email-help donate-email-error"
                  class="glass-input mt-1.5 block min-h-12 w-full rounded-xl px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
                <p id="donate-email-help" class="mt-1 text-xs text-muted-foreground">
                  Private — only used to let you know once confirmed.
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
                Short Message (optional)
              </label>
              <textarea
                id="donate-message"
                v-model="donorMessage"
                rows="3"
                maxlength="1000"
                placeholder="Write a short graduation wish (only I will see this)"
                class="glass-input mt-1.5 block w-full rounded-xl p-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div class="glass-subtle space-y-3 rounded-2xl p-4">
              <label class="flex min-h-11 cursor-pointer items-start gap-3">
                <input
                  id="donate-anonymous"
                  v-model="isAnonymous"
                  type="checkbox"
                  class="mt-1 h-5 w-5 shrink-0 rounded border-border-strong accent-primary focus-visible:ring-2 focus-visible:ring-ring"
                />
                <span class="text-sm text-foreground">
                  <strong>Donate anonymously</strong>
                  <span class="block text-xs leading-relaxed text-muted-foreground">
                    Your name stays hidden and will not appear on the Supporters list.
                  </span>
                </span>
              </label>

              <label
                class="flex min-h-11 items-start gap-3 border-t border-border/70 pt-3"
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
                  <strong>Show my name, amount, and category on the Supporters list</strong>
                  <span class="block text-xs leading-relaxed text-muted-foreground">
                    Off by default. Only shown after I confirm your transfer. Your email, reference number, and receipt stay private.
                  </span>
                </span>
              </label>
            </div>
          </fieldset>

          <!-- Policy Acknowledgement & Primary Submit -->
          <div class="space-y-4 border-t border-border/70 pt-5">
            <p class="flex items-start gap-2 text-xs leading-relaxed text-muted-foreground">
              <ShieldCheckIcon class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
              <span>
                By sending your receipt, you agree to our
                <RouterLink to="/privacy-policy" class="font-bold text-accent underline underline-offset-4">
                  Privacy Policy
                </RouterLink>
                and
                <RouterLink to="/donation-policy" class="font-bold text-accent underline underline-offset-4">
                  Donation Policy
                </RouterLink>.
              </span>
            </p>

            <button
              type="submit"
              :disabled="submitting || !selectedMethodId"
              :aria-busy="submitting"
              class="btn-overtake-dark group inline-flex min-h-14 w-full items-center justify-center gap-3 rounded-full py-1.5 pr-2 pl-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
            >
              <span>{{ submitting ? 'Sending receipt…' : 'Send Donation Receipt' }}</span>
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-overtake-lime text-ink-dark transition-transform duration-200 group-hover:scale-105"
                aria-hidden="true"
              >
                <DocumentArrowUpIcon class="h-4.5 w-4.5" />
              </span>
            </button>
          </div>
        </form>
      </section>
    </div>
    </div>

    <!-- Frosted Glass QR Enlarge Modal (Bottom sheet on phones, centered on sm+) -->
    <Teleport to="body">
      <div
        v-if="qrModalOpen && selectedMethod?.qr_image_url"
        class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Enlarged payment QR code"
      >
        <div
          class="glass-scrim fixed inset-0"
          aria-hidden="true"
          @click="qrModalOpen = false"
        />
        <div class="glass-elevated relative z-10 max-h-[92dvh] w-full max-w-sm overflow-y-auto overscroll-contain rounded-t-[28px] pb-[env(safe-area-inset-bottom)] sm:rounded-3xl sm:pb-0">
          <div class="p-5 text-center sm:p-6">
            <div class="mx-auto mb-3 h-1.5 w-11 rounded-full bg-border sm:hidden" aria-hidden="true" />
            <div class="flex items-start justify-between gap-2 text-left">
              <div>
                <p class="font-mono text-[11px] font-bold tracking-[0.14em] text-accent uppercase">
                  {{ channelLabels[selectedMethod.channel_type] }} · QR Pass
                </p>
                <h3 class="mt-0.5 font-editorial text-2xl font-semibold text-foreground">
                  {{ selectedMethod.bank_name || selectedMethod.name }}
                </h3>
              </div>
              <button
                type="button"
                aria-label="Close QR dialog"
                class="glass-pill inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                @click="qrModalOpen = false"
              >
                <XMarkIcon class="h-6 w-6" aria-hidden="true" />
              </button>
            </div>
            <div class="relative mt-4 rounded-2xl border border-border/80 bg-card p-4 shadow-xs">
              <span class="pointer-events-none absolute top-2 left-2 h-4 w-4 rounded-tl-md border-t-2 border-l-2 border-brand-gold" aria-hidden="true" />
              <span class="pointer-events-none absolute top-2 right-2 h-4 w-4 rounded-tr-md border-t-2 border-r-2 border-brand-gold" aria-hidden="true" />
              <span class="pointer-events-none absolute bottom-2 left-2 h-4 w-4 rounded-bl-md border-b-2 border-l-2 border-brand-gold" aria-hidden="true" />
              <span class="pointer-events-none absolute right-2 bottom-2 h-4 w-4 rounded-br-md border-r-2 border-b-2 border-brand-gold" aria-hidden="true" />
              <img
                :src="buildApiUrl(selectedMethod.qr_image_url)"
                :alt="`${selectedMethod.name} enlarged QR code`"
                class="mx-auto max-h-76 w-full object-contain"
              />
            </div>
            <div class="mt-4 rounded-2xl bg-surface-subtle px-4 py-3 text-left">
              <p class="text-[10px] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                Account Holder
              </p>
              <p class="mt-0.5 text-sm font-bold text-foreground uppercase">
                {{ selectedMethod.account_name }}
              </p>
              <div class="mt-2 flex items-center justify-between gap-2 border-t border-border/70 pt-2">
                <span class="font-mono text-sm font-medium tracking-wider text-foreground tabular-nums break-all">
                  {{ selectedMethod.account_number }}
                </span>
                <button
                  type="button"
                  aria-label="Copy account number from QR dialog"
                  class="glass-pill inline-flex min-h-10 shrink-0 items-center gap-1 rounded-xl px-3 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="copyAccountNumber"
                >
                  <ClipboardDocumentCheckIcon v-if="copiedAccount" class="h-4 w-4 text-status-verified-fg" aria-hidden="true" />
                  <ClipboardDocumentIcon v-else class="h-4 w-4 text-accent" aria-hidden="true" />
                  <span>{{ copiedAccount ? 'Copied' : 'Copy' }}</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Lazy-Loaded Personalized Gratitude Modal (opens right after 201 proof submission) -->
    <DonationThankYouModal
      v-if="thankYouPayload"
      :open="thankYouModalOpen"
      :payload="thankYouPayload"
      @close="handleThankYouClose"
      @return-home="handleThankYouReturnHome"
      @view-summary="handleThankYouViewSummary"
    />
  </div>
</template>
