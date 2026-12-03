<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import gsap from 'gsap'
import {
  CalendarDaysIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline'
import { prefersReducedMotion } from '@/composables/useGsapMotion'

interface CalendarCell {
  iso: string
  day: number
  inCurrentMonth: boolean
  isToday: boolean
  isSelected: boolean
}

const props = withDefaults(
  defineProps<{
    modelValue: string
    id?: string
    placeholder?: string
    ariaLabel?: string
    disabled?: boolean
    clearable?: boolean
  }>(),
  {
    id: undefined,
    placeholder: 'Select date…',
    ariaLabel: undefined,
    disabled: false,
    clearable: true,
  },
)

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: [value: string]
}>()

const MONTHS = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
] as const

const SHORT_MONTHS = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'May',
  'Jun',
  'Jul',
  'Aug',
  'Sep',
  'Oct',
  'Nov',
  'Dec',
] as const

const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as const

const open = ref(false)
const pickerMode = ref<'days' | 'months'>('days')
const containerRef = ref<HTMLElement | null>(null)
const triggerRef = ref<HTMLButtonElement | null>(null)
const popoverRef = ref<HTMLDivElement | null>(null)
const popoverStyle = ref<Record<string, string>>({})

function updatePopoverPosition(): void {
  const trigger = triggerRef.value
  if (!trigger || typeof window === 'undefined') return
  const rect = trigger.getBoundingClientRect()
  const popWidth = Math.min(304, window.innerWidth - 16)
  const popHeight = popoverRef.value?.offsetHeight || 348
  const spaceBelow = window.innerHeight - rect.bottom
  const openAbove = spaceBelow < popHeight + 12 && rect.top > spaceBelow

  const left = Math.max(8, Math.min(rect.left, window.innerWidth - popWidth - 8))
  const top = openAbove
    ? Math.max(8, rect.top - popHeight - 8)
    : Math.min(window.innerHeight - popHeight - 8, rect.bottom + 8)

  popoverStyle.value = {
    position: 'fixed',
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
    width: `${Math.round(popWidth)}px`,
  }
}

const uid = `date-${Math.random().toString(36).slice(2, 9)}`
const dialogId = computed(() => `${props.id || uid}-calendar`)

function pad2(n: number): string {
  return String(n).padStart(2, '0')
}

function toIsoDate(year: number, monthIndex: number, day: number): string {
  return `${year}-${pad2(monthIndex + 1)}-${pad2(day)}`
}

function parseIsoDate(iso: string): { year: number; monthIndex: number; day: number } | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.trim())
  if (!match) return null
  const year = Number(match[1])
  const monthIndex = Number(match[2]) - 1
  const day = Number(match[3])
  const probe = new Date(year, monthIndex, day)
  if (
    probe.getFullYear() !== year ||
    probe.getMonth() !== monthIndex ||
    probe.getDate() !== day
  ) {
    return null
  }
  return { year, monthIndex, day }
}

function getTodayParts(): { year: number; monthIndex: number; day: number; iso: string } {
  const now = new Date()
  const year = now.getFullYear()
  const monthIndex = now.getMonth()
  const day = now.getDate()
  return { year, monthIndex, day, iso: toIsoDate(year, monthIndex, day) }
}

const initialParts = parseIsoDate(props.modelValue) ?? getTodayParts()
const viewYear = ref(initialParts.year)
const viewMonth = ref(initialParts.monthIndex)
const focusedIso = ref(props.modelValue || getTodayParts().iso)

const formattedDisplay = computed(() => {
  const parsed = parseIsoDate(props.modelValue)
  if (!parsed) return ''
  return `${SHORT_MONTHS[parsed.monthIndex]} ${parsed.day}, ${parsed.year}`
})

