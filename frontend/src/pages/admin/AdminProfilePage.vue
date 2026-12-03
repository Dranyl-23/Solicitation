<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api/adminApi'
import { ApiError, type FieldErrors } from '@/api/http'
import { useAuthStore } from '@/stores/auth'
import FormErrorSummary from '@/components/FormErrorSummary.vue'

const authStore = useAuthStore()

const name = ref('')
const email = ref('')
const profileBusy = ref(false)
const profileSuccess = ref<string | null>(null)
const profileError = ref<string | null>(null)
const profileFieldErrors = ref<FieldErrors>({})

const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const passwordBusy = ref(false)
const passwordSuccess = ref<string | null>(null)
const passwordError = ref<string | null>(null)
const passwordFieldErrors = ref<FieldErrors>({})

async function saveProfile(): Promise<void> {
  profileBusy.value = true
  profileSuccess.value = null
  profileError.value = null
  profileFieldErrors.value = {}
  try {
    const updated = await adminApi.updateProfile({
      name: name.value.trim(),
      email: email.value.trim(),
    })
    authStore.user = updated
    profileSuccess.value = 'Owner profile updated.'
  } catch (err) {
    if (err instanceof ApiError) {
      profileError.value = err.message
      profileFieldErrors.value = err.fieldErrors
    } else {
      profileError.value = 'Unable to update profile.'
    }
  } finally {
    profileBusy.value = false
  }
}

async function savePassword(): Promise<void> {
  passwordBusy.value = true
  passwordSuccess.value = null
  passwordError.value = null
  passwordFieldErrors.value = {}
  try {
    await adminApi.updatePassword({
      current_password: currentPassword.value,
      password: newPassword.value,
      password_confirmation: confirmPassword.value,
    })
    currentPassword.value = ''
    newPassword.value = ''
    confirmPassword.value = ''
    passwordSuccess.value = 'Password updated successfully.'
  } catch (err) {
    currentPassword.value = ''
    newPassword.value = ''
    confirmPassword.value = ''
    if (err instanceof ApiError) {
      passwordError.value = err.message
      passwordFieldErrors.value = err.fieldErrors
    } else {
      passwordError.value = 'Unable to update password.'
    }
  } finally {
    passwordBusy.value = false
  }
}

onMounted(() => {
  if (authStore.user) {
    name.value = authStore.user.name
    email.value = authStore.user.email
  }
})
</script>

<template>
  <div class="max-w-3xl space-y-6">
    <header>
      <h1 class="font-editorial text-3xl font-semibold text-foreground">
        Profile &amp; Password Settings
      </h1>
      <p class="mt-1 text-sm text-muted-foreground">
        Manage your sole private owner account credentials.
      </p>
    </header>

    <!-- Owner Profile -->
    <section class="space-y-4 rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
      <h2 class="font-editorial text-xl font-semibold text-foreground">Account Details</h2>

      <div
        v-if="profileSuccess"
        role="status"
        class="rounded-md border border-status-verified-fg/30 bg-status-verified-bg p-3 text-sm font-medium text-status-verified-fg"
      >
        {{ profileSuccess }}
      </div>
      <FormErrorSummary :summary-message="profileError" :field-errors="profileFieldErrors" />

      <form class="space-y-4" @submit.prevent="saveProfile">
        <div>
          <label for="prof-name" class="block text-xs font-bold text-foreground">Owner Name *</label>
          <input
            id="prof-name"
            v-model.trim="name"
            type="text"
            required
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="prof-email" class="block text-xs font-bold text-foreground">Owner Email *</label>
          <input
            id="prof-email"
            v-model.trim="email"
            type="email"
            required
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="profileBusy"
          class="inline-flex min-h-11 items-center rounded-md bg-primary px-5 text-sm font-bold text-on-primary hover:bg-primary-hover disabled:opacity-50"
        >
          {{ profileBusy ? 'Saving…' : 'Save Profile' }}
        </button>
      </form>
    </section>

    <!-- Change Password -->
    <section class="space-y-4 rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
      <h2 class="font-editorial text-xl font-semibold text-foreground">Change Password</h2>
      <p class="text-xs text-muted-foreground">
        Password must be at least 12 characters and include mixed-case letters and numbers.
      </p>

      <div
        v-if="passwordSuccess"
        role="status"
        class="rounded-md border border-status-verified-fg/30 bg-status-verified-bg p-3 text-sm font-medium text-status-verified-fg"
      >
        {{ passwordSuccess }}
      </div>
      <FormErrorSummary :summary-message="passwordError" :field-errors="passwordFieldErrors" />

      <form class="space-y-4" @submit.prevent="savePassword">
        <div>
          <label for="pwd-current" class="block text-xs font-bold text-foreground">Current Password *</label>
          <input
            id="pwd-current"
            v-model="currentPassword"
            type="password"
            required
            autocomplete="current-password"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="pwd-new" class="block text-xs font-bold text-foreground">New Password *</label>
          <input
            id="pwd-new"
            v-model="newPassword"
            type="password"
            required
            minlength="12"
            autocomplete="new-password"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="pwd-confirm" class="block text-xs font-bold text-foreground">Confirm New Password *</label>
          <input
            id="pwd-confirm"
            v-model="confirmPassword"
            type="password"
            required
            minlength="12"
            autocomplete="new-password"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="passwordBusy"
          class="inline-flex min-h-11 items-center rounded-md bg-primary px-5 text-sm font-bold text-on-primary hover:bg-primary-hover disabled:opacity-50"
        >
          {{ passwordBusy ? 'Updating…' : 'Update Password' }}
        </button>
      </form>
    </section>
  </div>
</template>
