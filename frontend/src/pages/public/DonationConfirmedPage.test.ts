import { describe, expect, it, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import DonationConfirmedPage from '@/pages/public/DonationConfirmedPage.vue'
import {
  clearDonationConfirmation,
  setDonationConfirmation,
} from '@/composables/useDonationConfirmationState'
import { publicApi } from '@/api/publicApi'

vi.mock('@/api/publicApi', () => ({
  publicApi: {
    getSettings: vi.fn(),
  },
}))

function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { template: '<div />' } },
      { path: '/donate', name: 'donate', component: { template: '<div />' } },
      { path: '/donate/confirmed', name: 'donate-confirmed', component: DonationConfirmedPage },
    ],
  })
}

describe('DonationConfirmedPage anti-spoofing in-memory state', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    clearDonationConfirmation()
    vi.mocked(publicApi.getSettings).mockResolvedValue({
      site_title: 'My Graduation Journey',
      tagline: null,
      owner_display_name: 'Alfie Lynard Polacas',
      story_title: null,
      story_body: null,
      portrait_url: null,
      goal_amount: '30000.00',
      currency: 'PHP',
      contact_email: null,
      contact_note: null,
      privacy_policy: null,
      donation_policy: null,
    })
  })

  it('ignores forged query string parameters when no real submission exists in memory', async () => {
    const router = makeRouter()
    await router.push('/donate/confirmed?ref=MGJ-FAKE-999&amount=999999.00&channel=GCash')
    await router.isReady()

    const wrapper = mount(DonationConfirmedPage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('No recent submission in this session')
    expect(wrapper.text()).not.toContain('MGJ-FAKE-999')
    expect(wrapper.text()).not.toContain('999,999.00')
  })

  it('renders tracking code and amount when populated from a genuine submission in memory', async () => {
    setDonationConfirmation({
      referenceCode: 'MGJ-REAL-2026',
      submittedAmount: '1500.00',
      channelName: 'GCash',
      channelType: 'gcash',
      categoryName: 'Educational Tour',
      transactionDate: '2026-12-05',
      submittedAt: '2026-12-05T01:30:00Z',
      isAnonymous: false,
      hasEmail: true,
    })

    const router = makeRouter()
    await router.push('/donate/confirmed')
    await router.isReady()

    const wrapper = mount(DonationConfirmedPage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('MGJ-REAL-2026')
    expect(wrapper.text()).toContain('1,500.00')
    expect(wrapper.text()).toContain('Educational Tour')
    expect(wrapper.text()).toContain('Alfie Lynard Polacas')
  })
})