const calendarCells = computed<CalendarCell[]>(() => {
  const todayIso = getTodayParts().iso
  const firstDayOfWeek = new Date(viewYear.value, viewMonth.value, 1).getDay()
  const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate()
  const prevMonthDate = new Date(viewYear.value, viewMonth.value, 0)
  const prevMonthDays = prevMonthDate.getDate()
  const prevYear = prevMonthDate.getFullYear()
  const prevMonth = prevMonthDate.getMonth()

  const nextMonthDate = new Date(viewYear.value, viewMonth.value + 1, 1)
  const nextYear = nextMonthDate.getFullYear()
  const nextMonth = nextMonthDate.getMonth()

  const cells: CalendarCell[] = []

  for (let i = firstDayOfWeek - 1; i >= 0; i -= 1) {
    const day = prevMonthDays - i
    const iso = toIsoDate(prevYear, prevMonth, day)
    cells.push({
      iso,
      day,
      inCurrentMonth: false,
      isToday: iso === todayIso,
      isSelected: iso === props.modelValue,
    })
  }

  for (let day = 1; day <= daysInMonth; day += 1) {
    const iso = toIsoDate(viewYear.value, viewMonth.value, day)
    cells.push({
      iso,
      day,
      inCurrentMonth: true,
      isToday: iso === todayIso,
      isSelected: iso === props.modelValue,
    })
  }

  const remaining = cells.length % 7 === 0 ? 0 : 7 - (cells.length % 7)
  for (let day = 1; day <= remaining; day += 1) {
    const iso = toIsoDate(nextYear, nextMonth, day)
    cells.push({
      iso,
      day,
      inCurrentMonth: false,
      isToday: iso === todayIso,
      isSelected: iso === props.modelValue,
    })
  }

  return cells
})

function syncViewToIso(iso: string): void {
  const parsed = parseIsoDate(iso) ?? getTodayParts()
  viewYear.value = parsed.year
  viewMonth.value = parsed.monthIndex
  focusedIso.value = toIsoDate(parsed.year, parsed.monthIndex, parsed.day)
}

function openCalendar(): void {
  if (props.disabled) return
  syncViewToIso(props.modelValue || getTodayParts().iso)
  pickerMode.value = 'days'
  open.value = true
}

function closeCalendar(returnFocus = false): void {
  open.value = false
  pickerMode.value = 'days'
  if (returnFocus) {
    triggerRef.value?.focus()
  }
}

function toggleCalendar(): void {
  if (open.value) closeCalendar(false)
  else openCalendar()
}

function selectDate(iso: string): void {
  emit('update:modelValue', iso)
  emit('change', iso)
  closeCalendar(true)
}

function selectToday(): void {
  selectDate(getTodayParts().iso)
}

function clearDate(): void {
  emit('update:modelValue', '')
  emit('change', '')
  closeCalendar(true)
}

function shiftMonth(delta: number): void {
  const shifted = new Date(viewYear.value, viewMonth.value + delta, 1)
  viewYear.value = shifted.getFullYear()
  viewMonth.value = shifted.getMonth()
}

function selectMonth(monthIndex: number): void {
  viewMonth.value = monthIndex
  pickerMode.value = 'days'
}

async function moveFocusByDays(deltaDays: number): Promise<void> {
  const parsed = parseIsoDate(focusedIso.value) ?? getTodayParts()
  const target = new Date(parsed.year, parsed.monthIndex, parsed.day + deltaDays)
  const nextIso = toIsoDate(target.getFullYear(), target.getMonth(), target.getDate())
  viewYear.value = target.getFullYear()
  viewMonth.value = target.getMonth()
  focusedIso.value = nextIso

  await nextTick()
  const btn = popoverRef.value?.querySelector<HTMLButtonElement>(`[data-iso="${nextIso}"]`)
  btn?.focus()
}

function handleTriggerKeydown(event: KeyboardEvent): void {
  if (props.disabled) return
  if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
    event.preventDefault()
    if (!open.value) openCalendar()
  } else if (event.key === 'Escape' && open.value) {
    event.preventDefault()
    closeCalendar(true)
  }
}

function handleDayKeydown(event: KeyboardEvent, iso: string): void {
  switch (event.key) {
    case 'ArrowRight':
      event.preventDefault()
      void moveFocusByDays(1)
      break
    case 'ArrowLeft':
      event.preventDefault()
      void moveFocusByDays(-1)
      break
    case 'ArrowDown':
      event.preventDefault()
      void moveFocusByDays(7)
      break
    case 'ArrowUp':
      event.preventDefault()
      void moveFocusByDays(-7)
      break
    case 'PageDown':
      event.preventDefault()
      shiftMonth(1)
      break
    case 'PageUp':
      event.preventDefault()
      shiftMonth(-1)
      break
    case 'Enter':
    case ' ':
      event.preventDefault()
      selectDate(iso)
      break
    case 'Escape':
      event.preventDefault()
      closeCalendar(true)
      break
  }
}

