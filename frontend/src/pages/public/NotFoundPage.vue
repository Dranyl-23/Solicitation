<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { ArrowUpRightIcon } from '@heroicons/vue/24/outline'
</script>

<template>
  <div class="mx-auto max-w-[1840px] px-3 pt-4 pb-16 sm:px-5 lg:px-6">
    <section class="overtake-shell-light mx-auto max-w-3xl px-8 py-16 text-center sm:px-12 sm:py-20">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10">
        <span class="inline-flex items-center gap-2 rounded-full bg-card px-4 py-1.5 font-mono text-xs font-semibold text-foreground shadow-2xs">
          Error 404
        </span>
        <h1 class="mt-5 text-4xl font-semibold tracking-[-0.035em] text-foreground sm:text-5xl">
          Page not found.
        </h1>
        <p class="mt-3 text-sm leading-relaxed text-muted-foreground sm:text-base">
          The page you requested does not exist or may have moved.
        </p>
        <div class="mt-8">
          <RouterLink
            to="/"
            class="btn-overtake-dark group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <span>Back to Overview</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark group-hover:bg-overtake-lime" aria-hidden="true">
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
