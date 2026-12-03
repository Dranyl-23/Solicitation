<script setup lang="ts">
import { computed } from 'vue'
import {
  CheckCircleIcon,
  ClockIcon,
  XCircleIcon,
  ArrowUturnLeftIcon,
  DocumentTextIcon,
} from '@heroicons/vue/24/outline'
import type { DonationStatus } from '@/types/domain'

const props = defineProps<{
  status: DonationStatus
}>()

const statusConfig: Record<
  DonationStatus,
  { label: string; classes: string; icon: typeof ClockIcon }
> = {
  pending: {
    label: 'Pending Proof',
    classes: 'bg-muted text-muted-foreground border-border',
    icon: DocumentTextIcon,
  },
  processing: {
    label: 'Awaiting Verification',
    classes:
      'bg-status-processing-bg text-status-processing-fg border-status-processing-fg/20',
    icon: ClockIcon,
  },
  verified: {
    label: 'Payment Verified',
    classes:
      'bg-status-verified-bg text-status-verified-fg border-status-verified-fg/20',
    icon: CheckCircleIcon,
  },
  rejected: {
    label: 'Submission Rejected',
    classes:
      'bg-status-rejected-bg text-status-rejected-fg border-status-rejected-fg/20',
    icon: XCircleIcon,
  },
  refunded: {
    label: 'Refunded',
    classes:
      'bg-status-refunded-bg text-status-refunded-fg border-status-refunded-fg/20',
    icon: ArrowUturnLeftIcon,
  },
}

const current = computed(() => statusConfig[props.status])
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold tracking-wide whitespace-nowrap"
    :class="current.classes"
  >
    <component :is="current.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
    <span>{{ current.label }}</span>
  </span>
</template>
