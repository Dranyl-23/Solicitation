<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <section class="mx-auto max-w-xl rounded-lg border border-border bg-card p-8 text-center shadow-(--shadow-card)">
    <p class="font-mono text-sm font-medium text-accent">404</p>
    <h1 class="mt-2 font-editorial text-3xl font-semibold text-foreground">
      Page Not Found
    </h1>
    <p class="mt-3 text-sm text-muted-foreground">
      The page you requested does not exist or may have moved.
    </p>
    <div class="mt-6">
      <RouterLink
        to="/"
        class="inline-flex min-h-11 items-center rounded-md bg-primary px-5 text-sm font-bold text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
      >
        Back to Home
      </RouterLink>
    </div>
  </section>
</template>
