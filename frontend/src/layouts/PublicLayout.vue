<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, RouterView } from 'vue-router'
import { Bars3Icon, XMarkIcon, AcademicCapIcon } from '@heroicons/vue/24/outline'

const mobileMenuOpen = ref(false)

const navLinks = [
  { label: 'Overview', to: '/' },
  { label: 'Donate', to: '/donate' },
  { label: 'Privacy Policy', to: '/privacy-policy' },
  { label: 'Donation Policy', to: '/donation-policy' },
]

function closeMenu() {
  mobileMenuOpen.value = false
}
</script>

<template>
  <div class="flex min-h-screen flex-col bg-background text-foreground">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-on-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      Skip to main content
    </a>

    <header
      class="sticky top-0 z-20 border-b border-border bg-card/95 backdrop-blur-xs"
    >
      <div class="mx-auto flex h-18 max-w-5xl items-center justify-between px-4 sm:px-6">
        <RouterLink
          to="/"
          class="inline-flex min-h-11 items-center gap-2.5 rounded-md px-1 text-foreground transition-colors hover:text-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
        >
          <AcademicCapIcon class="h-6 w-6 text-accent" aria-hidden="true" />
          <span class="font-editorial text-xl font-semibold tracking-tight">
            My Graduation Journey
          </span>
        </RouterLink>

        <nav class="hidden items-center gap-1.5 lg:flex" aria-label="Primary">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            exact-active-class="bg-muted text-foreground font-bold"
          >
            {{ link.label }}
          </RouterLink>
          <RouterLink
            to="/donate"
            class="ml-2 inline-flex min-h-11 items-center rounded-md bg-primary px-4 text-sm font-bold whitespace-nowrap text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            Support My Graduation
          </RouterLink>
        </nav>

        <button
          type="button"
          class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-border-strong text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none lg:hidden"
          :aria-expanded="mobileMenuOpen"
          aria-controls="mobile-nav-drawer"
          aria-label="Toggle navigation menu"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <XMarkIcon v-if="mobileMenuOpen" class="h-6 w-6" aria-hidden="true" />
          <Bars3Icon v-else class="h-6 w-6" aria-hidden="true" />
        </button>
      </div>

      <nav
        v-if="mobileMenuOpen"
        id="mobile-nav-drawer"
        class="border-t border-border bg-card px-4 py-3 lg:hidden"
        aria-label="Mobile navigation"
      >
        <div class="flex flex-col gap-1">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="flex min-h-11 items-center rounded-md px-3 text-sm font-medium text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            exact-active-class="bg-muted font-bold"
            @click="closeMenu"
          >
            {{ link.label }}
          </RouterLink>
        </div>
      </nav>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-5xl flex-1 px-4 py-10 sm:px-6 sm:py-12">
      <RouterView />
    </main>

    <footer class="border-t border-border bg-card">
      <div
        class="mx-auto flex max-w-5xl flex-col gap-4 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6"
      >
        <div>
          <p class="font-editorial text-base font-semibold text-foreground">
            My Graduation Journey
          </p>
          <p class="mt-1 text-xs">
            Personal graduation solicitation website. Voluntary contributions are manually verified before being counted.
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-xs">
          <RouterLink
            to="/privacy-policy"
            class="inline-flex min-h-11 items-center underline-offset-4 hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Privacy Policy
          </RouterLink>
          <RouterLink
            to="/donation-policy"
            class="inline-flex min-h-11 items-center underline-offset-4 hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Donation &amp; Refund Policy
          </RouterLink>
        </div>
      </div>
    </footer>
  </div>
</template>
