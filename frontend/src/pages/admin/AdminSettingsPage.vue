<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api/adminApi'
import { ApiError, type FieldErrors } from '@/api/http'
import FormErrorSummary from '@/components/FormErrorSummary.vue'

const loading = ref(true)
const saving = ref(false)
const error = ref<string | null>(null)
const fieldErrors = ref<FieldErrors>({})
const successMessage = ref<string | null>(null)

const siteTitle = ref('My Graduation Journey')
const tagline = ref('')
const ownerDisplayName = ref('')
const goalAmount = ref('30000.00')
const storyTitle = ref('')
const storyBody = ref('')
const contactEmail = ref('')
const contactNote = ref('')
const privacyPolicy = ref('')
const donationPolicy = ref('')
const portraitUrl = ref<string | null>(null)
const portraitFile = ref<File | null>(null)
const removePortrait = ref(false)
const portraitInputRef = ref<HTMLInputElement | null>(null)

async function loadSettings(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const s = await adminApi.getSettings()
    siteTitle.value = s.site_title
    tagline.value = s.tagline ?? ''
    ownerDisplayName.value = s.owner_display_name ?? ''
    goalAmount.value = s.goal_amount
    storyTitle.value = s.story_title ?? ''
    storyBody.value = s.story_body ?? ''
    contactEmail.value = s.contact_email ?? ''
    contactNote.value = s.contact_note ?? ''
    privacyPolicy.value = s.privacy_policy ?? ''
    donationPolicy.value = s.donation_policy ?? ''
    portraitUrl.value = s.portrait_url
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load settings.'
  } finally {
    loading.value = false
  }
}

function onPortraitSelected(event: Event): void {
  const input = event.target as HTMLInputElement
  portraitFile.value = input.files?.[0] ?? null
}

async function saveSettings(): Promise<void> {
  saving.value = true
  error.value = null
  fieldErrors.value = {}
  successMessage.value = null
  try {
    const fd = new FormData()
    fd.append('site_title', siteTitle.value.trim())
    fd.append('tagline', tagline.value.trim())
    fd.append('owner_display_name', ownerDisplayName.value.trim())
    fd.append('goal_amount', goalAmount.value.trim())
    fd.append('story_title', storyTitle.value.trim())
    fd.append('story_body', storyBody.value)
    fd.append('contact_email', contactEmail.value.trim())
    fd.append('contact_note', contactNote.value)
    fd.append('privacy_policy', privacyPolicy.value)
    fd.append('donation_policy', donationPolicy.value)
    if (removePortrait.value) fd.append('remove_portrait', '1')
    if (portraitFile.value) fd.append('portrait', portraitFile.value)

    const updated = await adminApi.updateSettings(fd)
    portraitUrl.value = updated.portrait_url
    portraitFile.value = null
    removePortrait.value = false
    if (portraitInputRef.value) portraitInputRef.value.value = ''
    successMessage.value = 'Site & fundraising settings saved and recorded in audit logs.'
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = err.message
      fieldErrors.value = err.fieldErrors
    } else {
      error.value = 'Unable to save settings.'
    }
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  void loadSettings()
})
</script>

