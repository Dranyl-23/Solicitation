<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { adminApi } from '@/api/adminApi'
import { ApiError, type FieldErrors } from '@/api/http'
import { useAuthStore } from '@/stores/auth'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import PasswordInput from '@/components/PasswordInput.vue'

const authStore = useAuthStore()

const name = ref('')
const email = ref('')
const profileCurrentPassword = ref('')
const profileBusy = ref(false)
const profileSuccess = ref<string | null>(null)
const profileError = ref<string | null>(null)
const profileFieldErrors = ref<FieldErrors>({})

const isChangingEmail = computed(
  () =>
    email.value.trim().toLowerCase() !==
    (authStore.user?.email ?? '').trim().toLowerCase(),
)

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
      ...(isChangingEmail.value ? { current_password: profileCurrentPassword.value } : {}),
    })
    authStore.user = updated
    profileCurrentPassword.value = ''
    profileSuccess.value = 'Owner profile updated.'
  } catch (err) {
    profileCurrentPassword.value = ''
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
    <!-- Overtake Header Strip -->
    <header class="overtake-shell-light rounded-[26px] px-5 py-6 sm:px-7">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10 space-y-2">
        <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1 text-xs font-semibold text-foreground shadow-2xs">
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          <span>Owner credentials</span>
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
        </span>
        <h1 class="text-3xl font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
          Profile &amp; Password Settings
        </h1>
        <p class="text-sm text-muted-foreground">
          Manage your sole private owner account credentials.
        </p>
      </div>
    </header>

    <!-- Owner Profile -->
    <section class="space-y-4 rounded-[26px] bg-surface-subtle p-5 sm:p-6">
      <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">Account Details</h2>

      <div
        v-if="profileSuccess"
        role="status"
        class="rounded-2xl border border-status-verified-fg/30 bg-status-verified-bg p-3.5 text-sm font-medium text-status-verified-fg"
      >
        {{ profileSuccess }}
      </div>
      <FormErrorSummary
        :summary-message="profileError"
        :field-errors="profileFieldErrors"
        :field-id-map="{
          name: 'prof-name',
          email: 'prof-email',
          current_password: 'prof-current-password',
        }"
      />

      <form class="space-y-4 rounded-[20px] bg-card p-5" @submit.prevent="saveProfile">
        <div>
          <label for="prof-name" class="block text-xs font-bold text-foreground">Owner Name *</label>
          <input
            id="prof-name"
            v-model.trim="name"
            type="text"
            required
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="prof-email" class="block text-xs font-bold text-foreground">Owner Email *</label>
          <input
            id="prof-email"
            v-model.trim="email"
            type="email"
            required
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div
          v-if="isChangingEmail"
          class="rounded-2xl border border-border bg-surface-subtle p-4"
        >
          <label for="prof-current-password" class="block text-xs font-bold text-foreground">
            Current Password *
          </label>
          <p id="prof-current-password-help" class="mt-0.5 text-xs text-muted-foreground">
            Enter your current password to confirm changing your owner login email.
          </p>
          <div class="mt-2">
            <PasswordInput
              id="prof-current-password"
              v-model="profileCurrentPassword"
              required
              autocomplete="current-password"
              aria-describedby="prof-current-password-help prof-current-password-error"
            />
          </div>
          <p
            v-if="profileFieldErrors.current_password"
            id="prof-current-password-error"
            class="mt-1.5 text-xs font-bold text-status-rejected-fg"
          >
            {{ profileFieldErrors.current_password[0] }}
          </p>
        </div>

        <button
          type="submit"
          :disabled="profileBusy"
          class="btn-overtake-dark inline-flex min-h-11 items-center rounded-full px-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
        >
          {{ profileBusy ? 'Saving…' : 'Save Profile' }}
        </button>
      </form>
    </section>

    <!-- Change Password -->
    <section class="space-y-4 rounded-[26px] bg-surface-subtle p-5 sm:p-6">
      <div>
        <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">Change Password</h2>
        <p class="mt-1 text-xs text-muted-foreground">
          Password must be at least 12 characters and include mixed-case letters and numbers.
        </p>
      </div>

      <div
        v-if="passwordSuccess"
        role="status"
        class="rounded-2xl border border-status-verified-fg/30 bg-status-verified-bg p-3.5 text-sm font-medium text-status-verified-fg"
      >
        {{ passwordSuccess }}
      </div>
      <FormErrorSummary :summary-message="passwordError" :field-errors="passwordFieldErrors" />

      <form class="space-y-4 rounded-[20px] bg-card p-5" @submit.prevent="savePassword">
        <div>
          <label for="pwd-current" class="block text-xs font-bold text-foreground">Current Password *</label>
          <div class="mt-1">
            <PasswordInput
              id="pwd-current"
              v-model="currentPassword"
              required
              autocomplete="current-password"
            />
          </div>
        </div>

        <div>
          <label for="pwd-new" class="block text-xs font-bold text-foreground">New Password *</label>
          <div class="mt-1">
            <PasswordInput
              id="pwd-new"
              v-model="newPassword"
              required
              minlength="12"
              autocomplete="new-password"
            />
          </div>
        </div>

        <div>
          <label for="pwd-confirm" class="block text-xs font-bold text-foreground">Confirm New Password *</label>
          <div class="mt-1">
            <PasswordInput
              id="pwd-confirm"
              v-model="confirmPassword"
              required
              minlength="12"
              autocomplete="new-password"
            />
          </div>
        </div>

        <button
          type="submit"
          :disabled="passwordBusy"
          class="btn-overtake-dark inline-flex min-h-11 items-center rounded-full px-6 text-sm font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
        >
          {{ passwordBusy ? 'Updating…' : 'Update Password' }}
        </button>
      </form>
    </section>
  </div>
</template>
