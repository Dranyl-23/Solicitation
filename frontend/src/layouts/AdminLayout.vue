<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import {
  Bars3Icon,
  XMarkIcon,
  HomeIcon,
  InboxStackIcon,
  BanknotesIcon,
  CreditCardIcon,
  Cog6ToothIcon,
  ShieldCheckIcon,
  UserCircleIcon,
  ArrowRightStartOnRectangleIcon,
  AcademicCapIcon,
  ArrowUpRightIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import ConfirmDialog from '@/components/ConfirmDialog.vue'

const router = useRouter()
const authStore = useAuthStore()
const drawerOpen = ref(false)
const logoutModalOpen = ref(false)
const signingOut = ref(false)

const operationsNav = [
  { label: 'Dashboard', to: '/admin', icon: HomeIcon },
  { label: 'Verification Queue', to: '/admin/donations', icon: InboxStackIcon },
  { label: 'Expenses', to: '/admin/expenses', icon: BanknotesIcon },
]

const configNav = [
  { label: 'Payment Methods', to: '/admin/payment-methods', icon: CreditCardIcon },
  { label: 'Site Settings', to: '/admin/settings', icon: Cog6ToothIcon },
  { label: 'Audit Logs', to: '/admin/audit-logs', icon: ShieldCheckIcon },
  { label: 'Profile & Password', to: '/admin/profile', icon: UserCircleIcon },
]

function requestSignOut(): void {
  drawerOpen.value = false
  logoutModalOpen.value = true
}

async function confirmSignOut(): Promise<void> {
  signingOut.value = true
  try {
    await authStore.logout()
    logoutModalOpen.value = false
    await router.push('/admin/login')
  } finally {
    signingOut.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <!-- Desktop Fixed Overtake Rounded Dark Teal Sidebar -->
    <aside class="hidden p-3 pr-0 lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-72">
      <div class="overtake-shell-teal flex h-full w-full flex-col rounded-[26px]">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative z-10 flex h-full min-h-0 flex-col">
          <!-- Brand Header -->
          <div class="flex shrink-0 items-center gap-3 border-b border-on-primary/10 px-5 py-5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-overtake-lime text-ink-dark">
              <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
            </span>
            <div class="min-w-0">
              <p class="text-[11px] font-bold tracking-[0.14em] text-overtake-lime uppercase">
                Owner Portal
              </p>
              <p class="truncate text-lg font-bold tracking-[-0.03em] text-on-primary">
                Graduation<span class="text-overtake-lime">.</span>
              </p>
            </div>
          </div>

          <!-- Grouped Navigation (scrolls independently on short viewports) -->
          <nav class="flex-1 space-y-6 overflow-y-auto overscroll-contain px-3.5 py-5" aria-label="Owner administration">
            <div>
              <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-dark-subtle uppercase">
                Operations
              </p>
              <div class="space-y-1">
                <RouterLink
                  v-for="item in operationsNav"
                  :key="item.to"
                  :to="item.to"
                  class="flex min-h-11 items-center gap-3 rounded-full px-4 text-sm font-medium text-dark-muted transition-all hover:bg-on-primary/8 hover:text-on-primary focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                  exact-active-class="bg-overtake-lime text-ink-dark font-bold hover:bg-overtake-lime hover:text-ink-dark"
                >
                  <component :is="item.icon" class="h-4.5 w-4.5 shrink-0" aria-hidden="true" />
                  <span>{{ item.label }}</span>
                </RouterLink>
              </div>
            </div>

            <div>
              <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-dark-subtle uppercase">
                Configuration
              </p>
              <div class="space-y-1">
                <RouterLink
                  v-for="item in configNav"
                  :key="item.to"
                  :to="item.to"
                  class="flex min-h-11 items-center gap-3 rounded-full px-4 text-sm font-medium text-dark-muted transition-all hover:bg-on-primary/8 hover:text-on-primary focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
                  exact-active-class="bg-overtake-lime text-ink-dark font-bold hover:bg-overtake-lime hover:text-ink-dark"
                >
                  <component :is="item.icon" class="h-4.5 w-4.5 shrink-0" aria-hidden="true" />
                  <span>{{ item.label }}</span>
                </RouterLink>
              </div>
            </div>
          </nav>

          <!-- Owner Session Footer -->
          <div class="shrink-0 space-y-2.5 border-t border-on-primary/10 p-3.5">
            <div v-if="authStore.user" class="rounded-2xl border border-on-primary/10 bg-overtake-teal-soft px-3.5 py-2.5">
              <p class="truncate text-xs font-bold text-on-primary">{{ authStore.user.name }}</p>
              <p class="truncate text-[11px] text-dark-subtle">{{ authStore.user.email }}</p>
            </div>
            <button
              type="button"
              class="flex min-h-11 w-full items-center justify-center gap-2 rounded-full border border-on-primary/14 bg-overtake-teal-soft px-4 text-xs font-semibold text-on-primary transition-colors hover:border-overtake-lime/60 hover:text-overtake-lime focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
              @click="requestSignOut"
            >
              <ArrowRightStartOnRectangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
              <span>Sign Out</span>
            </button>
          </div>
        </div>
      </div>
    </aside>

    <!-- Mobile Overtake Dark Sidebar Drawer -->
    <div
      v-if="drawerOpen"
      class="fixed inset-0 z-40 flex lg:hidden"
      role="dialog"
      aria-modal="true"
      aria-label="Owner navigation menu"
    >
      <div
        class="glass-scrim fixed inset-0"
        aria-hidden="true"
        @click="drawerOpen = false"
      />
      <aside class="relative z-50 flex w-72 max-w-[85vw] flex-col bg-overtake-teal text-on-primary">
        <div class="flex items-center justify-between border-b border-on-primary/10 px-5 py-4">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-overtake-lime text-ink-dark">
              <AcademicCapIcon class="h-4.5 w-4.5" aria-hidden="true" />
            </span>
            <span class="text-xs font-bold tracking-[0.14em] text-overtake-lime uppercase">
              Owner Portal
            </span>
          </div>
          <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-overtake-teal-soft text-on-primary hover:text-overtake-lime focus-visible:ring-2 focus-visible:ring-overtake-lime focus-visible:outline-none"
            aria-label="Close navigation menu"
            @click="drawerOpen = false"
          >
            <XMarkIcon class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto overscroll-contain px-3.5 py-4">
          <RouterLink
            v-for="item in [...operationsNav, ...configNav]"
            :key="item.to"
            :to="item.to"
            class="flex min-h-11 items-center gap-3 rounded-full px-4 text-sm font-medium text-dark-muted hover:bg-on-primary/8 hover:text-on-primary"
            exact-active-class="bg-overtake-lime text-ink-dark font-bold"
            @click="drawerOpen = false"
          >
            <component :is="item.icon" class="h-4.5 w-4.5 shrink-0" aria-hidden="true" />
            <span>{{ item.label }}</span>
          </RouterLink>
        </nav>

        <div class="shrink-0 border-t border-on-primary/10 p-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))]">
          <button
            type="button"
            class="flex min-h-11 w-full items-center justify-center gap-2 rounded-full border border-on-primary/14 bg-overtake-teal-soft px-4 text-xs font-semibold text-on-primary"
            @click="requestSignOut"
          >
            <ArrowRightStartOnRectangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span>Sign Out</span>
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Operational Workspace (offset by fixed w-72 desktop sidebar) -->
    <div class="flex min-h-screen min-w-0 flex-col lg:pl-72">
      <header class="overtake-nav sticky top-0 z-20">
        <div class="mx-auto flex h-16 w-full max-w-[1680px] items-center justify-between gap-3 px-4 sm:h-18 sm:px-6 lg:px-8">
          <div class="flex items-center gap-2.5">
            <button
              type="button"
              class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:hidden"
              aria-label="Open admin menu"
              @click="drawerOpen = true"
            >
              <Bars3Icon class="h-5 w-5" aria-hidden="true" />
            </button>
            <span class="inline-flex items-center gap-2 rounded-full bg-surface-subtle px-3.5 py-1.5 text-xs font-semibold text-foreground">
              <span class="h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true" />
              <span>Private Administration</span>
            </span>
          </div>

          <RouterLink
            to="/"
            class="btn-overtake-dark group inline-flex min-h-11 items-center gap-2.5 rounded-full py-1 pr-1 pl-4 text-xs font-semibold whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            <span>Public Site</span>
            <span
              class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark transition-colors group-hover:bg-overtake-lime"
              aria-hidden="true"
            >
              <ArrowUpRightIcon class="h-4 w-4" />
            </span>
          </RouterLink>
        </div>
      </header>

      <main class="mx-auto w-full max-w-[1680px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <RouterView />
      </main>
    </div>

    <ConfirmDialog
      :open="logoutModalOpen"
      title="Sign Out of Owner Portal?"
      description="You will be signed out of your private administration session and will need to sign in again to verify receipts or edit settings."
      confirm-label="Sign Out"
      cancel-label="Stay Signed In"
      variant="destructive"
      :loading="signingOut"
      @confirm="confirmSignOut"
      @cancel="logoutModalOpen = false"
    />
  </div>
</template>
