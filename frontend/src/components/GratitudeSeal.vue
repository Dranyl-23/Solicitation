<script setup lang="ts">
withDefaults(
  defineProps<{
    size?: 'md' | 'lg'
  }>(),
  {
    size: 'lg',
  },
)
</script>

<template>
  <div
    class="relative inline-flex shrink-0 items-center justify-center"
    :class="size === 'lg' ? 'h-16 w-16' : 'h-14 w-14'"
    aria-hidden="true"
  >
    <!-- Single one-shot subtle halo pulse (never loops infinitely) -->
    <span
      data-gsap="seal-halo"
      class="pointer-events-none absolute inset-0 rounded-full border-2 border-brand-gold/65 opacity-0"
    />

    <!-- Medallion surface -->
    <span
      data-gsap="seal-badge"
      class="relative flex h-full w-full items-center justify-center rounded-full bg-overtake-teal text-overtake-lime shadow-sm ring-4 ring-overtake-lime/25"
    >
      <svg
        class="h-full w-full"
        viewBox="0 0 64 64"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <circle
          cx="32"
          cy="32"
          r="24"
          class="stroke-brand-gold/30"
          stroke-width="2"
        />
        <circle
          data-gsap="seal-ring"
          data-length="151"
          cx="32"
          cy="32"
          r="24"
          class="stroke-brand-gold"
          stroke-width="2.2"
          stroke-linecap="round"
          stroke-dasharray="151"
          stroke-dashoffset="0"
          transform="rotate(-90 32 32)"
        />
        <path
          data-gsap="seal-check"
          data-length="38"
          d="M21 33.5L28.5 41L44 24.5"
          stroke="currentColor"
          stroke-width="3.2"
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-dasharray="38"
          stroke-dashoffset="0"
        />
      </svg>
    </span>
  </div>
</template>
