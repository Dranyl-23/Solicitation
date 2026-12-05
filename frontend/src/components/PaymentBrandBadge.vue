<script setup lang="ts">
import { computed } from 'vue'
import { BuildingLibraryIcon } from '@heroicons/vue/24/outline'
import { PAYMENT_BRAND_ASSETS, type PaymentBrandKey } from '@/utils/paymentBrands'

const props = withDefaults(
  defineProps<{
    brand: PaymentBrandKey
    size?: 'sm' | 'md' | 'lg'
    surface?: 'light' | 'dark'
    decorative?: boolean
    uniform?: boolean
  }>(),
  {
    size: 'md',
    surface: 'light',
    decorative: true,
    uniform: false,
  },
)

const asset = computed(() => (props.brand === 'bank' ? null : PAYMENT_BRAND_ASSETS[props.brand]))

const containerSizeClass = computed(() => {
  if (props.size === 'sm') {
    return props.uniform ? 'h-6 w-16 max-w-full rounded-[6px] px-1.5' : 'h-6 rounded-[6px] px-2'
  }
  if (props.size === 'lg') {
    return props.uniform ? 'h-9 w-24 max-w-full rounded-[9px] px-2.5' : 'h-9 rounded-[9px] px-3'
  }
  return props.uniform ? 'h-8 w-20 max-w-full rounded-[8px] px-2' : 'h-8 rounded-[8px] px-2.5'
})

const containerToneClass = computed(() => {
  if (props.brand === 'maya') {
    return props.surface === 'dark'
      ? 'bg-ink-dark ring-1 ring-inset ring-on-primary/18'
      : 'bg-ink-dark ring-1 ring-inset ring-ink-dark/10'
  }
  if (props.brand === 'gcash' || props.brand === 'landbank') {
    return props.surface === 'dark'
      ? 'bg-card ring-1 ring-inset ring-on-primary/10 shadow-2xs'
      : 'bg-card ring-1 ring-inset ring-border/75'
  }
  return props.surface === 'dark'
    ? 'bg-on-primary/12 text-overtake-lime ring-1 ring-inset ring-on-primary/18'
    : 'bg-surface-subtle text-foreground ring-1 ring-inset ring-border/80'
})

const imageSizeClass = computed(() => {
  if (props.brand === 'landbank') {
    if (props.size === 'sm') return 'h-4.5'
    if (props.size === 'lg') return 'h-7'
    return 'h-6'
  }
  if (props.brand === 'maya') {
    if (props.size === 'sm') return 'h-3'
    if (props.size === 'lg') return 'h-4'
    return 'h-3.5'
  }
  // gcash
  if (props.size === 'sm') return 'h-3.5'
  if (props.size === 'lg') return 'h-4.5'
  return 'h-4'
})

const bankIconClass = computed(() => {
  if (props.size === 'sm') return 'h-3.5 w-3.5'
  if (props.size === 'lg') return 'h-5 w-5'
  return 'h-4 w-4'
})
</script>

<template>
  <span
    class="inline-flex max-w-full shrink-0 items-center justify-center overflow-hidden transition-colors"
    :class="[containerSizeClass, containerToneClass]"
    :aria-hidden="decorative ? 'true' : undefined"
  >
    <img
      v-if="asset"
      :src="asset.src"
      :alt="decorative ? '' : `${asset.name} logo`"
      loading="eager"
      decoding="async"
      draggable="false"
      class="block max-w-full w-auto shrink-0 select-none object-contain"
      :class="imageSizeClass"
    />
    <BuildingLibraryIcon
      v-else
      :class="bankIconClass"
      aria-hidden="true"
    />
  </span>
</template>
