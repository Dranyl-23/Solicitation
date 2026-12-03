<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { ArrowRightIcon, ChartBarIcon, ShieldCheckIcon } from '@heroicons/vue/24/outline'
import { animateNumericValue, animateProgressRing } from '@/composables/useGsapMotion'
import { clampProgressPercent, formatPhp } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    totalRaised: string | number
    goalAmount: string | number
    remainingGoal: string | number
    progressPercent: number
    verifiedCount: number
    variant?: 'hero-glass' | 'bento-ring' | 'default'
  }>(),
  {
    variant: 'default',
  },
)

const safePercent = computed(() => clampProgressPercent(props.progressPercent))
const ringRadius = computed(() => (props.variant === 'bento-ring' ? 44 : 54))
const ringCircumference = computed(() => 2 * Math.PI * ringRadius.value)
const ringCircleRef = ref<SVGCircleElement | null>(null)
const displayRaised = ref<number>(Number(props.totalRaised) || 0)

let ringTween: { kill: () => void } | null = null
let numberTween: { kill: () => void } | null = null

function syncAnimations(): void {
  const numericTarget = Number(props.totalRaised)
  const validTarget = Number.isFinite(numericTarget) ? numericTarget : 0

  numberTween?.kill()
  numberTween = animateNumericValue(displayRaised.value, validTarget, (val) => {
    displayRaised.value = val
  })

  if (props.variant === 'hero-glass' || props.variant === 'bento-ring') {
    ringTween?.kill()
    ringTween = animateProgressRing(ringCircleRef.value, ringCircumference.value, safePercent.value)
  }
}

onMounted(() => {
  if (ringCircleRef.value) {
    ringCircleRef.value.style.strokeDasharray = String(ringCircumference.value)
    ringCircleRef.value.style.strokeDashoffset = String(ringCircumference.value)
  }
  syncAnimations()
})

watch(
  () => [props.totalRaised, props.progressPercent, props.variant],
  () => {
    syncAnimations()
  },
)

onUnmounted(() => {
  ringTween?.kill()
  numberTween?.kill()
})

const milestones = [25, 50, 75]
</script>

