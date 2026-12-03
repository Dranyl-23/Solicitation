<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useSiteStore } from '@/stores/site'

const props = defineProps<{
  policyType: 'privacy' | 'donation'
}>()

const siteStore = useSiteStore()

const heading = computed(() =>
  props.policyType === 'privacy'
    ? 'Privacy Policy'
    : 'Donation & Refund Policy',
)

const customContent = computed(() =>
  props.policyType === 'privacy'
    ? siteStore.settings?.privacy_policy
    : siteStore.settings?.donation_policy,
)

onMounted(() => {
  void siteStore.ensureSettingsLoaded()
})
</script>

<template>
  <article class="mx-auto max-w-3xl space-y-6 rounded-lg border border-border bg-card p-6 shadow-(--shadow-card) sm:p-10">
    <header class="border-b border-border pb-4">
      <p class="text-xs font-bold tracking-widest text-accent uppercase">
        Transparency &amp; Trust
      </p>
      <h1 class="mt-2 font-editorial text-3xl font-semibold text-foreground sm:text-4xl">
        {{ heading }}
      </h1>
    </header>

    <div
      v-if="customContent && customContent.trim() !== ''"
      class="whitespace-pre-line text-base leading-relaxed text-foreground/90"
    >
      {{ customContent }}
    </div>

    <div v-else-if="policyType === 'privacy'" class="space-y-4 text-base leading-relaxed text-muted-foreground">
      <p>
        We collect only the information needed to record and manually verify voluntary graduation contributions. Donor names, email addresses, and personal messages are optional, and no visitor account is required.
      </p>
      <p>
        Public supporter recognition is <strong>off by default</strong> and displays your chosen name and verified contribution amount only when you explicitly consent and your transfer has been verified.
      </p>
      <p>
        Email addresses, transfer reference numbers, private messages, and uploaded payment receipts are stored privately outside the public web root and are accessible solely to the site owner for verification and record-keeping.
      </p>
    </div>

    <div v-else class="space-y-4 text-base leading-relaxed text-muted-foreground">
      <p>
        Contributions made through My Graduation Journey are voluntary personal gifts supporting graduation-related expenses. Transfers are sent manually via GCash, Maya, or bank transfer outside this website.
      </p>
      <p>
        An uploaded screenshot or receipt PDF is treated as supporting evidence only. Only transfers independently verified against the actual receiving account are counted toward the public fundraising progress.
      </p>
      <p>
        If a verified transfer is later refunded in full (for example, due to an accidental duplicate transfer), the donation status is updated to <strong>Refunded</strong> with a recorded reason and removed from the net fundraising total while retaining an immutable audit history.
      </p>
    </div>
  </article>
</template>
