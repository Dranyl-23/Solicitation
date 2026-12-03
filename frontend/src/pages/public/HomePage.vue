<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ShieldCheckIcon,
  HeartIcon,
  DocumentCheckIcon,
  CheckCircleIcon,
  ClockIcon,
  EnvelopeIcon,
} from '@heroicons/vue/24/outline'
import ProgressBar from '@/components/ProgressBar.vue'
import EmptyState from '@/components/EmptyState.vue'
import { useSiteStore } from '@/stores/site'
import { formatManilaDate, formatPhp } from '@/utils/format'

const siteStore = useSiteStore()

onMounted(() => {
  void siteStore.loadPublicOverview()
})
</script>

<template>
  <div class="space-y-14">
    <!-- Load Error Alert -->
    <div
      v-if="siteStore.error"
      role="alert"
      class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-status-rejected-fg/30 bg-status-rejected-bg p-4 text-sm text-status-rejected-fg"
    >
      <span>{{ siteStore.error }}</span>
      <button
        type="button"
        class="inline-flex min-h-11 items-center rounded-md border border-status-rejected-fg/40 bg-card px-4 text-xs font-bold text-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        @click="siteStore.loadPublicOverview()"
      >
        Retry
      </button>
    </div>

    <!-- Hero Section -->
    <section class="grid grid-cols-1 items-center gap-8 md:grid-cols-12">
      <div
        class="space-y-5"
        :class="siteStore.settings?.portrait_url ? 'md:col-span-8' : 'md:col-span-10'"
      >
        <p class="text-xs font-bold tracking-widest text-accent uppercase">
          Personal Graduation Fundraiser
        </p>
        <h1 class="font-editorial text-4xl font-semibold tracking-tight text-foreground sm:text-5xl">
          {{ siteStore.settings?.site_title || 'My Graduation Journey' }}
        </h1>
        <p class="max-w-[65ch] text-base leading-relaxed text-muted-foreground sm:text-lg">
          {{
            siteStore.settings?.tagline ||
            'A sincere, transparent personal effort to fund essential graduation expenses with voluntary support from family, mentors, and friends.'
          }}
        </p>

        <div class="flex flex-wrap items-center gap-3 pt-1">
          <RouterLink
            to="/donate"
            class="inline-flex min-h-11 items-center rounded-md bg-primary px-5 text-sm font-bold text-on-primary transition-colors hover:bg-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            Support My Graduation
          </RouterLink>
          <a
            href="#expenses"
            class="inline-flex min-h-11 items-center rounded-md border border-border-strong bg-card px-5 text-sm font-bold text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
          >
            View Expense Breakdown
          </a>
        </div>
      </div>

      <div v-if="siteStore.settings?.portrait_url" class="md:col-span-4">
        <div class="overflow-hidden rounded-lg border border-border bg-card p-2 shadow-(--shadow-card)">
          <img
            :src="siteStore.settings.portrait_url"
            :alt="siteStore.settings.owner_display_name || 'Graduation fundraiser owner portrait'"
            class="aspect-4/5 w-full rounded-md object-cover"
          />
        </div>
      </div>
    </section>

    <!-- Authoritative Verified Progress -->
    <section aria-labelledby="progress-heading">
      <h2 id="progress-heading" class="sr-only">Verified Fundraising Progress</h2>
      <ProgressBar
        :total-raised="siteStore.progress?.total_raised ?? '0.00'"
        :goal-amount="siteStore.progress?.goal_amount ?? '30000.00'"
        :remaining-goal="siteStore.progress?.remaining_goal ?? '30000.00'"
        :progress-percent="siteStore.progress?.progress_percent ?? 0"
        :verified-count="siteStore.progress?.verified_count ?? 0"
      />
    </section>

    <!-- Trust Principles -->
    <section aria-labelledby="principles-heading" class="grid grid-cols-1 gap-6 md:grid-cols-3">
      <h2 id="principles-heading" class="sr-only">Transparency Commitments</h2>

      <article class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
        <ShieldCheckIcon class="h-6 w-6 text-accent" aria-hidden="true" />
        <h3 class="mt-3 font-editorial text-xl font-semibold text-foreground">
          Verified Totals Only
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
          Every GCash, Maya, or bank transfer is checked directly against the receiving account before being added to the public total.
        </p>
      </article>

      <article class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
        <DocumentCheckIcon class="h-6 w-6 text-accent" aria-hidden="true" />
        <h3 class="mt-3 font-editorial text-xl font-semibold text-foreground">
          Clear Expense Breakdown
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
          Planned graduation requirements and actual paid amounts are itemized clearly so supporters know how funds are used.
        </p>
      </article>

      <article class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card)">
        <HeartIcon class="h-6 w-6 text-accent" aria-hidden="true" />
        <h3 class="mt-3 font-editorial text-xl font-semibold text-foreground">
          Privacy by Default
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
          No donor account is required. Supporter names appear publicly only with explicit opt-in consent, and uploaded receipts stay strictly private.
        </p>
      </article>
    </section>

    <!-- Graduation Story / Solicitation Letter -->
    <section
      id="story"
      aria-labelledby="story-heading"
      class="rounded-lg border border-border bg-card p-6 shadow-(--shadow-card) sm:p-10"
    >
      <p class="text-xs font-bold tracking-widest text-accent uppercase">
        My Story
      </p>
      <h2 id="story-heading" class="mt-2 font-editorial text-3xl font-semibold text-foreground">
        {{ siteStore.settings?.story_title || 'A Note on My Graduation Journey' }}
      </h2>
      <p
        v-if="siteStore.settings?.owner_display_name"
        class="mt-1 text-sm text-muted-foreground"
      >
        Written by {{ siteStore.settings.owner_display_name }}
      </p>

      <div
        v-if="siteStore.settings?.story_body"
        class="mt-6 max-w-[65ch] whitespace-pre-line text-base leading-relaxed text-foreground/90"
      >
        {{ siteStore.settings.story_body }}
      </div>
      <div v-else class="mt-6 max-w-[65ch] space-y-4 text-base leading-relaxed text-muted-foreground">
        <p>
          Thank you for taking the time to visit this page. Reaching graduation is a milestone built on years of study, perseverance, and the encouragement of people who believed in me along the way.
        </p>
        <p>
          To help cover essential graduation-related costs transparently, every intended expense is listed below and every voluntary contribution is manually verified before being reflected in the fundraising total.
        </p>
      </div>
    </section>

    <!-- Itemized Expense Breakdown (Planned vs. Actual Paid) -->
    <section id="expenses" aria-labelledby="expenses-heading" class="space-y-6">
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold tracking-widest text-accent uppercase">
            Financial Transparency
          </p>
          <h2 id="expenses-heading" class="mt-1 font-editorial text-3xl font-semibold text-foreground">
            Graduation Expense Breakdown
          </h2>
          <p class="mt-1 text-sm text-muted-foreground">
            Comparing planned graduation estimates against actual paid expenses.
          </p>
        </div>

        <div class="flex flex-wrap gap-4">
          <div class="rounded-md border border-border bg-card px-4 py-2.5">
            <p class="text-xs font-bold text-muted-foreground uppercase">Planned Total</p>
            <p class="font-mono text-lg font-medium text-foreground tabular-nums">
              {{ formatPhp(siteStore.expenseSummary.planned_total) }}
            </p>
          </div>
          <div class="rounded-md border border-border bg-card px-4 py-2.5">
            <p class="text-xs font-bold text-muted-foreground uppercase">Actual Paid</p>
            <p class="font-mono text-lg font-medium text-status-verified-fg tabular-nums">
              {{ formatPhp(siteStore.expenseSummary.actual_paid_total) }}
            </p>
          </div>
        </div>
      </div>

      <EmptyState
        v-if="!siteStore.loading && siteStore.expenses.length === 0"
        title="Expense breakdown coming soon"
        description="Itemized graduation expenses will appear here once published from the owner portal."
      />

      <div v-else-if="siteStore.expenses.length > 0">
        <!-- Desktop Table -->
        <div class="hidden overflow-hidden rounded-lg border border-border bg-card shadow-(--shadow-card) md:block">
          <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-border bg-muted text-xs font-bold tracking-wider text-muted-foreground uppercase">
              <tr>
                <th scope="col" class="px-5 py-3.5">Expense Item</th>
                <th scope="col" class="px-5 py-3.5">Category</th>
                <th scope="col" class="px-5 py-3.5 text-right">Planned (PHP)</th>
                <th scope="col" class="px-5 py-3.5 text-right">Actual Paid (PHP)</th>
                <th scope="col" class="px-5 py-3.5">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="item in siteStore.expenses" :key="item.id" class="hover:bg-background/60">
                <td class="px-5 py-4 align-top">
                  <p class="font-bold text-foreground">{{ item.title }}</p>
                  <p v-if="item.description" class="mt-0.5 text-xs text-muted-foreground">
                    {{ item.description }}
                  </p>
                </td>
                <td class="px-5 py-4 align-top text-muted-foreground">
                  {{ item.category_name }}
                </td>
                <td class="px-5 py-4 text-right align-top font-mono text-foreground tabular-nums">
                  {{ formatPhp(item.planned_amount) }}
                </td>
                <td class="px-5 py-4 text-right align-top font-mono text-foreground tabular-nums">
                  {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                </td>
                <td class="px-5 py-4 align-top">
                  <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                    :class="
                      item.status === 'paid'
                        ? 'border-status-verified-fg/20 bg-status-verified-bg text-status-verified-fg'
                        : 'border-border bg-muted text-muted-foreground'
                    "
                  >
                    <CheckCircleIcon v-if="item.status === 'paid'" class="h-3.5 w-3.5" aria-hidden="true" />
                    <ClockIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ item.status === 'paid' ? 'Paid' : 'Planned' }}</span>
                  </span>
                  <p v-if="item.incurred_at" class="mt-1 text-xs text-muted-foreground">
                    {{ formatManilaDate(item.incurred_at) }}
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Stacked Cards (Zero horizontal overflow at 375px) -->
        <div class="space-y-3 md:hidden">
          <article
            v-for="item in siteStore.expenses"
            :key="item.id"
            class="rounded-lg border border-border bg-card p-4 shadow-(--shadow-card)"
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="text-xs font-bold text-accent uppercase">{{ item.category_name }}</p>
                <h3 class="mt-0.5 text-base font-bold text-foreground">{{ item.title }}</h3>
              </div>
              <span
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                :class="
                  item.status === 'paid'
                    ? 'border-status-verified-fg/20 bg-status-verified-bg text-status-verified-fg'
                    : 'border-border bg-muted text-muted-foreground'
                "
              >
                <CheckCircleIcon v-if="item.status === 'paid'" class="h-3.5 w-3.5" aria-hidden="true" />
                <ClockIcon v-else class="h-3.5 w-3.5" aria-hidden="true" />
                <span>{{ item.status === 'paid' ? 'Paid' : 'Planned' }}</span>
              </span>
            </div>
            <p v-if="item.description" class="mt-2 text-xs leading-relaxed text-muted-foreground">
              {{ item.description }}
            </p>
            <dl class="mt-3 grid grid-cols-2 gap-3 border-t border-border pt-3 text-xs">
              <div>
                <dt class="text-muted-foreground">Planned</dt>
                <dd class="mt-0.5 font-mono font-medium text-foreground tabular-nums">
                  {{ formatPhp(item.planned_amount) }}
                </dd>
              </div>
              <div>
                <dt class="text-muted-foreground">Actual Paid</dt>
                <dd class="mt-0.5 font-mono font-medium text-foreground tabular-nums">
                  {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                </dd>
              </div>
            </dl>
          </article>
        </div>
      </div>
    </section>

    <!-- Consent-First Verified Supporters Wall -->
    <section id="supporters" aria-labelledby="supporters-heading" class="space-y-5">
      <div>
        <p class="text-xs font-bold tracking-widest text-accent uppercase">
          With Gratitude
        </p>
        <h2 id="supporters-heading" class="mt-1 font-editorial text-3xl font-semibold text-foreground">
          Verified Supporters
        </h2>
        <p class="mt-1 text-sm text-muted-foreground">
          Only verified contributions whose donors explicitly opted into public recognition are listed here.
        </p>
      </div>

      <EmptyState
        v-if="!siteStore.loading && siteStore.supporters.length === 0"
        title="No public supporter listings yet"
        description="Verified supporters who opt into public recognition will appear here with heartfelt thanks."
      />

      <ul
        v-else-if="siteStore.supporters.length > 0"
        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
      >
        <li
          v-for="supporter in siteStore.supporters"
          :key="supporter.reference_code"
          class="flex items-center justify-between gap-3 rounded-lg border border-border bg-card p-4 shadow-(--shadow-card)"
        >
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-foreground">
              {{ supporter.display_name }}
            </p>
            <p class="mt-0.5 text-xs text-muted-foreground">
              Verified {{ formatManilaDate(supporter.verified_at) }}
            </p>
          </div>
          <p class="shrink-0 font-mono text-sm font-medium text-status-verified-fg tabular-nums">
            {{ formatPhp(supporter.verified_amount) }}
          </p>
        </li>
      </ul>
    </section>

    <!-- Contact & Final CTA -->
    <section
      aria-labelledby="contact-heading"
      class="rounded-lg border border-border bg-primary px-6 py-8 text-on-primary sm:px-10"
    >
      <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
        <div class="max-w-xl space-y-2">
          <p class="text-xs font-bold tracking-widest text-brand-gold uppercase">
            Questions or Follow-ups
          </p>
          <h2 id="contact-heading" class="font-editorial text-3xl font-semibold text-on-primary">
            Thank You for Walking With Me
          </h2>
          <p class="text-sm leading-relaxed text-on-primary/85">
            {{
              siteStore.settings?.contact_note ||
              'Every contribution — financial or words of encouragement — means a great deal. If you have questions about a transfer or reference code, please reach out directly.'
            }}
          </p>
          <p v-if="siteStore.settings?.contact_email" class="flex items-center gap-2 pt-1 text-sm">
            <EnvelopeIcon class="h-4 w-4 text-brand-gold" aria-hidden="true" />
            <a
              :href="`mailto:${siteStore.settings.contact_email}`"
              class="font-medium text-brand-gold underline underline-offset-4 hover:opacity-90 focus-visible:ring-2 focus-visible:ring-brand-gold focus-visible:outline-none"
            >
              {{ siteStore.settings.contact_email }}
            </a>
          </p>
        </div>

        <RouterLink
          to="/donate"
          class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-card px-5 text-sm font-bold text-primary transition-colors hover:bg-brand-gold-soft focus-visible:ring-2 focus-visible:ring-brand-gold focus-visible:ring-offset-2 focus-visible:ring-offset-primary focus-visible:outline-none"
        >
          Contribute &amp; Submit Proof
        </RouterLink>
      </div>
    </section>
  </div>
</template>
