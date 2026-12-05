import { describe, expect, it, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'
import HomePage from '@/pages/public/HomePage.vue'
import { publicApi } from '@/api/publicApi'

vi.mock('@/api/publicApi', () => ({
  publicApi: {
    getSettings: vi.fn(),
    getProgress: vi.fn(),
    getExpenses: vi.fn(),
    getSupporters: vi.fn(),
  },
}))

function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: HomePage },
      { path: '/donate', name: 'donate', component: { template: '<div />' } },
      { path: '/privacy-policy', component: { template: '<div />' } },
      { path: '/donation-policy', component: { template: '<div />' } },
    ],
  })
}

describe('HomePage Overtake layout and interactive verification sections', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())

    vi.mocked(publicApi.getSettings).mockResolvedValue({
      site_title: 'My Graduation Journey',
      tagline: 'Transparent graduation support',
      owner_display_name: 'Alfie Lynard',
      story_title: 'A Note on My Graduation',
      story_body: 'Thank you for supporting this milestone.',
      contact_email: 'owner@example.com',
      contact_note: 'Reach out anytime.',
      privacy_policy: null,
      donation_policy: null,
      portrait_url: null,
      goal_amount: '30000.00',
      currency: 'PHP',
    })

    vi.mocked(publicApi.getProgress).mockResolvedValue({
      goal_amount: '30000.00',
      total_raised: '15000.00',
      remaining_goal: '15000.00',
      progress_percent: 50,
      verified_count: 6,
      currency: 'PHP',
    })

    vi.mocked(publicApi.getExpenses).mockResolvedValue({
      data: [
        {
          id: 1,
          expense_category_id: 1,
          category_name: 'Academic',
          title: 'Graduation Toga & Hood',
          description: 'Official university academic regalia',
          planned_amount: '3500.00',
          actual_amount: '3500.00',
          currency: 'PHP',
          status: 'paid',
          incurred_at: '2026-11-20',
        },
        {
          id: 2,
          expense_category_id: 1,
          category_name: 'Ceremony',
          title: 'Graduation Yearbook & Photos',
          description: 'Portrait package',
          planned_amount: '4500.00',
          actual_amount: null,
          currency: 'PHP',
          status: 'planned',
          incurred_at: '2027-05-10',
        },
      ],
      summary: {
        planned_total: '8000.00',
        actual_paid_total: '3500.00',
        currency: 'PHP',
      },
    })

    vi.mocked(publicApi.getSupporters).mockResolvedValue([])
  })

  it('renders live verified progress, dot-matrix card, and switches interactive 01-04 tabs and 3-step wheel', async () => {
    const router = makeRouter()
    await router.push('/')
    await router.isReady()

    const wrapper = mount(HomePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    // Live verified progress figures and honest empty supporters state
    expect(wrapper.text()).toContain('50%')
    expect(wrapper.text()).toContain('15,000.00')
    expect(wrapper.text()).toContain('30,000.00')
    expect(wrapper.text()).toContain('No public supporter listings yet')

    // Interactive 01-04 verification tabs
    const verificationTabs = wrapper.findAll('[aria-label="Manual donation verification steps"] [role="tab"]')
    expect(verificationTabs).toHaveLength(4)
    expect(verificationTabs[0].attributes('aria-selected')).toBe('true')

    await verificationTabs[2].trigger('click')
    await flushPromises()
    expect(verificationTabs[2].attributes('aria-selected')).toBe('true')
    expect(wrapper.text()).toContain('Manual Owner Check')

    // Interactive 3-step circular process wheel
    const wheelTabs = wrapper.findAll('[aria-label="Three simple donation steps"] [role="tab"]')
    expect(wheelTabs).toHaveLength(3)
    await wheelTabs[1].trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Submit Proof')

    // Mobile expense cards render the formatted date under the Planned/Paid status badge
    const mobileExpenseCards = wrapper.find('#expenses .md\\:hidden')
    expect(mobileExpenseCards.exists()).toBe(true)
    expect(mobileExpenseCards.text()).toContain('Nov 20, 2026')
    expect(mobileExpenseCards.text()).toContain('May 10, 2027')

    // Expense filter toggles Planned vs Paid items
    const paidButton = wrapper.findAll('[aria-label="Filter graduation expenses"] button')[2]
    await paidButton.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Graduation Toga & Hood')
    expect(wrapper.text()).not.toContain('Graduation Yearbook & Photos')
  })

  it('renders owner portrait_url exclusively in the designated hero showcase and never in the Documented Budget card', async () => {
    const portraitUrl = 'https://cdn.example.test/owner-toga.jpg'
    vi.mocked(publicApi.getSettings).mockResolvedValueOnce({
      site_title: 'My Graduation Journey',
      tagline: 'Transparent graduation support',
      owner_display_name: 'Alfie Lynard',
      story_title: 'A Note on My Graduation',
      story_body: 'Thank you for supporting this milestone.',
      contact_email: 'owner@example.com',
      contact_note: 'Reach out anytime.',
      privacy_policy: null,
      donation_policy: null,
      portrait_url: portraitUrl,
      goal_amount: '30000.00',
      currency: 'PHP',
    })

    const router = makeRouter()
    await router.push('/')
    await router.isReady()

    const wrapper = mount(HomePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    const heroSection = wrapper.find('[aria-label="Graduation fundraiser overview"]')
    const progressSection = wrapper.find('#progress')

    // Portrait appears in the designated hero card
    const heroPortraits = heroSection.findAll(`img[src="${portraitUrl}"]`)
    expect(heroPortraits.length).toBeGreaterThanOrEqual(1)

    // Portrait does NOT appear anywhere inside #progress (Documented Budget) or anywhere outside the hero
    expect(progressSection.findAll(`img[src="${portraitUrl}"]`)).toHaveLength(0)
    expect(progressSection.find('img[src="/email/hero-graduation-cap.jpg"]').exists()).toBe(true)
    expect(wrapper.findAll(`img[src="${portraitUrl}"]`).length).toBe(heroPortraits.length)
  })

  it('displays each consented verified supporter chosen category or General Fund badge on the public Supporters Wall', async () => {
    vi.mocked(publicApi.getSupporters).mockResolvedValueOnce([
      {
        display_name: 'Maria Santos',
        verified_amount: '2000.00',
        currency: 'PHP',
        category_name: 'Educational Tour',
        verified_at: '2026-12-04T06:00:00Z',
      },
      {
        display_name: 'Carlo Mendoza',
        verified_amount: '500.00',
        currency: 'PHP',
        category_name: null,
        verified_at: '2026-12-03T06:00:00Z',
      },
    ])

    const router = makeRouter()
    await router.push('/')
    await router.isReady()

    const wrapper = mount(HomePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    const supportersSection = wrapper.find('#supporters')
    expect(supportersSection.text()).toContain('Maria Santos')
    expect(supportersSection.text()).toContain('Educational Tour')
    expect(supportersSection.text()).toContain('Carlo Mendoza')
    expect(supportersSection.text()).toContain('General Fund')
  })

  it('shows View Receipt and View Price Proof buttons and opens preview modal for public expense documents', async () => {
    vi.mocked(publicApi.getExpenses).mockResolvedValueOnce({
      data: [
        {
          id: 10,
          expense_category_id: 1,
          category_name: 'Educational Tour',
          title: 'Airline Fare',
          description: 'Roundtrip flight booking',
          planned_amount: '20000.00',
          actual_amount: '20579.00',
          currency: 'PHP',
          status: 'paid',
          incurred_at: '2027-01-25',
          has_public_proof: true,
          proof_mime_type: 'image/png',
          proof_url: '/api/public/expenses/10/proof',
        },
        {
          id: 11,
          expense_category_id: 2,
          category_name: 'Regalia',
          title: 'Graduation Toga',
          description: 'School quotation',
          planned_amount: '3500.00',
          actual_amount: null,
          currency: 'PHP',
          status: 'planned',
          incurred_at: '2027-05-10',
          has_public_proof: true,
          proof_mime_type: 'image/png',
          proof_url: '/api/public/expenses/11/proof',
        },
      ],
      summary: {
        planned_total: '23500.00',
        actual_paid_total: '20579.00',
        currency: 'PHP',
      },
    })

    const router = makeRouter()
    await router.push('/')
    await router.isReady()

    const wrapper = mount(HomePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('View Receipt')
    expect(wrapper.text()).toContain('View Price Proof')

    const viewReceiptBtn = wrapper
      .findAll('button')
      .find((b) => b.text().includes('View Receipt'))
    expect(viewReceiptBtn).toBeDefined()

    await viewReceiptBtn!.trigger('click')
    await flushPromises()

    const dialog = document.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()
    expect(dialog?.textContent).toContain('Airline Fare')
    expect(dialog?.querySelector('img[src="/api/public/expenses/10/proof"]')).not.toBeNull()

    const closeBtn = dialog?.querySelector('button[aria-label="Close supporting proof preview"]') as HTMLButtonElement | null
    closeBtn?.click()
    await flushPromises()
    expect(document.querySelector('[role="dialog"]')).toBeNull()
  })

  it('animates the 3 simple steps progress bars sequentially and supports pause/play control', async () => {
    const originalMatchMedia = window.matchMedia
    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockImplementation((query: string) => ({
        matches: false,
        media: query,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
      })),
    })

    try {
      const router = makeRouter()
      await router.push('/')
      await router.isReady()

      const wrapper = mount(HomePage, {
        global: {
          plugins: [router],
          stubs: { Transition: false },
        },
      })
      await flushPromises()

      const getTabs = () => wrapper.findAll('[aria-label="Three simple donation steps"] [role="tab"]')

      // Starts on Step 01 with active progress fill
      expect(getTabs()[0].attributes('aria-selected')).toBe('true')
      expect(getTabs()[0].find('.wheel-segment-fill').exists()).toBe(true)

      // Completing bar 1 advances sequentially to Step 02
      await getTabs()[0].find('.wheel-segment-fill').trigger('animationend')
      await flushPromises()
      expect(getTabs()[1].attributes('aria-selected')).toBe('true')
      expect(getTabs()[1].find('.wheel-segment-fill').exists()).toBe(true)

      // Completing bar 2 advances to Step 03
      await getTabs()[1].find('.wheel-segment-fill').trigger('animationend')
      await flushPromises()
      expect(getTabs()[2].attributes('aria-selected')).toBe('true')

      // Pause button freezes the active bar and stops auto-advance
      const pauseBtn = wrapper.find('button[aria-label="Pause step progress"]')
      expect(pauseBtn.exists()).toBe(true)
      await pauseBtn.trigger('click')
      await flushPromises()
      expect(getTabs()[2].find('.wheel-segment-fill-paused').exists()).toBe(true)
      await getTabs()[2].find('.wheel-segment-fill').trigger('animationend')
      await flushPromises()
      expect(getTabs()[2].attributes('aria-selected')).toBe('true')

      // Resume playback and complete bar 3 -> wraps cleanly back to Step 01
      const playBtn = wrapper.find('button[aria-label="Play step progress"]')
      await playBtn.trigger('click')
      await flushPromises()
      await getTabs()[2].find('.wheel-segment-fill').trigger('animationend')
      await flushPromises()
      expect(getTabs()[0].attributes('aria-selected')).toBe('true')
      wrapper.unmount()
    } finally {
      Object.defineProperty(window, 'matchMedia', {
        writable: true,
        configurable: true,
        value: originalMatchMedia,
      })
    }
  })
})
