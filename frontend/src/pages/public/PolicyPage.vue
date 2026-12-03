<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowLeftIcon, ArrowUpRightIcon } from '@heroicons/vue/24/outline'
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
  <div ref="policyRef" class="mx-auto max-w-[1425px] space-y-6 px-3 pt-2 pb-16 sm:px-6 sm:pt-3 lg:px-7">
    <div class="mx-auto max-w-4xl">
      <RouterLink
        data-gsap="hero-item"
        to="/"
        class="btn-overtake-outline inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold transition-colors"
      >
        <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
        <span>Back to Overview</span>
      </RouterLink>
    </div>

    <article
      data-gsap="hero-card"
      class="overtake-shell-light mx-auto max-w-4xl px-6 py-10 sm:px-12 sm:py-14"
    >
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />

      <div class="relative z-10">
        <header class="space-y-4">
          <span class="inline-flex items-center gap-2 rounded-full bg-card px-4 py-1.5 text-xs font-medium text-foreground shadow-2xs">
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
            <span>Transparency &amp; trust</span>
            <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          </span>
          <h1 class="text-4xl leading-[1.06] font-semibold tracking-[-0.035em] text-foreground sm:text-5xl">
            {{ heading }}
          </h1>
        </header>

        <div class="mt-8 rounded-[24px] bg-card p-6 sm:p-9">
          <div
            v-if="customContent && customContent.trim() !== ''"
            class="max-w-[65ch] whitespace-pre-line text-base leading-[1.75] text-foreground/90"
          >
            {{ customContent }}
          </div>

          <div v-else-if="policyType === 'privacy'" class="max-w-[65ch] space-y-6 text-base leading-[1.75] text-foreground/85">
            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                1. Minimal Information Collected
              </h2>
              <p class="text-muted-foreground">
                We collect only the information needed to record and manually verify voluntary graduation contributions. Donor names, email addresses, and personal messages are optional, and no visitor account is required.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                2. Consent-First Public Recognition
              </h2>
              <p class="text-muted-foreground">
                Public supporter recognition is <strong class="text-foreground">off by default</strong> and displays your chosen name and verified contribution amount only when you explicitly consent and your transfer has been verified.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                3. Private Receipt &amp; Data Protection
              </h2>
              <p class="text-muted-foreground">
                Email addresses, transfer reference numbers, private notes, and uploaded payment receipts are stored privately outside the public web root and are accessible solely to the site owner for verification and record-keeping.
              </p>
            </section>
          </div>

          <div v-else class="max-w-[65ch] space-y-6 text-base leading-[1.75] text-foreground/85">
            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                1. Voluntary Personal Contributions
              </h2>
              <p class="text-muted-foreground">
                Contributions made through My Graduation Journey are voluntary personal gifts supporting graduation-related expenses. Transfers are sent manually via GCash, Maya, or bank transfer outside this website.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                2. Manual Account Verification
              </h2>
              <p class="text-muted-foreground">
                An uploaded screenshot or receipt PDF is treated as supporting evidence only. Only transfers independently verified against the actual receiving account are counted toward the public fundraising progress.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                3. Full Refunds &amp; Immutable Audit Trail
              </h2>
              <p class="text-muted-foreground">
                If a verified transfer is later refunded in full (for example, due to an accidental duplicate transfer), the donation status is updated to <strong class="text-foreground">Refunded</strong> with a recorded reason and removed from the net fundraising total while retaining an immutable audit history.
              </p>
            </section>
          </div>

          <div class="mt-8 border-t border-border pt-6">
            <RouterLink
              to="/donate"
              class="btn-overtake-dark group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <span>Continue to Donation Instructions</span>
              <span class="flex h-8 w-8 items-center justify-center rounded-full bg-card text-ink-dark group-hover:bg-overtake-lime" aria-hidden="true">
                <ArrowUpRightIcon class="h-4 w-4" />
              </span>
            </RouterLink>
          </div>
        </div>
      </div>
    </article>
  </div>
</template>
