<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import {
  Bars3Icon,
  XMarkIcon,
  AcademicCapIcon,
  ArrowUpRightIcon,
  ArrowUpIcon,
  ShieldCheckIcon,
  EnvelopeIcon,
} from '@heroicons/vue/24/outline'
import { useSiteStore } from '@/stores/site'

const route = useRoute()
const siteStore = useSiteStore()
const mobileMenuOpen = ref(false)
const headerHidden = ref(false)
const headerFocused = ref(false)
let lastScrollY = 0

const navLinks = [
  { label: 'Home', to: '/', matchPath: '/' },
  { label: 'Story', to: '/#story', matchPath: null },
  { label: 'Progress', to: '/#progress', matchPath: null },
  { label: 'Expenses', to: '/#expenses', matchPath: null },
  { label: 'FAQ', to: '/#faq', matchPath: null },
]

function isActiveNav(link: { to: string; matchPath: string | null }): boolean {
  if (link.matchPath === '/') {
    return route.path === '/' && !route.hash
  }
  return route.fullPath === link.to
}

function closeMenu(): void {
  mobileMenuOpen.value = false
}

function handleScroll(): void {
  const current = window.scrollY || 0
  if (mobileMenuOpen.value || headerFocused.value || current < 140) {
    headerHidden.value = false
  } else if (current > lastScrollY + 12) {
    headerHidden.value = true
  } else if (current < lastScrollY - 8) {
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
  lastScrollY = window.scrollY || 0
  window.addEventListener('scroll', handleScroll, { passive: true })
  void siteStore.ensureSettingsLoaded()
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-background text-foreground">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-overtake-lime focus:px-5 focus:py-2.5 focus:text-sm focus:font-bold focus:text-ink-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
      Skip to main content
    </a>

    <!-- Overtake-Style Clean White Top Navbar -->
    <header
      class="overtake-nav sticky top-0 z-20 transition-transform duration-300 ease-out"
      :class="headerHidden ? '-translate-y-full' : 'translate-y-0'"
      @focusin="headerFocused = true; headerHidden = false"
      @focusout="headerFocused = false"
    >
      <div class="mx-auto flex h-16 w-full max-w-[1840px] items-center justify-between gap-2 px-3.5 sm:h-20 sm:gap-4 sm:px-5 lg:px-7">
        <!-- Brand Mark (Overtake green-accent geometric emblem + tight grotesque wordmark) -->
        <RouterLink
          to="/"
          class="group inline-flex min-h-11 min-w-0 items-center gap-2 rounded-full pr-1 transition-opacity hover:opacity-90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:gap-2.5 sm:pr-2"
        >
          <span
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-overtake-teal text-overtake-lime transition-transform duration-200 group-hover:scale-105 sm:h-9 sm:w-9"
          >
            <AcademicCapIcon class="h-4.5 w-4.5 sm:h-5 sm:w-5" aria-hidden="true" />
          </span>
          <span class="truncate text-base font-bold tracking-[-0.03em] text-foreground sm:text-xl">
            Graduation<span class="text-accent">.</span>
          </span>
        </RouterLink>

        <!-- Center Pill Navigation -->
        <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
              isActiveNav(link)
                ? 'bg-surface-subtle font-semibold text-foreground'
                : 'text-muted-foreground hover:bg-surface-subtle/80 hover:text-foreground'
            "
          >
            {{ link.label }}
          </RouterLink>
          <RouterLink
            to="/privacy-policy"
            class="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
              route.path === '/privacy-policy' || route.path === '/donation-policy'
                ? 'bg-surface-subtle font-semibold text-foreground'
                : 'text-muted-foreground hover:bg-surface-subtle/80 hover:text-foreground'
            "
          >
            Policies
          </RouterLink>
        </nav>

        <!-- Right Arrow-Circle Pill CTA + Mobile Trigger -->
        <div class="flex shrink-0 items-center gap-2">
          <RouterLink
            to="/donate"
            class="btn-overtake-dark group inline-flex min-h-11 items-center gap-2 rounded-full py-1 pr-1 pl-3.5 text-xs font-semibold whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none sm:min-h-12 sm:gap-3 sm:py-1.5 sm:pr-1.5 sm:pl-5 sm:text-sm"
          >
            <span>Support now</span>
            <span
              class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark transition-transform duration-200 group-hover:scale-105 group-hover:bg-overtake-lime sm:h-9 sm:w-9"
              aria-hidden="true"
            >
              <ArrowUpRightIcon class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
            </span>
          </RouterLink>

          <button
            type="button"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:hidden"
            :aria-expanded="mobileMenuOpen"
            aria-controls="mobile-nav-drawer"
            aria-label="Toggle navigation menu"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <XMarkIcon v-if="mobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
            <Bars3Icon v-else class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>
      </div>

      <!-- Mobile Drawer -->
      <nav
        v-if="mobileMenuOpen"
        id="mobile-nav-drawer"
        class="border-t border-border/70 bg-background px-4 py-4 lg:hidden"
        aria-label="Mobile navigation"
      >
        <div class="mx-auto flex max-w-[1440px] flex-col gap-1">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="flex min-h-11 items-center rounded-2xl px-4 text-sm font-medium text-foreground transition-colors hover:bg-surface-subtle"
            @click="closeMenu"
          >
            {{ link.label }}
          </RouterLink>
          <RouterLink
            to="/#supporters"
            class="flex min-h-11 items-center rounded-2xl px-4 text-sm font-medium text-foreground transition-colors hover:bg-surface-subtle"
            @click="closeMenu"
          >
            Supporters
          </RouterLink>
          <RouterLink
            to="/privacy-policy"
            class="flex min-h-11 items-center rounded-2xl px-4 text-sm font-medium text-foreground transition-colors hover:bg-surface-subtle"
            @click="closeMenu"
          >
            Privacy Policy
          </RouterLink>
          <RouterLink
            to="/donation-policy"
            class="flex min-h-11 items-center rounded-2xl px-4 text-sm font-medium text-foreground transition-colors hover:bg-surface-subtle"
            @click="closeMenu"
          >
            Donation &amp; Refund Policy
          </RouterLink>
        </div>
      </nav>
    </header>

    <!-- Main Content on Crisp Pure White Architectural Canvas -->
    <main id="main-content" class="w-full flex-1 bg-background">
      <RouterView />
    </main>

    <!-- Overtake Signature Rounded Dark Teal-Obsidian Footer -->
    <footer class="bg-background px-3 pt-4 pb-3 sm:px-5 sm:pt-8 sm:pb-5 lg:px-6 lg:pb-6">
      <div class="overtake-shell-teal mx-auto max-w-[1840px] rounded-[24px] sm:rounded-[30px]">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative z-10 px-5 pt-12 pb-8 sm:px-10 sm:pt-20 sm:pb-12 lg:px-12 lg:pt-24 xl:px-14">
          <!-- Top Giant Centered Display Headline + Overlapping Tilted Electric Lime Pill CTA -->
          <div class="mx-auto max-w-4xl text-center">
            <h2 class="text-[2rem] leading-[1.08] font-semibold tracking-[-0.035em] text-dark-muted sm:text-6xl sm:leading-[1.06] lg:text-[5.25rem]">
              Ready to help me
              <span class="block">cross the stage?</span>
            </h2>

            <div class="relative z-10 -mt-1.5 inline-block sm:-mt-5">
              <RouterLink
                to="/donate"
                class="btn-overtake-lime group inline-flex min-h-12 -rotate-2 items-center gap-2.5 rounded-full py-1.5 pr-1.5 pl-5 text-xs font-bold text-ink-dark transition-all duration-300 hover:rotate-0 focus-visible:rotate-0 focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:ring-offset-2 focus-visible:ring-offset-overtake-teal focus-visible:outline-none sm:min-h-15 sm:-rotate-3 sm:gap-3 sm:py-2 sm:pr-2 sm:pl-7 sm:text-base"
              >
                <span>Support my graduation</span>
                <span
                  class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-ink-dark text-on-primary transition-transform duration-200 group-hover:scale-105 sm:h-10 sm:w-10"
                  aria-hidden="true"
                >
                  <ArrowUpRightIcon class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                </span>
              </RouterLink>
            </div>
          </div>

          <!-- Mid-Footer 4-Column Architectural Grid -->
          <div class="mt-14 grid grid-cols-1 gap-8 border-t border-on-primary/10 pt-10 sm:mt-20 sm:gap-10 sm:pt-14 md:grid-cols-12 lg:mt-24">
            <!-- Col 1: Personal Mission & Owner Contact -->
            <div class="space-y-4 md:col-span-5">
              <h3 class="text-2xl font-medium tracking-[-0.025em] text-on-primary sm:text-3xl">
                Stay connected
              </h3>
              <p class="max-w-sm text-sm leading-relaxed text-dark-muted">
                {{
                  siteStore.settings?.contact_note ||
                  'A personal graduation fundraiser showing real expenses, private receipts, and personal confirmation.'
                }}
              </p>

              <div v-if="siteStore.settings?.contact_email" class="pt-1">
                <a
                  :href="`mailto:${siteStore.settings.contact_email}`"
                  class="group inline-flex min-h-12 max-w-full items-center gap-2.5 rounded-full border border-on-primary/14 bg-overtake-teal-soft py-1.5 pr-1.5 pl-4 text-xs font-medium text-on-primary transition-colors hover:border-overtake-lime/50 focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none sm:gap-3 sm:text-sm"
                >
                  <EnvelopeIcon class="h-4 w-4 shrink-0 text-overtake-lime" aria-hidden="true" />
                  <span class="truncate">{{ siteStore.settings.contact_email }}</span>
                  <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-ink-dark text-on-primary transition-colors group-hover:bg-overtake-lime group-hover:text-ink-dark"
                    aria-hidden="true"
                  >
                    <ArrowUpRightIcon class="h-3.5 w-3.5" />
                  </span>
                </a>
              </div>
            </div>

            <!-- Col 2: Pages -->
            <div class="grid grid-cols-2 gap-6 sm:gap-8 md:col-span-4">
              <div class="space-y-3">
                <p class="text-xs font-semibold tracking-wider text-dark-subtle uppercase">Pages</p>
                <ul class="space-y-1 text-sm">
                  <li>
                    <RouterLink to="/" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Home
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/#story" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      My Story
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/#progress" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Progress
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/#expenses" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Graduation Expenses
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/#supporters" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Supporters
                    </RouterLink>
                  </li>
                </ul>
              </div>

              <!-- Col 3: Support & Policies -->
              <div class="space-y-3">
                <p class="text-xs font-semibold tracking-wider text-dark-subtle uppercase">Support</p>
                <ul class="space-y-1 text-sm">
                  <li>
                    <RouterLink to="/donate#how-to-donate" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      How to Donate
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/donate" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Send Your Receipt
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/#faq" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Questions (FAQ)
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/privacy-policy" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Privacy Policy
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink to="/donation-policy" class="inline-flex min-h-11 items-center text-dark-muted transition-colors hover:text-overtake-lime">
                      Donation Policy
                    </RouterLink>
                  </li>
                </ul>
              </div>
            </div>

            <!-- Col 4: Ways to Send -->
            <div class="space-y-4 md:col-span-3">
              <p class="text-xs font-semibold tracking-wider text-dark-subtle uppercase">Ways to Send</p>
              <div class="flex flex-wrap gap-2">
                <span class="rounded-full border border-on-primary/14 bg-overtake-teal-soft px-3.5 py-1.5 text-xs font-semibold text-on-primary">
                  GCash
                </span>
                <span class="rounded-full border border-on-primary/14 bg-overtake-teal-soft px-3.5 py-1.5 text-xs font-semibold text-on-primary">
                  Maya
                </span>
                <span class="rounded-full border border-on-primary/14 bg-overtake-teal-soft px-3.5 py-1.5 text-xs font-semibold text-on-primary">
                  Bank Transfer
                </span>
              </div>
              <p class="text-xs leading-relaxed text-dark-subtle">
                Send directly from your own app. Only gifts I personally confirm are counted publicly.
              </p>
              <div>
                <button
                  type="button"
                  class="inline-flex min-h-11 items-center gap-2 rounded-full border border-on-primary/16 bg-overtake-teal-soft px-4 text-xs font-semibold text-on-primary transition-colors hover:border-overtake-lime/60 hover:text-overtake-lime focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                  @click="scrollToTop"
                >
                  <span>Back to top</span>
                  <ArrowUpIcon class="h-3.5 w-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>
          </div>

          <!-- Signature Oversized Subtle Watermark Wordmark (Overtake Footer Motif) -->
          <div class="mt-14 overflow-hidden select-none sm:mt-16" aria-hidden="true">
            <p class="flex items-center justify-center gap-3 text-center text-4xl leading-none font-bold tracking-[-0.045em] text-on-primary/10 sm:text-7xl lg:text-[6.75rem]">
              <AcademicCapIcon class="h-10 w-10 shrink-0 text-overtake-lime/20 sm:h-16 sm:w-16 lg:h-22 lg:w-22" />
              <span>Graduation</span>
            </p>
          </div>

          <!-- Bottom Fine-Print Honesty Bar -->
          <div class="mt-10 flex flex-col items-start justify-between gap-3 border-t border-on-primary/10 pt-6 pb-[env(safe-area-inset-bottom)] text-xs text-dark-subtle sm:flex-row sm:items-center">
            <p class="inline-flex items-center gap-2">
              <ShieldCheckIcon class="h-4 w-4 shrink-0 text-overtake-lime" aria-hidden="true" />
              <span>Voluntary personal gifts only · Your receipts are checked personally and kept strictly private.</span>
            </p>
            <p class="shrink-0">
              &copy; {{ new Date().getFullYear() }} {{ siteStore.settings?.site_title || 'My Graduation Journey' }}
            </p>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>
