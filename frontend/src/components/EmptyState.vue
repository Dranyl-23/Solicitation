<script setup lang="ts">
defineProps<{
  title: string
  description: string
}>()
</script>

<template>
  <div class="rounded-lg border border-border bg-card px-6 py-10 text-center">
    <p class="font-editorial text-xl font-semibold text-foreground">{{ title }}</p>
    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted-foreground">
      {{ description }}
    </p>
    <div v-if="$slots.action" class="mt-5">
      <slot name="action" />
    </div>
  </div>
</template>
