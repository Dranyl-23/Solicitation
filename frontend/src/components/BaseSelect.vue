<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import gsap from 'gsap'
import { CheckIcon, ChevronDownIcon } from '@heroicons/vue/24/outline'
import { prefersReducedMotion } from '@/composables/useGsapMotion'

export interface SelectOption {
  value: string | number
  label: string
  description?: string
  disabled?: boolean
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number | null
    options: SelectOption[]
    id?: string
    placeholder?: string
    ariaLabel?: string
    disabled?: boolean
  }>(),
  {
    id: undefined,
    placeholder: 'Select an option',
    ariaLabel: undefined,
    disabled: false,
  },
)

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
  change: [value: string | number]
}>()

const open = ref(false)
const highlightedIndex = ref(-1)
const containerRef = ref<HTMLElement | null>(null)
const triggerRef = ref<HTMLButtonElement | null>(null)
const menuRef = ref<HTMLUListElement | null>(null)
const menuStyle = ref<Record<string, string>>({})

function updateMenuPosition(): void {
  const trigger = triggerRef.value
  if (!trigger || typeof window === 'undefined') return
  const rect = trigger.getBoundingClientRect()
  const menuHeight = Math.min(menuRef.value?.scrollHeight || 220, 256)
  const spaceBelow = window.innerHeight - rect.bottom
  const openAbove = spaceBelow < menuHeight + 12 && rect.top > spaceBelow
  const width = Math.max(rect.width, 160)
  const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8))
  const top = openAbove
    ? Math.max(8, rect.top - menuHeight - 8)
    : rect.bottom + 8

  menuStyle.value = {
    position: 'fixed',
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
    width: `${Math.round(width)}px`,
  }
}

const uid = `select-${Math.random().toString(36).slice(2, 9)}`
const listboxId = computed(() => `${props.id || uid}-listbox`)

const selectedOption = computed(
  () => props.options.find((opt) => opt.value === props.modelValue) ?? null,
)

function firstEnabledIndex(): number {
  return props.options.findIndex((opt) => !opt.disabled)
}

function findNextEnabled(start: number, delta: 1 | -1): number {
  const len = props.options.length
  if (len === 0) return -1
  let idx = start
  for (let step = 0; step < len; step += 1) {
    idx = (idx + delta + len) % len
    if (!props.options[idx]?.disabled) return idx
  }
  return -1
}

function openMenu(): void {
  if (props.disabled) return
  open.value = true
  const currentIdx = props.options.findIndex(
    (opt) => opt.value === props.modelValue && !opt.disabled,
  )
  highlightedIndex.value = currentIdx >= 0 ? currentIdx : firstEnabledIndex()
}

function closeMenu(returnFocus = false): void {
  open.value = false
  highlightedIndex.value = -1
  if (returnFocus) {
    triggerRef.value?.focus()
  }
}

function toggleMenu(): void {
  if (open.value) closeMenu(false)
  else openMenu()
}

function selectOption(option: SelectOption): void {
  if (option.disabled) return
  emit('update:modelValue', option.value)
  emit('change', option.value)
  closeMenu(true)
}

function handleTriggerKeydown(event: KeyboardEvent): void {
  if (props.disabled) return

  switch (event.key) {
    case 'ArrowDown':
      event.preventDefault()
      if (!open.value) {
        openMenu()
      } else {
        highlightedIndex.value = findNextEnabled(highlightedIndex.value, 1)
      }
      break
    case 'ArrowUp':
      event.preventDefault()
      if (!open.value) {
        openMenu()
      } else {
        highlightedIndex.value = findNextEnabled(
          highlightedIndex.value < 0 ? props.options.length : highlightedIndex.value,
          -1,
        )
      }
      break
    case 'Home':
      if (open.value) {
        event.preventDefault()
        highlightedIndex.value = firstEnabledIndex()
      }
      break
    case 'End':
      if (open.value) {
        event.preventDefault()
        for (let i = props.options.length - 1; i >= 0; i -= 1) {
          if (!props.options[i]?.disabled) {
            highlightedIndex.value = i
            break
          }
        }
      }
      break
    case 'Enter':
    case ' ':
      event.preventDefault()
      if (!open.value) {
        openMenu()
      } else if (highlightedIndex.value >= 0) {
        const chosen = props.options[highlightedIndex.value]
        if (chosen && !chosen.disabled) selectOption(chosen)
      }
      break
    case 'Escape':
      if (open.value) {
        event.preventDefault()
        closeMenu(true)
      }
      break
    case 'Tab':
      if (open.value) closeMenu(false)
      break
  }
}

