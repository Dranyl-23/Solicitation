<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import {
  ArrowDownIcon,
  ArrowRightIcon,
  ArrowTopRightOnSquareIcon,
  CheckIcon,
  ClipboardDocumentCheckIcon,
  ClipboardDocumentIcon,
  ClockIcon,
  DocumentCheckIcon,
  ExclamationTriangleIcon,
  InformationCircleIcon,
  ShieldCheckIcon,
} from '@heroicons/vue/24/outline'
import PaymentBrandBadge from '@/components/PaymentBrandBadge.vue'
import {
  detectMayaAccountKind,
  transferGuides,
  type DonorSourceApp,
  type TransferRouteKey,
} from '@/data/transferGuides'
import { resolvePaymentBrand, type PaymentBrandKey } from '@/utils/paymentBrands'
import type { PaymentChannelType, PublicPaymentMethod } from '@/types/domain'

const props = defineProps<{
  paymentMethods: PublicPaymentMethod[]
  selectedDestination: PaymentChannelType
}>()

const emit = defineEmits<{
  'update:destination': [channel: PaymentChannelType]
  'proceed-to-form': []
}>()

const sourceApp = ref<DonorSourceApp>('gcash')
const copiedField = ref<'number' | 'name' | null>(null)
let copyTimer: number | null = null

const sourceOptions: Array<{ id: DonorSourceApp; label: string; caption: string }> = [
  { id: 'gcash', label: 'GCash', caption: 'Sending from GCash app' },
  { id: 'maya', label: 'Maya', caption: 'Sending from Maya Wallet / Savings' },
]

const bankMethod = computed(
  () => props.paymentMethods.find((m) => m.channel_type === 'bank_transfer') ?? null,
)
const gcashMethod = computed(
  () => props.paymentMethods.find((m) => m.channel_type === 'gcash') ?? null,
)
const mayaMethod = computed(
  () => props.paymentMethods.find((m) => m.channel_type === 'maya') ?? null,
)

const bankLabel = computed(() => {
  const b = bankMethod.value
  if (!b) return 'LANDBANK'
  const raw = (b.bank_name || b.name || 'LANDBANK').trim()
  return raw.toLowerCase().includes('landbank') ? 'LANDBANK' : raw
})

const bankBrand = computed<PaymentBrandKey>(() =>
  resolvePaymentBrand('bank_transfer', bankMethod.value?.bank_name, bankLabel.value),
)

const destinationOptions = computed<
  Array<{ id: PaymentChannelType; brand: PaymentBrandKey; label: string; caption: string; active: boolean }>
>(() => [
  {
    id: 'bank_transfer',
    brand: bankBrand.value,
    label: bankLabel.value,
    caption: 'Direct Bank Account',
    active: bankMethod.value !== null,
  },
  {
    id: 'gcash',
    brand: 'gcash',
    label: 'GCash',
    caption: 'GCash Wallet',
    active: gcashMethod.value !== null,
  },
  {
    id: 'maya',
    brand: 'maya',
    label: 'Maya',
    caption: 'Maya Wallet / Savings',
    active: mayaMethod.value !== null,
  },
])

const activeMethod = computed<PublicPaymentMethod | null>(() => {
  if (props.selectedDestination === 'bank_transfer') return bankMethod.value
  if (props.selectedDestination === 'gcash') return gcashMethod.value
  return mayaMethod.value
})

const activeRouteKey = computed<TransferRouteKey>(
  () => `${sourceApp.value}->${props.selectedDestination}`,
)

const activeGuide = computed(() => transferGuides[activeRouteKey.value])

const activeDestinationDisplay = computed(() => {
  if (props.selectedDestination === 'bank_transfer') return bankLabel.value
  if (props.selectedDestination === 'gcash') return 'GCash'
  return 'Maya'
})

const activeDestinationBrand = computed<PaymentBrandKey>(() => {
  if (props.selectedDestination === 'bank_transfer') return bankBrand.value
  return props.selectedDestination
})

const detectedMayaKind = computed(() => {
  if (!mayaMethod.value) return 'unknown'
  return detectMayaAccountKind(
    mayaMethod.value.account_number,
    mayaMethod.value.bank_name,
    mayaMethod.value.name,
  )
})

