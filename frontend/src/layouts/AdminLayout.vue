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
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const drawerOpen = ref(false)

const adminNav = [
  { label: 'Dashboard', to: '/admin', icon: HomeIcon },
  { label: 'Verification Queue', to: '/admin/donations', icon: InboxStackIcon },
  { label: 'Expenses', to: '/admin/expenses', icon: BanknotesIcon },
  { label: 'Payment Methods', to: '/admin/payment-methods', icon: CreditCardIcon },
  { label: 'Site Settings', to: '/admin/settings', icon: Cog6ToothIcon },
  { label: 'Audit Logs', to: '/admin/audit-logs', icon: ShieldCheckIcon },
  { label: 'Profile & Password', to: '/admin/profile', icon: UserCircleIcon },
]

async function handleSignOut() {
  await authStore.logout()
  await router.push('/admin/login')
}
</script>

<template>
  <div class="admin-shell flex min-h-screen bg-background text-foreground">
    <!-- Desktop Sidebar (Deep Navy #172B45 with Muted Gold #C6A76A accent — 6.22:1 AA) -->
    <aside class="hidden w-60 shrink-0 flex-col bg-primary text-on-primary lg:flex">
      <div class="border-b border-on-primary/15 px-5 py-5">
        <p class="text-xs font-bold tracking-widest text-brand-gold uppercase">
          Owner Portal
        </p>
        <p class="mt-1 font-editorial text-lg font-semibold text-on-primary">
          My Graduation Journey
        </p>
      </div>

      <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Owner administration">
        <RouterLink
          v-for="item in adminNav"
          :key="item.to"
          :to="item.to"
          class="flex min-h-11 items-center gap-3 rounded-md border-l-3 border-transparent px-3 text-sm font-medium text-on-primary/85 transition-colors hover:bg-primary-hover hover:text-on-primary focus-visible:ring-2 focus-visible:ring-brand-gold focus-visible:outline-none"
          exact-active-class="border-brand-gold bg-primary-hover text-on-primary font-bold"
        >
          <component :is="item.icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <div class="border-t border-on-primary/15 p-3">
        <button
          type="button"
          class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-on-primary/85 transition-colors hover:bg-primary-hover hover:text-on-primary focus-visible:ring-2 focus-visible:ring-brand-gold focus-visible:outline-none"
          @click="handleSignOut"
        >
          <ArrowRightStartOnRectangleIcon class="h-5 w-5 shrink-0" aria-hidden="true" />
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <!-- Mobile Sidebar Drawer -->
    <div
      v-if="drawerOpen"
      class="fixed inset-0 z-40 flex lg:hidden"
      role="dialog"
      aria-modal="true"
      aria-label="Owner navigation menu"
    >
      <div
        class="fixed inset-0 bg-primary/50"
        aria-hidden="true"
        @click="drawerOpen = false"
      />
      <aside class="relative z-50 flex w-64 flex-col bg-primary text-on-primary">
        <div class="flex items-center justify-between border-b border-on-primary/15 px-4 py-4">
          <span class="text-xs font-bold tracking-widest text-brand-gold uppercase">
            Owner Portal
          </span>
          <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-md text-on-primary hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-brand-gold focus-visible:outline-none"
            aria-label="Close navigation menu"
            @click="drawerOpen = false"
          >
            <XMarkIcon class="h-6 w-6" aria-hidden="true" />
          </button>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-4">
          <RouterLink
            v-for="item in adminNav"
            :key="item.to"
            :to="item.to"
            class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium text-on-primary/85 hover:bg-primary-hover hover:text-on-primary"
            exact-active-class="bg-primary-hover text-on-primary font-bold"
            @click="drawerOpen = false"
          >
            <component :is="item.icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span>{{ item.label }}</span>
          </RouterLink>
        </nav>

        <div class="border-t border-on-primary/15 p-3">
          <button
            type="button"
            class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-on-primary/85 hover:bg-primary-hover hover:text-on-primary"
            @click="handleSignOut"
          >
            <ArrowRightStartOnRectangleIcon class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span>Sign Out</span>
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Operational Workspace -->
    <div class="flex min-w-0 flex-1 flex-col">
      <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-border bg-card px-4 lg:px-6">
        <div class="flex items-center gap-3">
          <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-border-strong text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:hidden"
            aria-label="Open admin menu"
            @click="drawerOpen = true"
          >
            <Bars3Icon class="h-6 w-6" aria-hidden="true" />
          </button>
          <span class="text-sm font-bold text-foreground">
            Private Owner Administration
          </span>
        </div>

        <RouterLink
          to="/"
          class="inline-flex min-h-11 items-center rounded-md px-3 text-xs font-bold text-accent underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
          View Public Site
        </RouterLink>
      </header>

      <main class="mx-auto w-full max-w-7xl flex-1 p-4 lg:p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>
