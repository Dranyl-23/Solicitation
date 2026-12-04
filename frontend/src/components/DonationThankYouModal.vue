<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import gsap from 'gsap'
import {
  ArrowUpRightIcon,
  ClipboardDocumentCheckIcon,
  ClipboardDocumentIcon,
  DocumentTextIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import GratitudeSeal from '@/components/GratitudeSeal.vue'
import PaymentBrandBadge from '@/components/PaymentBrandBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  animateGratitudeSeal,
  animateModalEntrance,
  prefersReducedMotion,
} from '@/composables/useGsapMotion'
import type { DonationThankYouPayload } from '@/types/domain'
import { formatManilaDate, formatPhp } from '@/utils/format'
import { isRedundantBrandLabel, resolvePaymentBrand } from '@/utils/paymentBrands'

const props = defineProps<{
  open: boolean
  payload: DonationThankYouPayload | null
}>()

const emit = defineEmits<{
  close: []
  'return-home': []
  'view-summary': []
}>()

const scrimRef = ref<HTMLElement | null>(null)
const panelRef = ref<HTMLElement | null>(null)
const closeButtonRef = ref<HTMLButtonElement | null>(null)
const copied = ref(false)
let copyTimer: number | null = null
let gsapContext: gsap.Context | null = null
let previouslyFocused: HTMLElement | null = null
let previousBodyOverflow: string | null = null

const greetingHeadline = computed(() => {
  const firstName = props.payload?.donorFirstName?.trim()
  if (props.payload && !props.payload.isAnonymous && firstName) {
    return `Thank you so much, ${firstName}.`
  }
  return 'Thank you for your generous support.'
})

const ownerSignature = computed(
  () => props.payload?.ownerDisplayName?.trim() || 'My Graduation Journey',
)

const brandKey = computed(() => {
  if (!props.payload) return 'bank' as const
  return resolvePaymentBrand(
    props.payload.channelType,
    props.payload.bankName,
    props.payload.channelName,
  )
})

const hideDuplicateChannelLabel = computed(() => {
  if (!props.payload) return false
  return isRedundantBrandLabel(brandKey.value, props.payload.channelName)
})

function getFocusableElements(container: HTMLElement): HTMLElement[] {
  const selectors = [
    'button:not([disabled])',
    'a[href]',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
  ].join(',')
  return Array.from(container.querySelectorAll<HTMLElement>(selectors)).filter(
    (el) => el.offsetParent !== null || el === document.activeElement,
  )
}

function handleKeydown(event: KeyboardEvent): void {
  if (!props.open) return

  if (event.key === 'Escape') {
    event.preventDefault()
    emit('close')
    return
  }

  if (event.key === 'Tab' && panelRef.value) {
    const focusables = getFocusableElements(panelRef.value)
    if (focusables.length === 0) return
    const first = focusables[0]
    const last = focusables[focusables.length - 1]
    const active = document.activeElement

    if (event.shiftKey) {
      if (active === first || !panelRef.value.contains(active)) {
        event.preventDefault()
        last.focus()
      }
    } else if (active === last || !panelRef.value.contains(active)) {
      event.preventDefault()
      first.focus()
    }
  }
}

async function copyReferenceCode(): Promise<void> {
  if (!props.payload?.referenceCode) return
  try {
    await navigator.clipboard.writeText(props.payload.referenceCode)
    copied.value = true
    if (copyTimer !== null) {
      window.clearTimeout(copyTimer)
    }
    copyTimer = window.setTimeout(() => {
      copied.value = false
      copyTimer = null
    }, 2500)
  } catch {
    copied.value = false
  }
}

function lockBodyScroll(): void {
  if (typeof document === 'undefined') return
  if (previousBodyOverflow === null) {
    previousBodyOverflow = document.body.style.overflow
  }
  document.body.style.overflow = 'hidden'
}

