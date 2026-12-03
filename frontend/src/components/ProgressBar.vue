<script setup lang="ts">
import { computed } from 'vue'
import { clampProgressPercent, formatPhp } from '@/utils/format'

const props = defineProps<{
  totalRaised: string | number
  goalAmount: string | number
  remainingGoal: string | number
  progressPercent: number
  verifiedCount: number
}>()

const safePercent = computed(() => clampProgressPercent(props.progressPercent))
</script>

<template>
  <div class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
      <div>
        <p class="text-xs font-bold tracking-wider text-accent uppercase">
          Verified Funds Raised
        </p>
        <p class="mt-1 font-mono text-3xl font-medium text-foreground tabular-nums">
          {{ formatPhp(totalRaised) }}
        </p>
      </div>
      <div class="text-left sm:text-right">
        <p class="text-sm text-muted-foreground">
          of
          <span class="font-mono font-medium text-foreground tabular-nums">
            {{ formatPhp(goalAmount) }}
          </span>
          goal
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
          {{ safePercent }}% reached · {{ verifiedCount }} verified
          {{ verifiedCount === 1 ? 'contribution' : 'contributions' }}
        </p>
      </div>
    </div>

    <div
      class="mt-4 h-3 w-full overflow-hidden rounded-full border border-border bg-muted"
      role="progressbar"
      :aria-valuenow="safePercent"
      aria-valuemin="0"
      aria-valuemax="100"
      aria-label="Verified fundraising progress"
    >
      <div
        class="h-full rounded-full bg-primary transition-[transform] duration-300 ease-out"
        :style="{ width: `${safePercent}%` }"
      />
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
      <span class="tabular-nums">
        Remaining goal: <strong class="font-mono text-foreground">{{ formatPhp(remainingGoal) }}</strong>
      </span>
      <span>Only owner-verified transfers are counted toward this total.</span>
    </div>
  </div>
</template>