<template>
  <!-- Compact Light Bento Ring Card (3-Card Dashboard Strip) -->
  <div
    v-if="variant === 'bento-ring'"
    class="bento-card flex h-full flex-col justify-between rounded-[24px] p-6"
  >
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-luminous-gold text-ink-dark">
          <ChartBarIcon class="h-4 w-4" aria-hidden="true" />
        </span>
        <h3 class="font-sans text-sm font-bold text-foreground">Donation Progress</h3>
      </div>
      <span class="rounded-full bg-surface-subtle px-2.5 py-0.5 font-mono text-[11px] font-bold text-muted-foreground tabular-nums">
        {{ verifiedCount }} verified
      </span>
    </div>

    <div class="my-5 flex items-center gap-5">
      <div
        class="relative flex h-28 w-28 shrink-0 items-center justify-center"
        role="progressbar"
        :aria-valuenow="safePercent"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Verified fundraising progress"
      >
        <svg class="h-full w-full -rotate-90" viewBox="0 0 108 108" aria-hidden="true">
          <circle
            cx="54"
            cy="54"
            :r="ringRadius"
            fill="none"
            stroke="currentColor"
            class="text-muted"
            stroke-width="10"
          />
          <circle
            ref="ringCircleRef"
            cx="54"
            cy="54"
            :r="ringRadius"
            fill="none"
            stroke="currentColor"
            class="text-brand-gold"
            stroke-width="10"
            stroke-linecap="round"
            :stroke-dasharray="ringCircumference"
            :stroke-dashoffset="ringCircumference - (safePercent / 100) * ringCircumference"
          />
        </svg>
        <span class="absolute font-mono text-2xl font-bold text-foreground tabular-nums">
          {{ safePercent }}%
        </span>
      </div>

      <dl class="min-w-0 flex-1 space-y-2.5">
        <div>
          <dt class="text-xs font-medium text-muted-foreground">Goal Amount</dt>
          <dd class="mt-0.5 truncate font-mono text-lg font-bold text-foreground tabular-nums">
            {{ formatPhp(goalAmount) }}
          </dd>
        </div>
        <div>
          <dt class="text-xs font-medium text-muted-foreground">Verified Raised</dt>
          <dd class="mt-0.5 truncate font-mono text-lg font-bold text-status-verified-fg tabular-nums">
            {{ formatPhp(displayRaised) }}
          </dd>
        </div>
      </dl>
    </div>

    <div class="space-y-2.5">
      <div class="h-2 w-full overflow-hidden rounded-full bg-muted" aria-hidden="true">
        <div
          class="h-full rounded-full bg-ink-dark transition-[width] duration-700 ease-out"
          :style="{ width: `${safePercent}%` }"
        />
      </div>
      <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
        <ShieldCheckIcon class="h-4 w-4 shrink-0 text-status-verified-fg" aria-hidden="true" />
        <span>
          Remaining <strong class="font-mono font-medium text-foreground tabular-nums">{{ formatPhp(remainingGoal) }}</strong> · Verified gifts only
        </span>
      </p>
    </div>
  </div>

  <!-- Bobbin-Inspired Refractive Beveled Hero Glass Progress Card (Fallback when no portrait uploaded) -->
  <div
    v-else-if="variant === 'hero-glass'"
    class="glass-bevel rounded-[28px] p-7 text-on-primary sm:p-9"
  >
    <div class="flex flex-col items-center text-center">
      <div
        class="relative flex h-34 w-34 items-center justify-center"
        role="progressbar"
        :aria-valuenow="safePercent"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Verified fundraising progress"
      >
        <svg class="h-full w-full -rotate-90" viewBox="0 0 128 128" aria-hidden="true">
          <circle
            cx="64"
            cy="64"
            :r="ringRadius"
            fill="none"
            stroke="currentColor"
            class="text-on-primary/16"
            stroke-width="8"
          />
          <circle
            ref="ringCircleRef"
            cx="64"
            cy="64"
            :r="ringRadius"
            fill="none"
            stroke="currentColor"
            class="text-luminous-gold"
            stroke-width="8"
            stroke-linecap="round"
            :stroke-dasharray="ringCircumference"
            :stroke-dashoffset="ringCircumference - (safePercent / 100) * ringCircumference"
          />
        </svg>
        <div
          class="absolute flex h-21 w-21 flex-col items-center justify-center rounded-full bg-luminous-gold text-ink-dark shadow-md"
        >
          <span class="font-mono text-xl font-bold leading-none tabular-nums">
            {{ safePercent }}%
          </span>
          <span class="mt-0.5 text-[10px] font-bold tracking-wider uppercase opacity-80">
            Verified
          </span>
        </div>
      </div>

      <p class="eyebrow mt-5 text-luminous-gold">Verified Funds Raised</p>
      <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-on-primary tabular-nums sm:text-4xl">
        {{ formatPhp(displayRaised) }}
      </p>
      <p class="mt-1.5 text-sm text-dark-muted">
        of
        <strong class="font-mono font-medium text-on-primary tabular-nums">
          {{ formatPhp(goalAmount) }}
        </strong>
        graduation goal
      </p>

      <dl class="mt-6 grid w-full grid-cols-2 gap-3 text-left">
        <div class="rounded-2xl border border-on-primary/15 bg-ink-dark/45 px-4 py-3">
          <dt class="text-[11px] font-bold tracking-wider text-dark-subtle uppercase">
            Remaining
          </dt>
          <dd class="mt-1 font-mono text-sm font-medium text-on-primary tabular-nums sm:text-base">
            {{ formatPhp(remainingGoal) }}
          </dd>
        </div>
        <div class="rounded-2xl border border-on-primary/15 bg-ink-dark/45 px-4 py-3">
          <dt class="text-[11px] font-bold tracking-wider text-dark-subtle uppercase">
            Verified Gifts
          </dt>
          <dd class="mt-1 font-mono text-sm font-medium text-on-primary tabular-nums sm:text-base">
            {{ verifiedCount }}
            <span class="font-sans text-xs font-normal text-dark-muted">
              {{ verifiedCount === 1 ? 'gift' : 'gifts' }}
            </span>
          </dd>
        </div>
      </dl>

      <a
        href="#expenses"
        class="btn-bobbin-ghost-dark group mt-6 inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
      >
        <span>Inspect expense ledger</span>
        <ArrowRightIcon
          class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-1"
          aria-hidden="true"
        />
      </a>

      <p class="mt-4 flex items-center justify-center gap-1.5 text-xs text-dark-subtle">
        <ShieldCheckIcon class="h-4 w-4 shrink-0 text-luminous-gold" aria-hidden="true" />
        <span>Only owner-verified transfers count</span>
      </p>
    </div>
  </div>

  <!-- Crisp Bento Card Variant -->
  <div v-else class="bento-card overflow-hidden rounded-[24px] p-6 sm:p-7">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="eyebrow text-accent">Verified Funds Raised</p>
        <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-foreground tabular-nums sm:text-4xl">
          {{ formatPhp(displayRaised) }}
        </p>
      </div>
      <span
        class="inline-flex shrink-0 items-center rounded-full bg-luminous-gold px-3.5 py-1 font-mono text-xs font-bold text-ink-dark tabular-nums"
      >
        {{ safePercent }}%
      </span>
    </div>

    <p class="mt-1.5 text-sm text-muted-foreground">
      of
      <strong class="font-mono font-medium text-foreground tabular-nums">
        {{ formatPhp(goalAmount) }}
      </strong>
      graduation fundraising goal
    </p>

    <div class="mt-5">
      <div
        class="relative h-3.5 w-full overflow-hidden rounded-full bg-muted"
        role="progressbar"
        :aria-valuenow="safePercent"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Verified fundraising progress"
      >
        <div
          class="h-full rounded-full bg-ink-dark transition-[width] duration-700 ease-out"
          :style="{ width: `${safePercent}%` }"
        />
        <span
          v-for="tick in milestones"
          :key="tick"
          aria-hidden="true"
          class="pointer-events-none absolute top-0 bottom-0 w-px bg-card/80"
          :style="{ left: `${tick}%` }"
        />
      </div>
      <div class="mt-1.5 flex justify-between font-mono text-[11px] text-muted-foreground tabular-nums" aria-hidden="true">
        <span>0%</span>
        <span>50%</span>
        <span>100%</span>
      </div>
    </div>

    <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-border/70 pt-5">
      <div class="rounded-2xl bg-surface-subtle px-4 py-3">
        <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Remaining Goal
        </dt>
        <dd class="mt-1 font-mono text-sm font-medium text-foreground tabular-nums sm:text-base">
          {{ formatPhp(remainingGoal) }}
        </dd>
      </div>
      <div class="rounded-2xl bg-surface-subtle px-4 py-3">
        <dt class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
          Verified Gifts
        </dt>
        <dd class="mt-1 font-mono text-sm font-medium text-foreground tabular-nums sm:text-base">
          {{ verifiedCount }}
          <span class="font-sans text-xs font-normal text-muted-foreground">
            {{ verifiedCount === 1 ? 'contribution' : 'contributions' }}
          </span>
        </dd>
      </div>
    </dl>

    <p class="mt-4 flex items-center gap-2 text-xs text-muted-foreground">
      <ShieldCheckIcon class="h-4 w-4 shrink-0 text-status-verified-fg" aria-hidden="true" />
      <span>Only owner-verified transfers are counted toward this total.</span>
    </p>
  </div>
</template>