function unlockBodyScroll(): void {
  if (typeof document === 'undefined' || previousBodyOverflow === null) return
  document.body.style.overflow = previousBodyOverflow
  previousBodyOverflow = null
}

function cleanupModalEffects(restoreFocus: boolean): void {
  window.removeEventListener('keydown', handleKeydown)
  gsapContext?.revert()
  gsapContext = null
  unlockBodyScroll()

  if (restoreFocus && previouslyFocused && previouslyFocused.isConnected) {
    previouslyFocused.focus()
  }
  previouslyFocused = null
}

watch(
  () => props.open,
  async (isOpen, wasOpen) => {
    if (isOpen && props.payload) {
      copied.value = false
      previouslyFocused =
        typeof document !== 'undefined' && document.activeElement instanceof HTMLElement
          ? document.activeElement
          : null
      lockBodyScroll()
      window.addEventListener('keydown', handleKeydown)

      await nextTick()
      closeButtonRef.value?.focus()

      const panel = panelRef.value
      if (panel) {
        const reduced = prefersReducedMotion()
        gsapContext?.revert()
        gsapContext = gsap.context(() => {
          animateModalEntrance(scrimRef.value, panel, reduced)
          animateGratitudeSeal(panel, reduced)
        }, panel)
      }
    } else if (wasOpen && !isOpen) {
      cleanupModalEffects(true)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (copyTimer !== null) {
    window.clearTimeout(copyTimer)
  }
  cleanupModalEffects(false)
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open && payload"
      class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-5"
      role="dialog"
      aria-modal="true"
      aria-labelledby="thank-you-modal-title"
      aria-describedby="thank-you-modal-message"
    >
      <div
        ref="scrimRef"
        class="glass-scrim fixed inset-0"
        aria-hidden="true"
        @click="emit('close')"
      />

      <div
        ref="panelRef"
        class="relative z-10 max-h-[92dvh] w-full max-w-xl overflow-y-auto overscroll-contain rounded-t-[28px] border border-border bg-card px-5 pt-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-2xl sm:rounded-[28px] sm:p-8"
      >
        <!-- Mobile Grab Handle Indicator -->
        <div class="mx-auto mb-4 h-1.5 w-11 rounded-full bg-border sm:hidden" aria-hidden="true" />

        <!-- Top Row: Animated Gratitude Seal + Status Badge + Close Button -->
        <div class="flex items-start justify-between gap-3 sm:gap-4">
          <div class="flex items-center gap-3.5 sm:gap-4">
            <GratitudeSeal size="lg" />
            <div data-gsap="gratitude-item" class="space-y-1.5">
              <StatusBadge status="processing" />
              <p class="font-mono text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                Receipt Received
              </p>
            </div>
          </div>

          <button
            ref="closeButtonRef"
            type="button"
            aria-label="Close thank-you dialog"
            class="glass-pill inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('close')"
          >
            <XMarkIcon class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <!-- Personalized Headline -->
        <h2
          id="thank-you-modal-title"
          data-gsap="gratitude-item"
          class="mt-5 text-2xl leading-[1.12] font-semibold tracking-[-0.03em] text-foreground sm:mt-6 sm:text-3xl"
        >
          {{ greetingHeadline }}
        </h2>

        <!-- Personalized "With Gratitude" Appreciation Note -->
        <div
          id="thank-you-modal-message"
          data-gsap="gratitude-item"
          class="mt-4 rounded-2xl border border-brand-gold/30 bg-surface-subtle/80 p-4 sm:p-5"
        >
          <div class="border-l-2 border-brand-gold pl-3.5">
            <p class="text-sm leading-relaxed text-foreground">
              <template v-if="payload.categoryName">
                Your thoughtful support toward my
                <strong class="font-semibold">{{ payload.categoryName }}</strong>
                brings me one meaningful step closer to graduation day. Every bit of kindness makes a real difference, and I am truly thankful for your encouragement.
              </template>
              <template v-else>
                Your thoughtful gift brings me one meaningful step closer to graduation day. Every bit of kindness makes a real difference, and I am truly thankful for your encouragement and support.
              </template>
            </p>
            <p class="mt-3 text-xs font-medium text-muted-foreground">
              <span class="italic">With gratitude,</span>
              <span class="mt-0.5 block text-sm font-semibold text-foreground not-italic">
                {{ ownerSignature }}
              </span>
            </p>
          </div>
        </div>

        <!-- Confirmation Reference Code & Transfer Snapshot -->
        <div
          data-gsap="gratitude-item"
          class="mt-4 rounded-[22px] bg-overtake-teal p-4 text-on-primary sm:mt-5 sm:p-5"
        >
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="font-mono text-[11px] font-semibold tracking-wider text-overtake-lime uppercase">
                Your Tracking Code
              </p>
              <p class="mt-1 font-mono text-xl font-bold tracking-wide text-on-primary sm:text-2xl">
                {{ payload.referenceCode }}
              </p>
            </div>
            <button
              type="button"
              aria-label="Copy confirmation reference code"
              class="inline-flex min-h-11 items-center gap-1.5 rounded-full px-4 text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
              :class="
                copied
                  ? 'bg-overtake-lime text-ink-dark'
                  : 'bg-card text-ink-dark hover:bg-overtake-lime'
              "
              @click="copyReferenceCode"
            >
              <ClipboardDocumentCheckIcon v-if="copied" class="h-4 w-4" aria-hidden="true" />
              <ClipboardDocumentIcon v-else class="h-4 w-4" aria-hidden="true" />
              <span>{{ copied ? 'Copied' : 'Copy Code' }}</span>
            </button>
          </div>

          <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-on-primary/14 pt-3 text-xs sm:mt-4 sm:pt-3.5">
            <span class="inline-flex items-center gap-2">
              <PaymentBrandBadge :brand="brandKey" size="sm" surface="dark" />
              <span :class="hideDuplicateChannelLabel ? 'sr-only' : 'font-semibold text-on-primary'">
                {{ payload.channelName }}
              </span>
            </span>
            <span class="font-mono font-semibold text-overtake-lime tabular-nums">
              {{ formatPhp(payload.submittedAmount) }}
            </span>
            <span v-if="payload.transactionDate" class="text-dark-muted">
              Sent: {{ formatManilaDate(payload.transactionDate) }}
            </span>
          </div>

          <span class="sr-only" aria-live="polite">
            {{ copied ? 'Tracking code copied to clipboard.' : '' }}
          </span>
        </div>

        <!-- Honest Verification Expectation Note -->
        <p data-gsap="gratitude-item" class="mt-4 text-xs leading-relaxed text-muted-foreground sm:text-sm">
          Your receipt is kept strictly private and starts as
          <strong class="text-foreground">Awaiting Verification</strong>. Once I check my account and confirm it, your gift will be added to the public total.
          <template v-if="payload.hasEmail">
            I'll also send an update to your email once confirmed.
          </template>
        </p>

        <!-- Primary & Secondary Actions -->
        <div
          data-gsap="gratitude-item"
          class="mt-5 flex flex-col gap-2.5 border-t border-border/80 pt-4 sm:mt-6 sm:flex-row sm:items-center sm:justify-between sm:pt-5"
        >
          <button
            type="button"
            class="btn-overtake-dark group inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-full py-1.5 pr-1.5 pl-5 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:w-auto"
            @click="emit('return-home')"
          >
            <span>Back to Home</span>
            <span
              class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-card text-ink-dark transition-colors group-hover:bg-overtake-lime"
              aria-hidden="true"
            >
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </button>

          <button
            type="button"
            class="btn-overtake-outline inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:w-auto"
            @click="emit('view-summary')"
          >
            <DocumentTextIcon class="h-4 w-4" aria-hidden="true" />
            <span>See Receipt Summary</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
