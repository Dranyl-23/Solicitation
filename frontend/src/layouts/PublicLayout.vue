<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import {
  Bars3Icon,
  XMarkIcon,
  AcademicCapIcon,
  ArrowRightIcon,
  ArrowUpIcon,
  ShieldCheckIcon,
} from '@heroicons/vue/24/outline'

const route = useRoute()
const mobileMenuOpen = ref(false)
const scrollY = ref(0)
const headerHidden = ref(false)
const headerFocused = ref(false)
let lastScrollY = 0

const isHomeTopDark = computed(() => route.path === '/' && scrollY.value < 520)

const navLinks = [
  { label: 'How It Works', to: '/#how-it-works', isHash: true },
  { label: 'My Story', to: '/#story', isHash: true },
  { label: 'Expenses', to: '/#expenses', isHash: true },
  { label: 'Supporters', to: '/#supporters', isHash: true },
  { label: 'FAQ', to: '/#faq', isHash: true },
]

function closeMenu(): void {
  mobileMenuOpen.value = false
}

function handleScroll(): void {
  const current = window.scrollY || 0
  scrollY.value = current

  if (mobileMenuOpen.value || headerFocused.value || current < 140) {
    headerHidden.value = false
  } else if (current > lastScrollY + 10) {
    headerHidden.value = true
  } else if (current < lastScrollY - 6) {
    headerHidden.value = false
  }
  lastScrollY = current
}