function handleOutsidePointerDown(event: PointerEvent): void {
  if (!open.value) return
  const target = event.target as Node | null
  const insideContainer = Boolean(containerRef.value && target && containerRef.value.contains(target))
  const insidePopover = Boolean(popoverRef.value && target && popoverRef.value.contains(target))
  if (!insideContainer && !insidePopover) {
    closeCalendar(false)
  }
}

watch(open, async (isOpen) => {
  if (!isOpen) {
    window.removeEventListener('scroll', updatePopoverPosition, true)
    window.removeEventListener('resize', updatePopoverPosition)
    return
  }
  updatePopoverPosition()
  window.addEventListener('scroll', updatePopoverPosition, true)
  window.addEventListener('resize', updatePopoverPosition)
  await nextTick()
  updatePopoverPosition()
  const pop = popoverRef.value
  if (pop && !prefersReducedMotion()) {
    gsap.fromTo(
      pop,
      { opacity: 0, y: -6, scale: 0.985 },
      { opacity: 1, y: 0, scale: 1, duration: 0.18, ease: 'power2.out', clearProps: 'transform,opacity' },
    )
  }
})

onMounted(() => {
  document.addEventListener('pointerdown', handleOutsidePointerDown)
})

onUnmounted(() => {
  document.removeEventListener('pointerdown', handleOutsidePointerDown)
  window.removeEventListener('scroll', updatePopoverPosition, true)
  window.removeEventListener('resize', updatePopoverPosition)
})
</script>

