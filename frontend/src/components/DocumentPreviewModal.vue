<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import {
  ArrowDownTrayIcon,
  ArrowUpRightIcon,
  ExclamationCircleIcon,
  MagnifyingGlassMinusIcon,
  MagnifyingGlassPlusIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'

export interface DocumentMetaBadge {
  label?: string
  value: string
  tone?: 'default' | 'verified'
}

const props = withDefaults(
  defineProps<{
    open: boolean
    src: string
    mimeType?: string | null
    eyebrow: string
    title: string
    dialogLabel: string
    closeLabel?: string
    metaBadges?: DocumentMetaBadge[]
    actionMode?: 'open' | 'download'
    actionUrl?: string
    actionLabel?: string
  }>(),
  {
    mimeType: null,
    closeLabel: 'Close document preview',
    metaBadges: () => [],
    actionMode: 'open',
    actionUrl: undefined,
    actionLabel: undefined,
  },
)

const emit = defineEmits<{
  close: []
}>()

const dialogRef = ref<HTMLElement | null>(null)
const closeButtonRef = ref<HTMLButtonElement | null>(null)
const imgRef = ref<HTMLImageElement | null>(null)
const zoomed = ref(false)
const imageLoading = ref(true)
const imageFailed = ref(false)

let previousFocus: HTMLElement | null = null
let previousBodyOverflow: string | null = null

const isPdf = computed(() => props.mimeType === 'application/pdf')
const resolvedActionUrl = computed(() => props.actionUrl || props.src)
const resolvedActionLabel = computed(
  () => props.actionLabel || (props.actionMode === 'download' ? 'Download' : 'Open Full'),
)

function restoreBodyScroll(): void {
  if (typeof document === 'undefined' || previousBodyOverflow === null) return
  document.body.style.overflow = previousBodyOverflow
  previousBodyOverflow = null
}

function getFocusableElements(): HTMLElement[] {
  if (!dialogRef.value) return []
  const selector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
  ].join(', ')

  return Array.from(dialogRef.value.querySelectorAll<HTMLElement>(selector)).filter(
    (el) => !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true',
  )
}

function handleKeydown(event: KeyboardEvent): void {
  if (!props.open) return

  if (event.key === 'Escape') {
    event.preventDefault()
    emit('close')
    return
  }

  if (event.key !== 'Tab') return

  const focusables = getFocusableElements()
  if (focusables.length === 0) return

  const first = focusables[0]
  const last = focusables[focusables.length - 1]
  const active = document.activeElement as HTMLElement | null

  if (event.shiftKey) {
    if (!active || active === first || !dialogRef.value?.contains(active)) {
      event.preventDefault()
      last.focus()
    }
  } else if (!active || active === last || !dialogRef.value?.contains(active)) {
    event.preventDefault()
    first.focus()
  }
}

