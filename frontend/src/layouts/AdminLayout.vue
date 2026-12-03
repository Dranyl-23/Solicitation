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
  ArrowTopRightOnSquareIcon,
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
  <div class="admin-shell flex min-h-screen text-foreground">
    <!-- Desktop Obsidian-Navy Sidebar -->
    <aside class="hidden w-66 shrink-0 flex-col border-r border-dark-border bg-ink-dark text-on-primary lg:flex">
      <div class="flex items-center gap-3 border-b border-dark-border px-5 py-5">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] bg-luminous-gold text-ink-dark">
          <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
          <p class="text-[11px] font-bold tracking-[0.16em] text-luminous-gold uppercase">
            Owner Portal
          </p>
          <p class="truncate font-editorial text-lg font-medium text-on-primary">
            Graduation Journey
          </p>
        </div>
      </div>

      <nav class="flex-1 space-y-5 px-3 py-5" aria-label="Owner administration">
        <div>
          <p class="px-3 pb-1.5 text-[11px] font-bold tracking-widest text-dark-subtle uppercase">
            Operations
          </p>
          <div class="space-y-1">
            <RouterLink
              v-for="item in operationsNav"
              :key="item.to"
              :to="item.to"
              class="flex min-h-11 items-center gap-3 rounded-xl border-l-3 border-transparent px-3 text-sm font-medium text-dark-muted transition-colors hover:bg-on-primary/8 hover:text-on-primary focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
              exact-active-class="border-luminous-gold bg-luminous-gold/14 text-on-primary font-bold"
            >
              <component :is="item.icon" class="h-5 w-5 shrink-0 text-luminous-gold" aria-hidden="true" />
              <span>{{ item.label }}</span>
            </RouterLink>
          </div>
        </div>

        <div>
          <p class="px-3 pb-1.5 text-[11px] font-bold tracking-widest text-dark-subtle uppercase">
            Configuration
          </p>
          <div class="space-y-1">
            <RouterLink
              v-for="item in configNav"
              :key="item.to"
              :to="item.to"
              class="flex min-h-11 items-center gap-3 rounded-xl border-l-3 border-transparent px-3 text-sm font-medium text-dark-muted transition-colors hover:bg-on-primary/8 hover:text-on-primary focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
              exact-active-class="border-luminous-gold bg-luminous-gold/14 text-on-primary font-bold"
            >
              <component :is="item.icon" class="h-5 w-5 shrink-0 text-luminous-gold" aria-hidden="true" />
              <span>{{ item.label }}</span>
            </RouterLink>
          </div>
        </div>
      </nav>

      <div class="space-y-2 border-t border-dark-border p-3.5">
        <div v-if="authStore.user" class="rounded-xl border border-dark-border bg-dark-surface px-3 py-2">
          <p class="truncate text-xs font-bold text-on-primary">{{ authStore.user.name }}</p>
          <p class="truncate text-[11px] text-dark-subtle">{{ authStore.user.email }}</p>
        </div>
        <button
          type="button"
          class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-dark-muted transition-colors hover:bg-on-primary/8 hover:text-on-primary focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
          @click="requestSignOut"
        >
          <ArrowRightStartOnRectangleIcon class="h-5 w-5 shrink-0 text-luminous-gold" aria-hidden="true" />
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <!-- Mobile Frosted Sidebar Drawer -->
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
      <aside class="relative z-50 flex w-68 flex-col bg-ink-dark text-on-primary">
        <div class="flex items-center justify-between border-b border-dark-border px-4 py-4">
          <span class="text-xs font-bold tracking-widest text-luminous-gold uppercase">
            Owner Portal
          </span>
          <button
            type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-on-primary hover:bg-on-primary/10 focus-visible:ring-2 focus-visible:ring-luminous-gold focus-visible:outline-none"
            aria-label="Close navigation menu"
            @click="drawerOpen = false"
          >
            <XMarkIcon class="h-6 w-6" aria-hidden="true" />
          </button>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-4">
          <RouterLink
            v-for="item in [...operationsNav, ...configNav]"
            :key="item.to"
            :to="item.to"
            class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-dark-muted hover:bg-on-primary/8 hover:text-on-primary"
            exact-active-class="bg-luminous-gold/14 text-on-primary font-bold"
            @click="drawerOpen = false"
          >
            <component :is="item.icon" class="h-5 w-5 shrink-0 text-luminous-gold" aria-hidden="true" />
            <span>{{ item.label }}</span>
          </RouterLink>
        </nav>

        <div class="border-t border-dark-border p-3">
          <button
            type="button"
            class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-dark-muted hover:bg-on-primary/8 hover:text-on-primary"
            @click="requestSignOut"
          >
            <ArrowRightStartOnRectangleIcon class="h-5 w-5 shrink-0 text-luminous-gold" aria-hidden="true" />
            <span>Sign Out</span>
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Operational Workspace -->
    <div class="flex min-w-0 flex-1 flex-col">
      <header class="sticky top-0 z-20 px-4 pt-3 lg:px-8">
        <div class="glass-chrome flex h-15 items-center justify-between rounded-2xl px-4">
          <div class="flex items-center gap-3">
            <button
              type="button"
              class="glass-pill inline-flex h-11 w-11 items-center justify-center rounded-xl text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:hidden"
              aria-label="Open admin menu"
              @click="drawerOpen = true"
            >
              <Bars3Icon class="h-6 w-6" aria-hidden="true" />
            </button>
            <p class="text-xs font-bold tracking-[0.16em] text-accent uppercase">
              Private Administration
            </p>
          </div>

          <RouterLink
            to="/"
            class="glass-pill inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            <span>View Public Site</span>
            <ArrowTopRightOnSquareIcon class="h-4 w-4 text-accent" aria-hidden="true" />
          </RouterLink>
        </div>
      </header>

      <main class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6 lg:p-8">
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
