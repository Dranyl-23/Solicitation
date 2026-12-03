<script setup lang="ts">
defineProps<{
  title: string
  description: string
}>()
</script>

<template>
  <div class="glass-surface rounded-3xl px-6 py-12 text-center">
    <div class="mx-auto mb-3 h-0.5 w-10 rounded-full bg-brand-gold" aria-hidden="true" />
    <p class="font-editorial text-2xl font-semibold text-foreground">{{ title }}</p>
    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted-foreground">
      {{ description }}
    </p>
    <div v-if="$slots.action" class="mt-5">
      <slot name="action" />
    </div>
  </div>
</template>
