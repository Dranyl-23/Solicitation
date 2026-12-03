<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { LockClosedIcon } from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { ApiError } from '@/api/http'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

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
  <div class="flex min-h-screen items-center justify-center bg-background px-4 py-12">
    <div class="w-full max-w-md rounded-lg border border-border bg-card p-8 shadow-(--shadow-card)">
      <div class="flex items-center gap-2 text-accent">
        <LockClosedIcon class="h-5 w-5" aria-hidden="true" />
        <span class="text-xs font-bold tracking-widest uppercase">Private Access</span>
      </div>
      <h1 class="mt-2 font-editorial text-3xl font-semibold text-foreground">
        Owner Sign In
      </h1>
      <p class="mt-2 text-sm text-muted-foreground">
        Restricted to the sole administrator of My Graduation Journey.
      </p>

      <div
        v-if="errorSummary"
        ref="errorBoxRef"
        role="alert"
        tabindex="-1"
        class="mt-5 rounded-md border border-status-rejected-fg/30 bg-status-rejected-bg p-3.5 text-sm text-status-rejected-fg focus:outline-none"
      >
        {{ errorSummary }}
      </div>

      <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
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
            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="owner-password" class="block text-sm font-bold text-foreground">
            Password
          </label>
          <input
            id="owner-password"
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3.5 text-base text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          :aria-busy="authStore.loading"
          class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-bold text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
        >
          {{ authStore.loading ? 'Signing in…' : 'Sign In' }}
        </button>
      </form>

      <div class="mt-6 border-t border-border pt-4 text-center">
        <RouterLink
          to="/"
          class="text-xs font-bold text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
        >
          Return to Public Website
        </RouterLink>
      </div>
    </div>
  </div>
</template>
