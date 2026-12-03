<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import {
  LockClosedIcon,
  AcademicCapIcon,
  ShieldCheckIcon,
  ArrowLeftIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { ApiError } from '@/api/http'
import PasswordInput from '@/components/PasswordInput.vue'
import { animateHeroEntrance, useGsapScope } from '@/composables/useGsapMotion'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const loginRootRef = ref<HTMLElement | null>(null)

useGsapScope(loginRootRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
})

const email = ref('')
const password = ref('')
const errorSummary = ref<string | null>(null)
const errorBoxRef = ref<HTMLDivElement | null>(null)

async function handleSubmit() {
  errorSummary.value = null
  try {
    await authStore.login(email.value.trim(), password.value)
    const redirect =
      typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/admin')
        ? route.query.redirect
        : '/admin'
    await router.push(redirect)
  } catch (err) {
    password.value = ''
    errorSummary.value =
      err instanceof ApiError
        ? err.message
        : 'Unable to sign in. Please verify your credentials and try again.'
    errorBoxRef.value?.focus()
  }
}
</script>

<template>
  <div ref="loginRootRef" class="flex min-h-screen flex-col justify-center bg-background px-4 py-10 sm:px-6">
    <div data-gsap="hero-card" class="bento-card mx-auto w-full max-w-4xl overflow-hidden rounded-[28px] shadow-(--shadow-elevated)">
      <div class="grid grid-cols-1 lg:grid-cols-12">
        <!-- Left Obsidian-Navy Atmospheric Panel -->
        <aside class="bobbin-hero-bg flex flex-col justify-between gap-8 p-7 text-on-primary sm:p-9 lg:col-span-5">
          <div class="space-y-4">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-[10px] bg-luminous-gold text-ink-dark">
                <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
              </span>
              <div>
                <p class="text-[11px] font-bold tracking-[0.16em] text-luminous-gold uppercase">
                  Private Owner Portal
                </p>
                <p class="font-editorial text-xl font-medium text-on-primary">
                  My Graduation Journey
                </p>
              </div>
            </div>

            <div class="h-px bg-dark-border" aria-hidden="true" />

            <p class="text-sm leading-relaxed text-dark-muted">
              Verify incoming GCash, Maya, and bank transfers against your receiving accounts, manage itemized expenses, and inspect immutable audit logs.
            </p>
          </div>

          <ul class="space-y-2.5 text-xs text-dark-muted">
            <li class="flex items-center gap-2">
              <ShieldCheckIcon class="h-4 w-4 shrink-0 text-luminous-gold" aria-hidden="true" />
              <span>Single owner account · no public registration</span>
            </li>
            <li class="flex items-center gap-2">
              <ShieldCheckIcon class="h-4 w-4 shrink-0 text-luminous-gold" aria-hidden="true" />
              <span>Private receipt viewing with audit logging</span>
            </li>
            <li class="flex items-center gap-2">
              <ShieldCheckIcon class="h-4 w-4 shrink-0 text-luminous-gold" aria-hidden="true" />
              <span>Protected Sanctum session &amp; rate-limited sign-in</span>
            </li>
          </ul>
        </aside>

        <!-- Right Sign-In Form -->
        <div class="p-7 sm:p-10 lg:col-span-7">
          <div class="inline-flex items-center gap-2 rounded-full bg-luminous-gold px-3.5 py-1 text-ink-dark">
            <LockClosedIcon class="h-3.5 w-3.5" aria-hidden="true" />
            <span class="text-[11px] font-bold tracking-[0.14em] uppercase">Private Access</span>
          </div>
          <h1 class="mt-3 font-editorial text-4xl font-normal text-foreground">
            Owner Sign In.
          </h1>
          <p class="mt-1.5 text-sm text-muted-foreground">
            Restricted to the sole administrator of My Graduation Journey.
          </p>

          <div
            v-if="errorSummary"
            ref="errorBoxRef"
            role="alert"
            tabindex="-1"
            class="mt-5 rounded-xl border border-status-rejected-fg/30 bg-status-rejected-bg/95 p-3.5 text-sm text-status-rejected-fg focus:ring-2 focus:ring-ring focus:outline-none"
          >
            {{ errorSummary }}
          </div>

          <form class="mt-6 space-y-4.5" @submit.prevent="handleSubmit">
            <div>
              <label for="owner-email" class="block text-sm font-bold text-foreground">
                Email Address
              </label>
              <input
                id="owner-email"
                v-model.trim="email"
                type="email"
                required
                autocomplete="username"
                class="glass-input mt-1.5 block min-h-12 w-full rounded-xl px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div>
              <label for="owner-password" class="block text-sm font-bold text-foreground">
                Password
              </label>
              <div class="mt-1.5">
                <PasswordInput
                  id="owner-password"
                  v-model="password"
                  required
                  autocomplete="current-password"
                  input-class="min-h-12 text-base"
                />
              </div>
            </div>

            <button
              type="submit"
              :disabled="authStore.loading"
              :aria-busy="authStore.loading"
              class="btn-bobbin-dark inline-flex min-h-12 w-full items-center justify-center rounded-full px-6 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
            >
              {{ authStore.loading ? 'Signing in…' : 'Sign In' }}
            </button>
          </form>

          <div class="mt-7 border-t border-border/70 pt-5">
            <RouterLink
              to="/"
              class="inline-flex min-h-11 items-center gap-1.5 text-xs font-bold text-muted-foreground underline-offset-4 hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
              <span>Return to Public Website</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
