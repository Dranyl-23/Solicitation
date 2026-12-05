import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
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
      {
        path: '/',
        component: PublicLayout,
        children: [
          { path: '', name: 'home', component: { template: '<div>Home</div>' } },
          { path: 'donate', name: 'donate', component: { template: '<div>Donate</div>' } },
          { path: 'privacy-policy', name: 'privacy-policy', component: { template: '<div>Privacy</div>' } },
          { path: 'donation-policy', name: 'donation-policy', component: { template: '<div>Donation Policy</div>' } },
        ],
      },
    ],
  })
}

describe('PublicLayout combined Pages dropdown navigation', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    vi.mocked(publicApi.getSettings).mockResolvedValue({
      site_title: 'My Graduation Journey',
      tagline: null,
      owner_display_name: 'Alfie Lynard',
      story_title: null,
      story_body: null,
      portrait_url: null,
      goal_amount: '30000.00',
      currency: 'PHP',
      contact_email: 'owner@example.com',
      contact_note: null,
      privacy_policy: null,
      donation_policy: null,
    })
  })

  it('combines FAQ, Supporters, How to Donate, and Policies into an accessible Pages dropdown', async () => {
    const router = makeRouter()
    await router.push('/')
    await router.isReady()

    const wrapper = mount(PublicLayout, {
      global: { plugins: [router] },
    })
    await flushPromises()

    const primaryNav = wrapper.find('nav[aria-label="Primary"]')
    expect(primaryNav.text()).toContain('Home')
    expect(primaryNav.text()).toContain('Story')
    expect(primaryNav.text()).toContain('Progress')
    expect(primaryNav.text()).toContain('Expenses')
    expect(primaryNav.text()).toContain('Pages')
    expect(primaryNav.text()).not.toContain('Policies')

    const pagesButton = primaryNav.find('button[aria-controls="pages-nav-menu"]')
    expect(pagesButton.exists()).toBe(true)
    expect(pagesButton.attributes('aria-expanded')).toBe('false')
    expect(wrapper.find('#pages-nav-menu').exists()).toBe(false)

    // Open Pages dropdown
    await pagesButton.trigger('click')
    await flushPromises()
    expect(pagesButton.attributes('aria-expanded')).toBe('true')

    const dropdown = wrapper.find('#pages-nav-menu')
    expect(dropdown.exists()).toBe(true)
    expect(dropdown.text()).toContain('FAQs')
    expect(dropdown.text()).toContain('Answers to common questions')
    expect(dropdown.text()).toContain('Supporters')
    expect(dropdown.text()).toContain('How to Donate')
    expect(dropdown.text()).toContain('Privacy Policy')
    expect(dropdown.text()).toContain('Your data protected')
    expect(dropdown.text()).toContain('Donation Policy')

    // Escape closes the dropdown cleanly
    await dropdown.trigger('keydown', { key: 'Escape' })
    await flushPromises()
    expect(pagesButton.attributes('aria-expanded')).toBe('false')
    expect(wrapper.find('#pages-nav-menu').exists()).toBe(false)
  })
})
