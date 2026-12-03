<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { ArrowLeftIcon } from '@heroicons/vue/24/outline'
</script>

<template>
  <div class="mx-auto max-w-xl px-5 py-20 sm:px-8">
    <section class="bento-card overflow-hidden rounded-[28px]">
      <div class="p-8 text-center sm:p-10">
        <p class="font-mono text-xs font-medium tracking-widest text-accent uppercase">Error 404</p>
        <h1 class="mt-2 font-editorial text-4xl font-normal text-foreground sm:text-5xl">
          Page Not Found
        </h1>
        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
          The page you requested does not exist or may have moved.
        </p>
        <div class="mt-7">
          <RouterLink
            to="/"
            class="btn-bobbin-dark inline-flex min-h-11 items-center gap-2 rounded-full px-6 text-sm font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <ArrowLeftIcon class="h-4 w-4 text-luminous-gold" aria-hidden="true" />
            <span>Back to Overview</span>
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