function scrollToTop(): void {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

watch(
  () => route.fullPath,
  () => {
    mobileMenuOpen.value = false
    headerHidden.value = false
  },
)

onMounted(() => {
  scrollY.value = window.scrollY || 0
  lastScrollY = scrollY.value
  window.addEventListener('scroll', handleScroll, { passive: true })
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-ink-dark text-foreground">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-luminous-gold focus:px-5 focus:py-2.5 focus:text-sm focus:font-bold focus:text-ink-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      Skip to main content
    </a>

    <!-- Top Luminous Gold Transparency Strip (Bobbin Announcement Bar) -->
    <div class="relative z-30 bg-luminous-gold px-4 py-2.5 text-center text-xs font-medium text-ink-dark sm:text-sm">
      <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-3 gap-y-1">
        <span>
          <strong class="font-bold">100% Manual Verification:</strong>
          Only owner-confirmed GCash, Maya, and bank transfers count toward the graduation goal.
        </span>
        <RouterLink
          to="/donate"
          class="group inline-flex items-center gap-1 font-bold underline decoration-ink-dark/45 underline-offset-4 transition-colors hover:decoration-ink-dark focus-visible:ring-2 focus-visible:ring-ink-dark focus-visible:outline-none"
        >
          <span>Contribute now</span>
          <ArrowRightIcon
            class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5"
            aria-hidden="true"
          />
        </RouterLink>
      </div>
    </div>

    <!-- Adaptive Progressive-Blur Header (Dark over Hero, Warm Alabaster on Cream) -->
    <header
      class="sticky top-0 z-20 transition-transform duration-300 ease-out"
      :class="[
        headerHidden ? '-translate-y-full' : 'translate-y-0',
        isHomeTopDark ? 'nav-chrome-dark text-on-primary' : 'nav-chrome-light text-foreground',
      ]"
      @focusin="headerFocused = true; headerHidden = false"
      @focusout="headerFocused = false"
    >
      <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-4 px-5 sm:px-8 lg:px-12">
        <!-- Brand Mark -->
        <RouterLink
          to="/"
          class="group inline-flex min-h-11 items-center gap-3 rounded-full pr-2 transition-opacity hover:opacity-90 focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
        >
          <span
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] bg-luminous-gold text-ink-dark shadow-xs transition-transform duration-200 group-hover:scale-105"
          >
            <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
          </span>
          <span class="flex items-baseline gap-2.5">
            <span
              class="font-editorial text-xl font-medium tracking-tight sm:text-2xl"
              :class="isHomeTopDark ? 'text-on-primary' : 'text-foreground'"
            >
              My Graduation Journey
            </span>
          </span>
        </RouterLink>

        <!-- Center Navigation Links -->
        <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="inline-flex min-h-10 items-center rounded-full px-3.5 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
            :class="
              isHomeTopDark
                ? 'text-on-primary/85 hover:bg-card/10 hover:text-on-primary'
                : 'text-muted-foreground hover:bg-muted/70 hover:text-foreground'
            "
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <!-- Right Pill Actions -->
        <div class="hidden items-center gap-2.5 lg:flex">
          <RouterLink
            to="/privacy-policy"
            class="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-medium whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
            :class="
              isHomeTopDark
                ? 'btn-bobbin-ghost-dark'
                : 'glass-pill text-foreground'
            "
          >
            Policies
          </RouterLink>
          <RouterLink
            to="/donate"
            class="btn-bobbin-gold group inline-flex min-h-10 items-center gap-2 rounded-full px-5 text-sm font-bold whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            <span>Support now</span>
            <ArrowRightIcon
              class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
              aria-hidden="true"
            />
          </RouterLink>
        </div>

        <!-- Mobile Menu Toggle -->
        <button
          type="button"
          class="inline-flex h-11 w-11 items-center justify-center rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none lg:hidden"
          :class="
            isHomeTopDark
              ? 'btn-bobbin-ghost-dark'
              : 'glass-pill text-foreground'
          "
          :aria-expanded="mobileMenuOpen"
          aria-controls="mobile-nav-drawer"
          aria-label="Toggle navigation menu"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <XMarkIcon v-if="mobileMenuOpen" class="h-6 w-6" aria-hidden="true" />
          <Bars3Icon v-else class="h-6 w-6" aria-hidden="true" />
        </button>
      </div>

      <!-- Mobile Drawer -->
      <nav
        v-if="mobileMenuOpen"
        id="mobile-nav-drawer"
        class="border-t px-5 py-4 lg:hidden"
        :class="
          isHomeTopDark
            ? 'border-on-primary/12 bg-ink-dark/96 text-on-primary'
            : 'border-border/70 bg-background/96 text-foreground'
        "
        aria-label="Mobile navigation"
      >
        <div class="flex flex-col gap-1.5">
          <RouterLink
            to="/"
            class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium transition-colors"
            :class="isHomeTopDark ? 'hover:bg-card/10' : 'hover:bg-muted'"
            @click="closeMenu"
          >
            Overview
          </RouterLink>
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium transition-colors"
            :class="isHomeTopDark ? 'hover:bg-card/10' : 'hover:bg-muted'"
            @click="closeMenu"
          >
            {{ link.label }}
          </RouterLink>
          <RouterLink
            to="/privacy-policy"
            class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium transition-colors"
            :class="isHomeTopDark ? 'hover:bg-card/10' : 'hover:bg-muted'"
            @click="closeMenu"
          >
            Privacy Policy
          </RouterLink>
          <RouterLink
            to="/donation-policy"
            class="flex min-h-11 items-center rounded-xl px-3.5 text-sm font-medium transition-colors"
            :class="isHomeTopDark ? 'hover:bg-card/10' : 'hover:bg-muted'"
            @click="closeMenu"
          >
            Donation &amp; Refund Policy
          </RouterLink>
          <RouterLink
            to="/donate"
            class="btn-bobbin-gold mt-2 flex min-h-12 items-center justify-center gap-2 rounded-full px-5 text-sm font-bold"
            @click="closeMenu"
          >
            <span>Support My Graduation</span>
            <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
          </RouterLink>
        </div>
      </nav>
    </header>

    <!-- Full-Bleed Rounded Curtain Main Surface -->
    <main
      id="main-content"
      class="relative z-10 w-full flex-1 rounded-b-[28px] bg-background shadow-[0_24px_60px_rgba(0,0,0,0.45)] sm:rounded-b-[36px]"
    >
      <RouterView />
    </main>

    <!-- Bobbin Curtain-Reveal Obsidian-Navy Footer -->
    <footer class="-mt-9 bg-ink-dark pt-20 pb-12 text-on-primary sm:pt-24 sm:pb-14">
      <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
        <div class="grid grid-cols-1 gap-12 md:grid-cols-12">
          <!-- Brand + CTA Column -->
          <div class="space-y-5 md:col-span-5">
            <div class="flex items-center gap-3">
              <span class="flex h-9 w-9 items-center justify-center rounded-[8px] bg-luminous-gold text-ink-dark">
                <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
              </span>
              <p class="font-editorial text-2xl font-medium text-on-primary">
                My Graduation Journey
              </p>
            </div>
            <p class="max-w-md text-sm leading-relaxed text-dark-muted">
              A personal, single-owner solicitation website grounded in sincerity, itemized graduation expenses, and manual verification of every contribution.
            </p>
            <div class="pt-1">
              <RouterLink
                to="/donate"
                class="btn-bobbin-gold group inline-flex min-h-11 items-center gap-2 rounded-full px-6 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:ring-offset-2 focus-visible:ring-offset-ink-dark focus-visible:outline-none"
              >
                <span>Make a contribution</span>
                <ArrowRightIcon
                  class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                  aria-hidden="true"
                />
              </RouterLink>
            </div>
          </div>

          <!-- Explore Column -->
          <div class="space-y-3 md:col-span-3 md:col-start-7">
            <p class="eyebrow text-dark-subtle">Explore</p>
            <ul class="space-y-1.5 text-sm">
              <li>
                <RouterLink
                  to="/"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Overview &amp; Progress
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/#story"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Personal Graduation Letter
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/#expenses"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Itemized Expense Ledger
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/#supporters"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Verified Supporters
                </RouterLink>
              </li>
            </ul>
          </div>

          <!-- Transparency & Policies Column -->
          <div class="space-y-3 md:col-span-3">
            <p class="eyebrow text-dark-subtle">Transparency</p>
            <ul class="space-y-1.5 text-sm">
              <li>
                <RouterLink
                  to="/donate"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Transfer Instructions &amp; Proof
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/privacy-policy"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Privacy Policy
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/donation-policy"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Donation &amp; Refund Policy
                </RouterLink>
              </li>
              <li>
                <RouterLink
                  to="/#faq"
                  class="inline-flex min-h-10 items-center text-dark-muted transition-colors hover:text-luminous-gold"
                >
                  Frequently Asked Questions
                </RouterLink>
              </li>
            </ul>
          </div>
        </div>

        <!-- Bottom Bar -->
        <div
          class="mt-12 flex flex-col items-start justify-between gap-4 border-t border-dark-border pt-6 text-xs text-dark-subtle sm:flex-row sm:items-center"
        >
          <p class="inline-flex items-center gap-2">
            <ShieldCheckIcon class="h-4 w-4 shrink-0 text-luminous-gold" aria-hidden="true" />
            <span>
              Voluntary personal contributions only · Receipts are treated as evidence and stored privately.
            </span>
          </p>
          <button
            type="button"
            class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-dark-border px-4 text-xs font-bold text-dark-muted transition-colors hover:border-luminous-gold/60 hover:text-luminous-gold focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
            @click="scrollToTop"
          >
            <span>Back to top</span>
            <ArrowUpIcon class="h-3.5 w-3.5" aria-hidden="true" />
          </button>
        </div>
      </div>
    </footer>
  </div>
</template>
