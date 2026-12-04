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
  <div ref="policyRef" class="mx-auto max-w-[1840px] space-y-6 px-3 pt-2 pb-16 sm:px-5 sm:pt-3 lg:px-6">
    <div class="mx-auto max-w-5xl">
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
      class="overtake-shell-light mx-auto max-w-5xl px-6 py-10 sm:px-12 sm:py-14"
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
                1. Only What Is Needed
              </h2>
              <p class="text-muted-foreground">
                We only ask for what is needed to confirm your gift. Your name, email address, and personal note are all optional, and you never need to create an account.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                2. Your Name Is Private by Default
              </h2>
              <p class="text-muted-foreground">
                Showing your name on the Supporters wall is <strong class="text-foreground">off by default</strong>. Your name and confirmed gift amount only appear publicly if you check the permission box yourself and once your transfer is confirmed.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                3. Private Receipts &amp; Personal Details
              </h2>
              <p class="text-muted-foreground">
                Your email address, reference number, personal message, and uploaded receipt photo or PDF are kept strictly private and can only be viewed by me to confirm your transfer.
              </p>
            </section>
          </div>

          <div v-else class="max-w-[65ch] space-y-6 text-base leading-[1.75] text-foreground/85">
            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                1. Voluntary Personal Gifts
              </h2>
              <p class="text-muted-foreground">
                Donations sent through My Graduation Journey are voluntary personal gifts helping with my graduation expenses. All transfers happen directly in your own GCash, Maya, or bank app.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                2. Personal Confirmation First
              </h2>
              <p class="text-muted-foreground">
                Your uploaded receipt helps me match your transfer quickly, and I always check my actual receiving account before adding any gift to the public progress total.
              </p>
            </section>

            <section class="space-y-1.5">
              <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
                3. Refunds &amp; Clear Records
              </h2>
              <p class="text-muted-foreground">
                If a confirmed gift is ever returned in full (for example, an accidental duplicate transfer), I mark it as <strong class="text-foreground">Refunded</strong> with a note and remove it from the public total so the numbers stay completely accurate.
              </p>
            </section>
          </div>

          <div class="mt-8 border-t border-border pt-6">
            <RouterLink
              to="/donate"
              class="btn-overtake-dark group inline-flex min-h-12 items-center gap-3 rounded-full py-1.5 pr-1.5 pl-6 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              <span>Go to How to Donate</span>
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