watch(
  () => [props.open, props.src] as const,
  async ([isOpen, nextSrc], prev) => {
    const wasOpen = prev?.[0] ?? false
    const prevSrc = prev?.[1]

    if (nextSrc !== prevSrc || (isOpen && !wasOpen)) {
      zoomed.value = false
      imageFailed.value = false
      imageLoading.value = !isPdf.value
    }

    if (typeof window === 'undefined' || typeof document === 'undefined') return

    if (isOpen && !wasOpen) {
      previousFocus = document.activeElement as HTMLElement | null
      previousBodyOverflow = document.body.style.overflow
      document.body.style.overflow = 'hidden'
      window.addEventListener('keydown', handleKeydown)
      await nextTick()
      if (imgRef.value?.complete && imgRef.value.naturalWidth > 0) {
        imageLoading.value = false
      }
      closeButtonRef.value?.focus()
    } else if (!isOpen && wasOpen) {
      window.removeEventListener('keydown', handleKeydown)
      restoreBodyScroll()
      previousFocus?.focus?.()
      previousFocus = null
    }
  },
  { immediate: true },
)

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', handleKeydown)
  }
  restoreBodyScroll()
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open && src"
      class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-5"
      role="dialog"
      aria-modal="true"
      :aria-label="dialogLabel"
    >
      <div
        class="glass-scrim fixed inset-0"
        aria-hidden="true"
        @click="emit('close')"
      />

      <div
        ref="dialogRef"
        class="relative z-10 flex h-[90dvh] max-h-[90dvh] w-full max-w-3xl flex-col overflow-hidden overscroll-contain rounded-t-[26px] border-t border-border bg-card shadow-2xl sm:h-auto sm:max-h-[90dvh] sm:rounded-[26px] sm:border"
      >
        <!-- Mobile Sheet Grabber -->
        <div
          class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-border sm:hidden"
          aria-hidden="true"
        />

        <!-- Compact Header: Full-width title + single close action (zero crowding) -->
        <header class="shrink-0 border-b border-border px-4 pt-2.5 pb-3 sm:px-6 sm:pt-4 sm:pb-4">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
              <p class="truncate text-[11px] font-bold tracking-wider text-accent uppercase">
                {{ eyebrow }}
              </p>
              <h3 class="mt-0.5 line-clamp-2 text-base leading-snug font-semibold text-foreground sm:truncate sm:text-lg">
                {{ title }}
              </h3>
            </div>

            <button
              ref="closeButtonRef"
              type="button"
              :aria-label="closeLabel"
              class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              @click="emit('close')"
            >
              <XMarkIcon class="h-5 w-5" aria-hidden="true" />
            </button>
          </div>

          <!-- Atomic Non-Breaking Metadata Chips -->
          <div
            v-if="metaBadges.length > 0"
            class="mt-2.5 flex flex-wrap items-center gap-1.5"
          >
            <span
              v-for="(badge, idx) in metaBadges"
              :key="idx"
              class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-mono text-[11px] leading-none font-medium whitespace-nowrap tabular-nums"
              :class="
                badge.tone === 'verified'
                  ? 'bg-status-verified-bg text-status-verified-fg'
                  : 'bg-surface-subtle text-foreground'
              "
            >
              <span v-if="badge.label" class="opacity-75">{{ badge.label }}</span>
              <span class="font-semibold">{{ badge.value }}</span>
            </span>
          </div>
        </header>

        <!-- Responsive Document Stage: Fit-to-viewport by default, scrollable zoom on demand -->
        <div
          class="min-h-0 flex-1 overflow-auto overscroll-contain bg-surface-subtle p-3 sm:p-5"
        >
          <iframe
            v-if="isPdf"
            :src="src"
            :title="`Supporting PDF for ${title}`"
            class="h-full min-h-[54dvh] w-full rounded-2xl border border-border bg-card sm:min-h-[64dvh]"
          />

          <div
            v-else-if="imageFailed"
            role="alert"
            class="flex h-full min-h-[240px] flex-col items-center justify-center gap-2 rounded-2xl border border-border bg-card p-6 text-center"
          >
            <ExclamationCircleIcon class="h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <p class="text-sm font-semibold text-foreground">
              Unable to preview this image inline
            </p>
            <p class="max-w-xs text-xs text-muted-foreground">
              Tap {{ resolvedActionLabel }} below to view the document directly.
            </p>
          </div>

          <div
            v-else
            class="relative w-full"
            :class="
              zoomed
                ? 'flex min-h-full items-start justify-start sm:justify-center'
                : 'flex h-full min-h-full items-center justify-center'
            "
          >
            <div
              v-if="imageLoading"
              aria-hidden="true"
              class="pointer-events-none absolute inset-0 flex items-center justify-center"
            >
              <div class="h-48 w-full max-w-xs animate-pulse rounded-2xl bg-muted/70" />
            </div>

            <img
              ref="imgRef"
              :src="src"
              :alt="`Supporting document for ${title}`"
              class="rounded-2xl border border-border bg-card shadow-xs transition-opacity duration-200"
              :class="[
                imageLoading ? 'opacity-0' : 'opacity-100',
                zoomed
                  ? 'h-auto w-[145%] max-w-none cursor-zoom-out sm:w-auto sm:max-w-none'
                  : 'h-auto max-h-full w-auto max-w-full cursor-zoom-in object-contain sm:max-h-[64dvh]',
              ]"
              @click="zoomed = !zoomed"
              @load="imageLoading = false"
              @error="
                () => {
                  imageLoading = false
                  imageFailed = true
                }
              "
            />
          </div>
        </div>

        <!-- Dedicated Thumb-Zone Footer Bar with Safe-Area Clearance -->
        <footer class="flex shrink-0 items-center justify-between gap-2.5 border-t border-border bg-card px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:px-6 sm:py-3.5">
          <button
            v-if="!isPdf && !imageFailed"
            type="button"
            :aria-pressed="zoomed"
            class="btn-overtake-outline inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-4 text-xs font-semibold text-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="zoomed = !zoomed"
          >
            <MagnifyingGlassMinusIcon v-if="zoomed" class="h-4 w-4" aria-hidden="true" />
            <MagnifyingGlassPlusIcon v-else class="h-4 w-4" aria-hidden="true" />
            <span>{{ zoomed ? 'Fit View' : 'Zoom In' }}</span>
          </button>
          <p v-else class="text-xs text-muted-foreground">
            {{ isPdf ? 'PDF document preview' : 'Document preview' }}
          </p>

          <a
            :href="resolvedActionUrl"
            :target="actionMode === 'open' ? '_blank' : undefined"
            :rel="actionMode === 'open' ? 'noopener noreferrer' : undefined"
            class="btn-overtake-dark inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full px-4.5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            <ArrowDownTrayIcon
              v-if="actionMode === 'download'"
              class="h-4 w-4 text-overtake-lime"
              aria-hidden="true"
            />
            <span>{{ resolvedActionLabel }}</span>
            <ArrowUpRightIcon
              v-if="actionMode === 'open'"
              class="h-3.5 w-3.5 text-overtake-lime"
              aria-hidden="true"
            />
          </a>
        </footer>
      </div>
    </div>
  </Teleport>
</template>
