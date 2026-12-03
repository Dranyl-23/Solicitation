<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import {
  LockClosedIcon,
  AcademicCapIcon,
  CheckIcon,
  ArrowLeftIcon,
  ArrowUpRightIcon,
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
  <div ref="loginRootRef" class="flex min-h-screen flex-col justify-center bg-background px-3 py-8 sm:px-6">
    <div
      data-gsap="hero-card"
      class="mx-auto grid w-full max-w-5xl grid-cols-1 gap-4 lg:grid-cols-12"
    >
      <!-- Left Overtake Dark Teal Architectural Panel -->
      <aside class="overtake-shell-teal flex flex-col justify-between gap-8 rounded-[26px] p-7 sm:rounded-[30px] sm:p-10 lg:col-span-5">
        <div class="overtake-hairlines-dark pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative z-10 space-y-6">
          <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-overtake-lime text-ink-dark">
              <AcademicCapIcon class="h-5 w-5" aria-hidden="true" />
            </span>
            <div>
              <p class="text-[11px] font-bold tracking-[0.14em] text-overtake-lime uppercase">
                Private Owner Portal
              </p>
              <p class="text-lg font-bold tracking-[-0.03em] text-on-primary">
                My Graduation Journey
              </p>
            </div>
          </div>

          <h2 class="text-2xl leading-[1.16] font-semibold tracking-[-0.03em] text-on-primary sm:text-3xl">
            Verify transfers.
            <span class="block text-overtake-lime">Keep every peso transparent.</span>
          </h2>

          <p class="text-sm leading-relaxed text-dark-muted">
            Match incoming GCash, Maya, and bank transfers against your receiving accounts, manage itemized expenses, and review immutable audit logs.
          </p>
        </div>

        <ul class="relative z-10 space-y-3 border-t border-on-primary/10 pt-6 text-xs text-dark-muted sm:text-sm">
          <li class="flex items-start gap-2.5">
            <CheckIcon class="mt-0.5 h-4 w-4 shrink-0 text-overtake-lime" aria-hidden="true" />
            <span>Single owner account · no public registration</span>
          </li>
          <li class="flex items-start gap-2.5">
            <CheckIcon class="mt-0.5 h-4 w-4 shrink-0 text-overtake-lime" aria-hidden="true" />
            <span>Private receipt viewing with full audit trail</span>
          </li>
          <li class="flex items-start gap-2.5">
            <CheckIcon class="mt-0.5 h-4 w-4 shrink-0 text-overtake-lime" aria-hidden="true" />
            <span>Protected Sanctum session &amp; rate-limited sign-in</span>
          </li>
        </ul>
      </aside>

      <!-- Right Overtake Stone Sign-In Panel -->
      <section class="overtake-shell-light rounded-[26px] p-6 sm:rounded-[30px] sm:p-10 lg:col-span-7">
        <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />

        <div class="relative z-10">
          <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1.5 text-xs font-semibold text-foreground shadow-2xs">
            <LockClosedIcon class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
            <span>Private Access</span>
          </span>

          <h1 class="mt-4 text-3xl leading-[1.08] font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
            Owner sign in.
          </h1>
          <p class="mt-1.5 text-sm text-muted-foreground">
            Restricted to the sole administrator of My Graduation Journey.
          </p>

          <div
            v-if="errorSummary"
            ref="errorBoxRef"
            role="alert"
            tabindex="-1"
            class="mt-5 rounded-2xl border border-status-rejected-fg/30 bg-status-rejected-bg p-3.5 text-sm text-status-rejected-fg focus:ring-2 focus:ring-ring focus:outline-none"
          >
            {{ errorSummary }}
          </div>

          <form class="mt-6 space-y-5 rounded-[22px] bg-card p-5 sm:p-6" @submit.prevent="handleSubmit">
            <div>
              <label for="owner-email" class="block text-xs font-bold tracking-wider text-foreground uppercase">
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
              <label for="owner-password" class="block text-xs font-bold tracking-wider text-foreground uppercase">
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
              class="btn-overtake-dark group inline-flex min-h-13 w-full items-center justify-between gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
            >
              <span>{{ authStore.loading ? 'Signing in…' : 'Sign In to Owner Portal' }}</span>
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-overtake-lime text-ink-dark transition-transform duration-200 group-hover:scale-105"
                aria-hidden="true"
              >
                <ArrowUpRightIcon class="h-4 w-4" />
              </span>
            </button>
          </form>

          <div class="mt-6">
            <RouterLink
              to="/"
              class="btn-overtake-outline inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-xs font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
              <span>Return to Public Website</span>
            </RouterLink>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>