<template>
  <div ref="containerRef" class="relative w-full">
    <div class="relative flex items-center">
      <button
        :id="id"
        ref="triggerRef"
        type="button"
        aria-haspopup="dialog"
        :aria-expanded="open"
        :aria-controls="dialogId"
        :aria-label="ariaLabel"
        :disabled="disabled"
        class="glass-input flex min-h-11 w-full items-center justify-between gap-2 rounded-xl px-3.5 text-left text-sm transition-all hover:border-ink-dark/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
        :class="[
          open ? 'border-ink-dark/50 bg-card ring-2 ring-ring/15' : '',
          clearable && modelValue ? 'pr-19' : 'pr-11',
        ]"
        @click="toggleCalendar"
        @keydown="handleTriggerKeydown"
      >
        <span
          class="truncate tabular-nums"
          :class="formattedDisplay ? 'font-medium text-foreground' : 'text-muted-foreground'"
        >
          {{ formattedDisplay || placeholder }}
        </span>
      </button>

      <!-- Optional Clear Button -->
      <button
        v-if="clearable && modelValue && !disabled"
        type="button"
        aria-label="Clear selected date"
        class="absolute right-10 inline-flex h-7 w-7 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-surface-subtle hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        @click.stop="clearDate"
      >
        <XMarkIcon class="h-4 w-4" aria-hidden="true" />
      </button>

      <!-- Calendar Icon Pill -->
      <span
        class="pointer-events-none absolute right-2.5 flex h-7 w-7 items-center justify-center rounded-full bg-surface-subtle text-muted-foreground transition-colors"
        :class="open ? 'bg-luminous-gold text-ink-dark' : ''"
        aria-hidden="true"
      >
        <CalendarDaysIcon class="h-4 w-4" />
      </span>
    </div>

    <!-- Custom Frosted Bento Calendar Popover (Teleported above card stacking contexts) -->
    <Teleport to="body">
      <div
        v-if="open"
        :id="dialogId"
        ref="popoverRef"
        role="dialog"
        aria-modal="false"
        :aria-label="ariaLabel ? `${ariaLabel} calendar` : 'Choose date'"
        :style="popoverStyle"
        class="glass-elevated z-50 rounded-[22px] p-4"
        @keydown.esc.stop="closeCalendar(true)"
      >
      <!-- Header: Month/Year Navigation -->
      <div class="flex items-center justify-between gap-2 pb-3">
        <button
          type="button"
          :aria-label="pickerMode === 'months' ? 'Previous year' : 'Previous month'"
          class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @click="pickerMode === 'months' ? (viewYear -= 1) : shiftMonth(-1)"
        >
          <ChevronLeftIcon class="h-4 w-4" aria-hidden="true" />
        </button>

        <button
          type="button"
          class="inline-flex min-h-9 items-center rounded-full px-3.5 font-editorial text-lg font-medium text-foreground transition-colors hover:bg-surface-subtle focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          :aria-label="
            pickerMode === 'days'
              ? 'Switch to month picker'
              : 'Back to calendar days'
          "
          @click="pickerMode = pickerMode === 'days' ? 'months' : 'days'"
        >
          {{ pickerMode === 'months' ? viewYear : `${MONTHS[viewMonth]} ${viewYear}` }}
        </button>

        <button
          type="button"
          :aria-label="pickerMode === 'months' ? 'Next year' : 'Next month'"
          class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @click="pickerMode === 'months' ? (viewYear += 1) : shiftMonth(1)"
        >
          <ChevronRightIcon class="h-4 w-4" aria-hidden="true" />
        </button>
      </div>

      <!-- Month Quick-Jump Grid -->
      <div v-if="pickerMode === 'months'" class="grid grid-cols-3 gap-1.5 py-1">
        <button
          v-for="(label, mIdx) in SHORT_MONTHS"
          :key="label"
          type="button"
          class="min-h-10 rounded-xl text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          :class="
            mIdx === viewMonth
              ? 'bg-ink-dark text-luminous-gold'
              : 'bg-surface-subtle/60 text-foreground hover:bg-luminous-gold/45'
          "
          @click="selectMonth(mIdx)"
        >
          {{ label }}
        </button>
      </div>

      <!-- Days Grid -->
      <template v-else>
        <div class="grid grid-cols-7 gap-1 pb-1.5 text-center">
          <span
            v-for="dayName in WEEKDAYS"
            :key="dayName"
            class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
          >
            {{ dayName }}
          </span>
        </div>

        <div class="grid grid-cols-7 gap-1" role="grid">
          <button
            v-for="cell in calendarCells"
            :key="cell.iso"
            type="button"
            :data-iso="cell.iso"
            :aria-label="`${MONTHS[Number(cell.iso.slice(5, 7)) - 1]} ${cell.day}, ${cell.iso.slice(0, 4)}`"
            :aria-pressed="cell.isSelected"
            class="relative flex h-9 w-9 items-center justify-center rounded-xl font-mono text-xs tabular-nums transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="[
              cell.isSelected
                ? 'bg-ink-dark font-bold text-luminous-gold shadow-xs'
                : cell.isToday
                  ? 'bg-luminous-gold/45 font-bold text-ink-dark ring-1 ring-accent/40 hover:bg-luminous-gold/70'
                  : cell.inCurrentMonth
                    ? 'font-medium text-foreground hover:bg-surface-subtle'
                    : 'text-muted-foreground/55 hover:bg-surface-subtle/60 hover:text-muted-foreground',
            ]"
            @click="selectDate(cell.iso)"
            @keydown="handleDayKeydown($event, cell.iso)"
          >
            <span>{{ cell.day }}</span>
            <span
              v-if="cell.isToday && !cell.isSelected"
              class="absolute bottom-1 h-1 w-1 rounded-full bg-accent"
              aria-hidden="true"
            />
          </button>
        </div>
      </template>

      <!-- Footer Shortcuts -->
      <div class="mt-3 flex items-center justify-between gap-2 border-t border-border/70 pt-3">
        <button
          type="button"
          class="inline-flex min-h-9 items-center rounded-full bg-luminous-gold px-3.5 text-xs font-bold text-ink-dark transition-colors hover:bg-luminous-gold-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @click="selectToday"
        >
          Today
        </button>

        <button
          v-if="clearable && modelValue"
          type="button"
          class="inline-flex min-h-9 items-center rounded-full px-3 text-xs font-bold text-muted-foreground transition-colors hover:bg-surface-subtle hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          @click="clearDate"
        >
          Clear
        </button>
      </div>
      </div>
    </Teleport>
  </div>
</template>
