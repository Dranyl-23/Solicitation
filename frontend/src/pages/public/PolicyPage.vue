<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ShieldCheckIcon, ArrowLeftIcon } from '@heroicons/vue/24/outline'
import { animateHeroEntrance, useGsapScope } from '@/composables/useGsapMotion'
import { useSiteStore } from '@/stores/site'

const props = defineProps<{
  policyType: 'privacy' | 'donation'
}>()

const siteStore = useSiteStore()
const policyRef = ref<HTMLElement | null>(null)

useGsapScope(policyRef, ({ root, reducedMotion }) => {
  animateHeroEntrance(root, reducedMotion)
})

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
  <div ref="policyRef" class="mx-auto max-w-3xl space-y-6 px-5 py-12 sm:px-8 sm:py-16">
    <RouterLink
      data-gsap="hero-item"
      to="/"
      class="glass-pill inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-bold text-foreground transition-colors"
    >
      <ArrowLeftIcon class="h-4 w-4 text-accent" aria-hidden="true" />
      <span>Back to Overview</span>
    </RouterLink>

    <article data-gsap="hero-card" class="bento-card overflow-hidden rounded-[28px]">
      <div class="p-6 sm:p-10">
        <header class="space-y-2">
          <div class="flex items-center gap-2 text-accent">
            <ShieldCheckIcon class="h-5 w-5" aria-hidden="true" />
            <p class="eyebrow">
              Transparency &amp; Trust
            </p>
          </div>
          <h1 class="font-editorial text-4xl font-normal text-foreground sm:text-5xl">
            {{ heading }}
          </h1>
        </header>

        <div class="editorial-rule my-6" aria-hidden="true" />

        <div
          v-if="customContent && customContent.trim() !== ''"
          class="max-w-[65ch] whitespace-pre-line text-base leading-[1.75] text-foreground/90"
        >
          {{ customContent }}
        </div>

        <div v-else-if="policyType === 'privacy'" class="max-w-[65ch] space-y-5 text-base leading-[1.75] text-foreground/85">
          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              1. Minimal Information Collected
            </h2>
            <p class="text-muted-foreground">
              We collect only the information needed to record and manually verify voluntary graduation contributions. Donor names, email addresses, and personal messages are optional, and no visitor account is required.
            </p>
          </section>

          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              2. Consent-First Public Recognition
            </h2>
            <p class="text-muted-foreground">
              Public supporter recognition is <strong class="text-foreground">off by default</strong> and displays your chosen name and verified contribution amount only when you explicitly consent and your transfer has been verified.
            </p>
          </section>

          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              3. Private Receipt &amp; Data Protection
            </h2>
            <p class="text-muted-foreground">
              Email addresses, transfer reference numbers, private notes, and uploaded payment receipts are stored privately outside the public web root and are accessible solely to the site owner for verification and record-keeping.
            </p>
          </section>
        </div>

        <div v-else class="max-w-[65ch] space-y-5 text-base leading-[1.75] text-foreground/85">
          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              1. Voluntary Personal Contributions
            </h2>
            <p class="text-muted-foreground">
              Contributions made through My Graduation Journey are voluntary personal gifts supporting graduation-related expenses. Transfers are sent manually via GCash, Maya, or bank transfer outside this website.
            </p>
          </section>

          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              2. Manual Account Verification
            </h2>
            <p class="text-muted-foreground">
              An uploaded screenshot or receipt PDF is treated as supporting evidence only. Only transfers independently verified against the actual receiving account are counted toward the public fundraising progress.
            </p>
          </section>

          <section class="space-y-1.5">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
              3. Full Refunds &amp; Immutable Audit Trail
            </h2>
            <p class="text-muted-foreground">
              If a verified transfer is later refunded in full (for example, due to an accidental duplicate transfer), the donation status is updated to <strong class="text-foreground">Refunded</strong> with a recorded reason and removed from the net fundraising total while retaining an immutable audit history.
            </p>
          </section>
        </div>

        <div class="mt-8 border-t border-border/70 pt-6">
          <RouterLink
            to="/donate"
            class="btn-bobbin-dark inline-flex min-h-11 items-center rounded-full px-6 text-sm font-bold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          >
            Continue to Donation Instructions
          </RouterLink>
        </div>
      </div>
    </article>
  </div>
</template>