function handleOutsidePointerDown(event: PointerEvent): void {
  if (!open.value) return
  const target = event.target as Node | null
  const insideContainer = Boolean(containerRef.value && target && containerRef.value.contains(target))
  const insideMenu = Boolean(menuRef.value && target && menuRef.value.contains(target))
  if (!insideContainer && !insideMenu) {
    closeMenu(false)
  }
}

watch(open, async (isOpen) => {
  if (!isOpen) {
    window.removeEventListener('scroll', updateMenuPosition, true)
    window.removeEventListener('resize', updateMenuPosition)
    return
  }
  updateMenuPosition()
  window.addEventListener('scroll', updateMenuPosition, true)
  window.addEventListener('resize', updateMenuPosition)
  await nextTick()
  updateMenuPosition()
  const menu = menuRef.value
  if (!menu || prefersReducedMotion()) return
  gsap.fromTo(
    menu,
    { opacity: 0, y: -6, scale: 0.985 },
    { opacity: 1, y: 0, scale: 1, duration: 0.18, ease: 'power2.out', clearProps: 'transform,opacity' },
  )
})

onMounted(() => {
  document.addEventListener('pointerdown', handleOutsidePointerDown)
})

onUnmounted(() => {
  document.removeEventListener('pointerdown', handleOutsidePointerDown)
  window.removeEventListener('scroll', updateMenuPosition, true)
  window.removeEventListener('resize', updateMenuPosition)
})
</script>

<template>
  <div ref="containerRef" class="relative w-full">
    <button
      :id="id"
      ref="triggerRef"
      type="button"
      role="combobox"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :aria-controls="listboxId"
      :aria-label="ariaLabel"
      :aria-activedescendant="
        open && highlightedIndex >= 0 ? `${listboxId}-opt-${highlightedIndex}` : undefined
      "
      :disabled="disabled"
      class="glass-input flex min-h-11 w-full items-center justify-between gap-3 rounded-xl px-3.5 text-left text-sm transition-all hover:border-ink-dark/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
      :class="open ? 'border-ink-dark/50 bg-card ring-2 ring-ring/15' : ''"
      @click="toggleMenu"
      @keydown="handleTriggerKeydown"
    >
      <span
        class="truncate"
        :class="selectedOption ? 'font-medium text-foreground' : 'text-muted-foreground'"
      >
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <span
        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-surface-subtle text-muted-foreground transition-colors"
        :class="open ? 'bg-luminous-gold text-ink-dark' : ''"
        aria-hidden="true"
      >
        <ChevronDownIcon
          class="h-4 w-4 transition-transform duration-200"
          :class="open ? 'rotate-180' : ''"
        />
      </span>
    </button>

    <Teleport to="body">
      <ul
        v-if="open"
        :id="listboxId"
        ref="menuRef"
        role="listbox"
        :aria-label="ariaLabel || placeholder"
        :style="menuStyle"
        class="glass-elevated z-50 max-h-64 overflow-y-auto rounded-[18px] p-1.5"
      >
      <li
        v-if="options.length === 0"
        class="px-3 py-2.5 text-center text-xs text-muted-foreground"
      >
        {{ placeholder }}
      </li>

      <li
        v-for="(option, index) in options"
        :id="`${listboxId}-opt-${index}`"
        :key="String(option.value)"
        role="option"
        :aria-selected="option.value === modelValue"
        :aria-disabled="option.disabled || undefined"
        class="flex min-h-10 cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2 text-sm transition-colors select-none"
        :class="[
          option.disabled ? 'cursor-not-allowed opacity-45' : '',
          option.value === modelValue
            ? 'bg-luminous-gold/35 font-bold text-foreground'
            : highlightedIndex === index
              ? 'bg-surface-subtle text-foreground'
              : 'text-foreground hover:bg-surface-subtle/80',
        ]"
        @mouseenter="!option.disabled && (highlightedIndex = index)"
        @mousedown.prevent
        @click="selectOption(option)"
      >
        <div class="min-w-0">
          <p class="truncate">{{ option.label }}</p>
          <p v-if="option.description" class="truncate text-xs font-normal text-muted-foreground">
            {{ option.description }}
          </p>
        </div>
        <span
          v-if="option.value === modelValue"
          class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-luminous-gold text-ink-dark"
          aria-hidden="true"
        >
          <CheckIcon class="h-3.5 w-3.5" />
        </span>
      </li>
      </ul>
    </Teleport>
  </div>
</template>
