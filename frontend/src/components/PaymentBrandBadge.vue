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
  }>(),
  {
    size: 'md',
    surface: 'light',
    decorative: true,
  },
)

const asset = computed(() => (props.brand === 'bank' ? null : PAYMENT_BRAND_ASSETS[props.brand]))

const containerSizeClass = computed(() => {
  if (props.size === 'sm') return 'h-6 rounded-md px-2'
  if (props.size === 'lg') return 'h-11 rounded-xl px-3.5'
  return 'h-8 rounded-lg px-2.5'
})

const containerToneClass = computed(() => {
  if (props.brand === 'maya') {
    return props.surface === 'dark'
      ? 'border border-on-primary/18 bg-ink-dark'
      : 'border border-ink-dark bg-ink-dark shadow-2xs'
  }
  if (props.brand === 'gcash' || props.brand === 'landbank') {
    return props.surface === 'dark'
      ? 'border border-card bg-card shadow-2xs'
      : 'border border-border/80 bg-card'
  }
  return props.surface === 'dark'
    ? 'border border-on-primary/20 bg-on-primary/14 text-overtake-lime'
    : 'border border-border/80 bg-surface-subtle text-foreground'
})

const imageSizeClass = computed(() => {
  if (props.brand === 'landbank') {
    if (props.size === 'sm') return 'h-[18px]'
    if (props.size === 'lg') return 'h-8'
    return 'h-6'
  }
  if (props.brand === 'maya') {
    if (props.size === 'sm') return 'h-3.5'
    if (props.size === 'lg') return 'h-[22px]'
    return 'h-[17px]'
  }
  // gcash
  if (props.size === 'sm') return 'h-3.5'
  if (props.size === 'lg') return 'h-6'
  return 'h-[18px]'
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