const mayaDestinationBadge = computed(() => {
  if (props.selectedDestination !== 'maya') return null
  if (detectedMayaKind.value === 'maya_wallet') {
    return 'Maya Wallet (Maya Philippines, Inc. · 11-digit mobile)'
  }
  if (detectedMayaKind.value === 'maya_savings') {
    return 'Maya Savings (Maya Bank, Inc. · Bank account #)'
  }
  return 'Check Account Number Format Below'
})

async function copyText(text: string, field: 'number' | 'name'): Promise<void> {
  try {
    await navigator.clipboard.writeText(text)
    copiedField.value = field
    if (copyTimer !== null) {
      window.clearTimeout(copyTimer)
    }
    copyTimer = window.setTimeout(() => {
      copiedField.value = null
      copyTimer = null
    }, 2200)
  } catch {
    copiedField.value = null
  }
}

onBeforeUnmount(() => {
  if (copyTimer !== null) {
    window.clearTimeout(copyTimer)
  }
})
</script>

<template>
  <section
    id="how-to-donate"
    aria-labelledby="how-to-donate-heading"
    class="scroll-mt-24 rounded-[24px] border border-border bg-card p-4 sm:rounded-[28px] sm:p-8"
  >
    <!-- Section Header -->
    <div class="flex flex-col gap-3 border-b border-border/80 pb-5 sm:pb-6 lg:flex-row lg:items-end lg:justify-between">
      <div class="max-w-2xl space-y-2">
        <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-3.5 py-1 text-xs font-semibold text-foreground">
          <span class="h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true" />
          <span>Easy Step-by-Step Guide</span>
        </span>
        <h2
          id="how-to-donate-heading"
          class="text-2xl leading-tight font-semibold tracking-[-0.03em] text-foreground sm:text-3xl"
        >
          How to Send Your Donation
        </h2>
        <p class="max-w-[65ch] text-sm leading-relaxed text-muted-foreground">
          Pick the app you use and which of my accounts you want to send to. Only the steps you need will show below.
        </p>
      </div>

      <!-- Active Route Pill Indicator -->
      <div class="inline-flex shrink-0 items-center gap-2 self-start rounded-full bg-overtake-teal px-3.5 py-2 text-xs font-bold text-on-primary sm:px-4 lg:self-auto">
        <span>{{ activeGuide.sourceLabel }}</span>
        <ArrowRightIcon class="h-3.5 w-3.5 text-overtake-lime" aria-hidden="true" />
        <span>{{ activeDestinationDisplay }}</span>
        <span class="ml-1 rounded-full bg-overtake-lime px-2 py-0.5 font-mono text-[10px] font-bold text-ink-dark">
          {{ activeGuide.steps.length }} Steps
        </span>
      </div>
    </div>

    <!-- 2-Step Interactive Transfer Route Selector -->
    <div class="mt-5 grid grid-cols-1 gap-4 rounded-[20px] bg-surface-subtle p-3.5 sm:mt-6 sm:rounded-[22px] sm:p-5 lg:grid-cols-12">
      <!-- Selector 1: Sending From -->
      <div class="lg:col-span-5">
        <p class="font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          1. Your App (Sending From)
        </p>
        <div
          role="radiogroup"
          aria-label="Select your sending payment app"
          class="mt-2.5 grid grid-cols-2 gap-2"
        >
          <button
            v-for="opt in sourceOptions"
            :key="opt.id"
            type="button"
            role="radio"
            :aria-checked="sourceApp === opt.id"
            class="flex min-h-13 items-center justify-between gap-2 rounded-2xl border px-3 py-2 text-left transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
              sourceApp === opt.id
                ? 'border-ink-dark bg-ink-dark text-on-primary shadow-xs'
                : 'border-border bg-card text-foreground hover:border-ink-dark/40'
            "
            @click="sourceApp = opt.id"
          >
            <div class="flex min-w-0 items-center gap-2">
              <PaymentBrandBadge
                :brand="opt.id"
                size="md"
                :surface="sourceApp === opt.id ? 'dark' : 'light'"
              />
              <span class="sr-only">{{ opt.label }}</span>
            </div>
            <CheckIcon
              v-if="sourceApp === opt.id"
              class="h-4 w-4 shrink-0 text-overtake-lime"
              aria-hidden="true"
            />
          </button>
        </div>
      </div>

      <!-- Visual Flow Connector (Desktop) -->
      <div class="hidden items-center justify-center pt-5 lg:col-span-1 lg:flex" aria-hidden="true">
        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-card text-foreground shadow-2xs">
          <ArrowRightIcon class="h-4 w-4" />
        </span>
      </div>

      <!-- Selector 2: Sending To -->
      <div class="lg:col-span-6">
        <p class="font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          2. Send To (My Account)
        </p>
        <div
          role="radiogroup"
          aria-label="Select receiving destination account"
          class="mt-2.5 grid grid-cols-3 gap-2"
        >
          <button
            v-for="dest in destinationOptions"
            :key="dest.id"
            type="button"
            role="radio"
            :aria-checked="selectedDestination === dest.id"
            class="flex min-h-13 flex-col items-center justify-center gap-1 rounded-2xl border px-2 py-2 text-center transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:flex-row sm:justify-between sm:gap-2 sm:px-3 sm:text-left"
            :class="
              selectedDestination === dest.id
                ? 'border-overtake-teal bg-overtake-teal text-on-primary shadow-xs'
                : 'border-border bg-card text-foreground hover:border-ink-dark/40'
            "
            @click="emit('update:destination', dest.id)"
          >
            <div class="flex min-w-0 max-w-full flex-col items-center gap-1 sm:flex-row sm:gap-2">
              <PaymentBrandBadge
                :brand="dest.brand"
                size="md"
                :surface="selectedDestination === dest.id ? 'dark' : 'light'"
              />
              <div class="min-w-0">
                <p
                  v-if="dest.brand === 'bank'"
                  class="truncate text-xs font-bold sm:text-sm"
                >
                  {{ dest.label }}
                </p>
                <span v-else class="sr-only">{{ dest.label }}</span>
                <p
                  v-if="!dest.active && paymentMethods.length > 0"
                  class="truncate text-[10px]"
                  :class="selectedDestination === dest.id ? 'text-dark-muted' : 'text-muted-foreground'"
                >
                  Not active
                </p>
              </div>
            </div>
            <CheckIcon
              v-if="selectedDestination === dest.id"
              class="hidden h-4 w-4 shrink-0 text-overtake-lime sm:block"
              aria-hidden="true"
            />
          </button>
        </div>
      </div>
    </div>

    <!-- Active Route Visual Schematic + Menu Trail -->
    <div class="mt-4 overflow-hidden rounded-[22px] bg-overtake-teal p-4 text-on-primary sm:mt-5 sm:rounded-[24px] sm:p-6">
      <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="space-y-1.5">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-overtake-lime px-3 py-0.5 font-mono text-[11px] font-bold text-ink-dark">
              {{ activeGuide.railBadge }}
            </span>
            <span
              v-if="mayaDestinationBadge"
              class="rounded-full border border-on-primary/20 bg-overtake-teal-soft px-3 py-0.5 text-[11px] font-semibold text-on-primary"
            >
              {{ mayaDestinationBadge }}
            </span>
          </div>
          <h3 class="text-xl font-semibold tracking-[-0.02em] text-on-primary sm:text-2xl">
            {{ activeGuide.sourceLabel }} to {{ activeDestinationDisplay }}
          </h3>
          <p class="max-w-[65ch] text-sm leading-relaxed text-dark-muted">
            {{ activeGuide.summary }}
          </p>
        </div>

        <!-- Visual 3-Node Transfer Route Illustration -->
        <div
          class="flex shrink-0 items-center gap-2.5 self-start rounded-2xl border border-on-primary/14 bg-overtake-teal-soft px-3.5 py-2.5 text-xs font-bold lg:self-auto"
          aria-hidden="true"
        >
          <PaymentBrandBadge :brand="sourceApp" size="md" surface="dark" />
          <span class="flex items-center gap-1 text-overtake-lime">
            <span class="h-px w-4 bg-overtake-lime/60" />
            <ArrowRightIcon class="h-4 w-4" />
          </span>
          <span class="inline-flex items-center gap-2">
            <PaymentBrandBadge :brand="activeDestinationBrand" size="md" surface="dark" />
            <span
              v-if="activeDestinationBrand === 'bank'"
              class="rounded-lg bg-overtake-lime px-2.5 py-1 text-ink-dark"
            >
              {{ activeDestinationDisplay }}
            </span>
          </span>
        </div>
      </div>

      <!-- Visual In-App Screen Navigation Path -->
      <div class="mt-4 flex flex-wrap items-center gap-1.5 border-t border-on-primary/12 pt-3.5 text-xs">
        <span class="mr-1 font-mono text-[11px] font-semibold tracking-wider text-dark-subtle uppercase">
          Tap Order:
        </span>
        <template v-for="(crumb, idx) in activeGuide.menuPath" :key="`${idx}-${crumb}`">
          <span class="rounded-full bg-on-primary/10 px-2.5 py-0.5 font-semibold text-on-primary">
            {{ crumb }}
          </span>
          <ArrowRightIcon
            v-if="idx < activeGuide.menuPath.length - 1"
            class="h-3 w-3 text-overtake-lime"
            aria-hidden="true"
          />
        </template>
      </div>
    </div>

    <!-- 4-Tile Official Quick-Facts Strip (Compact 2x2 grid on phones) -->
    <dl class="mt-4 grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-4">
      <div class="rounded-2xl bg-surface-subtle p-3.5 sm:p-4">
        <dt class="font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Transfer Fee
        </dt>
        <dd class="mt-1 text-sm font-bold text-foreground">{{ activeGuide.fee }}</dd>
        <p class="mt-0.5 text-xs leading-snug text-muted-foreground">{{ activeGuide.feeNote }}</p>
      </div>
      <div class="rounded-2xl bg-surface-subtle p-3.5 sm:p-4">
        <dt class="font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Max per Transfer
        </dt>
        <dd class="mt-1 text-sm font-bold text-foreground">{{ activeGuide.limit }}</dd>
        <p class="mt-0.5 text-xs leading-snug text-muted-foreground">{{ activeGuide.accountRequirement }}</p>
      </div>
      <div class="rounded-2xl bg-surface-subtle p-3.5 sm:p-4">
        <dt class="font-mono text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Arrival Time
        </dt>
        <dd class="mt-1 flex items-center gap-1.5 text-sm font-bold text-foreground">
          <ClockIcon class="h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
          <span>{{ activeGuide.processingTime }}</span>
        </dd>
        <p class="mt-0.5 text-xs leading-snug text-muted-foreground">
          Counted publicly after I personally check your receipt.
        </p>
      </div>
      <div class="rounded-2xl bg-overtake-butter/55 p-3.5 text-ink-dark sm:p-4">
        <dt class="font-mono text-[11px] font-bold tracking-wider text-ink-dark/75 uppercase">
          Save from Receipt
        </dt>
        <dd class="mt-1 text-sm font-bold text-ink-dark">{{ activeGuide.referenceLabel }}</dd>
        <p class="mt-0.5 text-xs leading-snug text-ink-dark/80">
          Keep a screenshot or PDF to upload in Step 2.
        </p>
      </div>
    </dl>

    <!-- Dedicated Maya Wallet vs. Maya Savings / Bank Distinction Callout -->
    <div
      v-if="activeGuide.showMayaDistinction"
      class="mt-4 rounded-[20px] border border-border bg-surface-subtle p-4 sm:mt-5 sm:rounded-[22px] sm:p-5"
    >
      <div class="flex items-start gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-overtake-teal text-overtake-lime">
          <InformationCircleIcon class="h-5 w-5" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1 space-y-3">
          <div>
            <h4 class="text-sm font-bold text-foreground">
              Good to Know: Maya Wallet vs. Maya Savings
            </h4>
            <p class="mt-1 text-xs leading-relaxed text-muted-foreground sm:text-sm">
              {{ activeGuide.mayaDistinctionTip }}
            </p>
          </div>
          <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <div
              class="rounded-xl border p-3.5 text-xs sm:text-sm"
              :class="
                selectedDestination === 'maya' && detectedMayaKind === 'maya_wallet'
                  ? 'border-accent bg-card shadow-2xs'
                  : 'border-border bg-card/75'
              "
            >
              <div class="flex items-center justify-between gap-2">
                <p class="font-bold text-foreground">Maya Wallet (Maya Philippines, Inc.)</p>
                <span
                  v-if="selectedDestination === 'maya' && detectedMayaKind === 'maya_wallet'"
                  class="rounded-full bg-overtake-lime px-2 py-0.5 text-[10px] font-bold text-ink-dark"
                >
                  Used Here
                </span>
              </div>
              <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                Everyday wallet using an <strong class="text-foreground">11-digit mobile number (09XX XXX XXXX)</strong>. Use <em>Send Money</em> in Maya, or pick <em>Maya Philippines, Inc. / Maya Wallet</em> in GCash.
              </p>
            </div>
            <div
              class="rounded-xl border p-3.5 text-xs sm:text-sm"
              :class="
                selectedDestination === 'maya' && detectedMayaKind === 'maya_savings'
                  ? 'border-accent bg-card shadow-2xs'
                  : 'border-border bg-card/75'
              "
            >
              <div class="flex items-center justify-between gap-2">
                <p class="font-bold text-foreground">Maya Savings (Maya Bank, Inc.)</p>
                <span
                  v-if="selectedDestination === 'maya' && detectedMayaKind === 'maya_savings'"
                  class="rounded-full bg-overtake-lime px-2 py-0.5 text-[10px] font-bold text-ink-dark"
                >
                  Used Here
                </span>
              </div>
              <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                Digital savings account using a <strong class="text-foreground">12-digit Maya Savings account number</strong> (found under <em>Savings → My Savings</em>). Pick <em>Maya Bank, Inc.</em> under Bank Transfer.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main 2-Column Guide Body: Numbered Steps + Warnings & Receipt Instructions -->
    <div class="mt-5 grid grid-cols-1 gap-5 sm:mt-6 sm:gap-6 lg:grid-cols-12">
      <!-- Left 7 cols: Step-by-Step Instructions -->
      <div class="space-y-3 lg:col-span-7">
        <div class="flex items-center justify-between gap-2">
          <h4 class="text-xs font-bold tracking-wider text-muted-foreground uppercase sm:text-sm">
            Follow These Steps
          </h4>
          <span class="font-mono text-xs text-muted-foreground">
            {{ activeGuide.steps.length }} quick steps
          </span>
        </div>

        <ol class="space-y-3">
          <li
            v-for="step in activeGuide.steps"
            :key="step.number"
            class="rounded-2xl border border-border/80 bg-surface-subtle/60 p-4"
          >
            <div class="flex items-start gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-ink-dark font-mono text-xs font-bold text-overtake-lime">
                {{ step.number }}
              </span>
              <div class="min-w-0 flex-1 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                  <p class="text-sm font-bold text-foreground sm:text-base">{{ step.title }}</p>
                  <span
                    v-if="step.menuTag"
                    class="rounded-full bg-card px-2.5 py-0.5 font-mono text-[11px] font-semibold text-accent"
                  >
                    {{ step.menuTag }}
                  </span>
                </div>
                <p class="max-w-[65ch] text-sm leading-relaxed text-muted-foreground">
                  {{ step.detail }}
                </p>

                <!-- Dynamic Live Recipient Details Snapshot (Never Hardcoded) -->
                <div
                  v-if="step.showRecipientSnapshot"
                  class="mt-3 rounded-xl border border-border bg-card p-3.5"
                >
                  <template v-if="activeMethod">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border/70 pb-2">
                      <span class="font-mono text-[11px] font-bold tracking-wider text-accent uppercase">
                        Account Details to Copy
                      </span>
                      <span v-if="activeMethod.bank_name" class="text-xs font-semibold text-foreground">
                        {{ activeMethod.bank_name }}
                      </span>
                    </div>
                    <dl class="mt-2.5 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                      <div>
                        <dt class="text-muted-foreground">Account Name</dt>
                        <dd class="mt-1 flex items-center justify-between gap-2 text-sm font-semibold text-foreground">
                          <span class="truncate">{{ activeMethod.account_name }}</span>
                          <button
                            type="button"
                            class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-surface-subtle px-3 text-xs font-bold text-foreground hover:bg-overtake-butter focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            @click="copyText(activeMethod.account_name, 'name')"
                          >
                            <ClipboardDocumentCheckIcon v-if="copiedField === 'name'" class="h-4 w-4 text-accent" aria-hidden="true" />
                            <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
                            <span>{{ copiedField === 'name' ? 'Copied' : 'Copy' }}</span>
                          </button>
                        </dd>
                      </div>
                      <div>
                        <dt class="text-muted-foreground">
                          {{ selectedDestination === 'bank_transfer' ? 'Account Number' : 'Mobile / Account Number' }}
                        </dt>
                        <dd class="mt-1 flex items-center justify-between gap-2 font-mono text-sm font-bold text-foreground tabular-nums">
                          <span class="truncate">{{ activeMethod.account_number }}</span>
                          <button
                            type="button"
                            class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-ink-dark px-3 font-sans text-xs font-bold text-overtake-lime hover:opacity-90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            @click="copyText(activeMethod.account_number, 'number')"
                          >
                            <ClipboardDocumentCheckIcon v-if="copiedField === 'number'" class="h-4 w-4" aria-hidden="true" />
                            <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
                            <span>{{ copiedField === 'number' ? 'Copied' : 'Copy' }}</span>
                          </button>
                        </dd>
                      </div>
                    </dl>
                  </template>
                  <p v-else class="text-sm text-muted-foreground">
                    This account ({{ activeDestinationDisplay }}) is not active right now. Pick another option above or see available accounts in Step 1 below.
                  </p>
                </div>
              </div>
            </div>
          </li>
        </ol>
      </div>

      <!-- Right 5 cols: Safety Warnings + Receipt Retrieval + Submit Proof CTA -->
      <div class="space-y-4 lg:col-span-5">
        <!-- Mandatory Recipient Double-Check Warning -->
        <div
          role="note"
          class="rounded-[22px] border border-status-processing-fg/25 bg-status-processing-bg/75 p-4.5 text-status-processing-fg"
        >
          <div class="flex items-start gap-2.5">
            <ExclamationTriangleIcon class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
            <div class="space-y-2">
              <h4 class="text-sm font-bold">{{ activeGuide.warningTitle }}</h4>
              <ul class="list-disc space-y-1.5 pl-4 text-xs leading-relaxed sm:text-sm">
                <li v-for="point in activeGuide.warningPoints" :key="point">
                  {{ point }}
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- How to Save & Retrieve Your Receipt -->
        <div class="rounded-[22px] border border-border bg-surface-subtle p-4.5">
          <div class="flex items-start gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-overtake-teal text-overtake-lime">
              <DocumentCheckIcon class="h-4.5 w-4.5" aria-hidden="true" />
            </span>
            <div class="space-y-2">
              <h4 class="text-sm font-bold text-foreground">{{ activeGuide.receiptTitle }}</h4>
              <ul class="space-y-1.5 text-xs leading-relaxed text-muted-foreground sm:text-sm">
                <li v-for="tip in activeGuide.receiptSteps" :key="tip" class="flex items-start gap-2">
                  <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-accent" aria-hidden="true" />
                  <span>{{ tip }}</span>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Ready to Submit Verification Card -->
        <div class="rounded-[22px] bg-ink-dark p-5 text-on-primary">
          <p class="flex items-center gap-1.5 font-mono text-[11px] font-bold tracking-wider text-overtake-lime uppercase">
            <ShieldCheckIcon class="h-4 w-4" aria-hidden="true" />
            <span>After You Send</span>
          </p>
          <p class="mt-2 text-sm leading-relaxed text-dark-muted">
            Enter the <strong class="text-on-primary">amount</strong>, <strong class="text-on-primary">reference number</strong>, <strong class="text-on-primary">date sent</strong>, and upload your <strong class="text-on-primary">receipt photo or PDF</strong> below. Your donation starts as <strong class="text-overtake-lime">Awaiting Verification</strong> until I personally confirm it.
          </p>
          <button
            type="button"
            class="btn-overtake-lime mt-4 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full px-5 text-sm font-bold text-ink-dark transition-all focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none"
            @click="emit('proceed-to-form')"
          >
            <span>Done Sending? Upload Your Receipt</span>
            <ArrowDownIcon class="h-4 w-4" aria-hidden="true" />
          </button>
          <div class="mt-3.5 flex items-center justify-between gap-2 border-t border-on-primary/12 pt-3 text-xs text-dark-subtle">
            <span>Official help page:</span>
            <a
              :href="activeGuide.officialHelpUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex min-h-9 items-center gap-1 font-semibold text-dark-muted underline underline-offset-4 hover:text-overtake-lime"
            >
              <span>{{ activeGuide.officialHelpName }}</span>
              <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5" aria-hidden="true" />
            </a>
          </div>
        </div>
      </div>
    </div>

    <p class="mt-5 border-t border-border/70 pt-3.5 text-xs leading-relaxed text-muted-foreground">
      GCash, Maya, and LANDBANK logos are shown only to help you pick the right app. Transfers happen directly in your own app — this website never handles your bank login or password.
    </p>
  </section>
</template>