<template>
  <div class="space-y-6">
    <header>
      <h1 class="font-editorial text-3xl font-semibold text-foreground">
        Site &amp; Fundraising Settings
      </h1>
      <p class="mt-1 text-sm text-muted-foreground">
        Configure your PHP fundraising target, graduation story, optional portrait, public contact details, and policy copy.
      </p>
    </header>

    <div
      v-if="successMessage"
      role="status"
      class="rounded-md border border-status-verified-fg/30 bg-status-verified-bg p-3.5 text-sm font-medium text-status-verified-fg"
    >
      {{ successMessage }}
    </div>

    <FormErrorSummary :summary-message="error" :field-errors="fieldErrors" />

    <div v-if="loading" class="rounded-lg border border-border bg-card p-8 text-center text-sm text-muted-foreground">
      Loading settings…
    </div>

    <form
      v-else
      class="space-y-6 rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)"
      @submit.prevent="saveSettings"
    >
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="set-title" class="block text-xs font-bold text-foreground">Site Title *</label>
          <input
            id="set-title"
            v-model.trim="siteTitle"
            type="text"
            required
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-goal" class="block text-xs font-bold text-foreground">Fundraising Goal (PHP) *</label>
          <input
            id="set-goal"
            v-model.trim="goalAmount"
            type="text"
            inputmode="decimal"
            required
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 font-mono text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-owner" class="block text-xs font-bold text-foreground">Owner Display Name</label>
          <input
            id="set-owner"
            v-model.trim="ownerDisplayName"
            type="text"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-email" class="block text-xs font-bold text-foreground">Public Contact Email</label>
          <input
            id="set-email"
            v-model.trim="contactEmail"
            type="email"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div class="sm:col-span-2">
          <label for="set-tagline" class="block text-xs font-bold text-foreground">Short Tagline</label>
          <input
            id="set-tagline"
            v-model.trim="tagline"
            type="text"
            maxlength="280"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>
      </div>

      <!-- Optional Portrait -->
      <div class="border-t border-border pt-5">
        <label for="set-portrait" class="block text-xs font-bold text-foreground">
          Optional Portrait Photo (JPG/PNG/WebP, max 2 MB)
        </label>
        <div class="mt-2 flex flex-wrap items-center gap-4">
          <img
            v-if="portraitUrl"
            :src="portraitUrl"
            alt="Current owner portrait"
            class="h-20 w-20 rounded-md border border-border object-cover"
          />
          <div class="space-y-2">
            <input
              id="set-portrait"
              ref="portraitInputRef"
              type="file"
              accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
              class="block text-xs text-foreground"
              @change="onPortraitSelected"
            />
            <label v-if="portraitUrl" class="flex items-center gap-2 text-xs text-muted-foreground">
              <input v-model="removePortrait" type="checkbox" class="h-4 w-4 accent-primary" />
              <span>Remove current portrait</span>
            </label>
          </div>
        </div>
      </div>

      <!-- Story & Solicitation Letter -->
      <div class="space-y-4 border-t border-border pt-5">
        <div>
          <label for="set-story-title" class="block text-xs font-bold text-foreground">Story Heading</label>
          <input
            id="set-story-title"
            v-model.trim="storyTitle"
            type="text"
            class="mt-1 block min-h-11 w-full rounded-md border border-border-strong bg-card px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-story-body" class="block text-xs font-bold text-foreground">
            Personal Graduation Story / Solicitation Letter (English or Taglish)
          </label>
          <textarea
            id="set-story-body"
            v-model="storyBody"
            rows="6"
            class="mt-1 block w-full rounded-md border border-border-strong bg-card p-3 text-sm leading-relaxed text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-contact-note" class="block text-xs font-bold text-foreground">Contact Note</label>
          <textarea
            id="set-contact-note"
            v-model="contactNote"
            rows="2"
            class="mt-1 block w-full rounded-md border border-border-strong bg-card p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>
      </div>

      <!-- Policies -->
      <div class="space-y-4 border-t border-border pt-5">
        <div>
          <label for="set-privacy" class="block text-xs font-bold text-foreground">
            Custom Privacy Policy (leave blank to use default disclosure)
          </label>
          <textarea
            id="set-privacy"
            v-model="privacyPolicy"
            rows="4"
            class="mt-1 block w-full rounded-md border border-border-strong bg-card p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="set-donation-policy" class="block text-xs font-bold text-foreground">
            Custom Donation &amp; Refund Policy (leave blank to use default disclosure)
          </label>
          <textarea
            id="set-donation-policy"
            v-model="donationPolicy"
            rows="4"
            class="mt-1 block w-full rounded-md border border-border-strong bg-card p-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>
      </div>

      <div class="flex justify-end border-t border-border pt-4">
        <button
          type="submit"
          :disabled="saving"
          :aria-busy="saving"
          class="inline-flex min-h-11 items-center rounded-md bg-primary px-6 text-sm font-bold text-on-primary hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
        >
          {{ saving ? 'Saving…' : 'Save Settings' }}
        </button>
      </div>
    </form>
  </div>
</template>
