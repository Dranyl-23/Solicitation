import { describe, expect, it, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import DonatePage from '@/pages/public/DonatePage.vue'
import { publicApi } from '@/api/publicApi'
import { ApiError } from '@/api/http'
import {
  clearDonationConfirmation,
  useDonationConfirmationState,
} from '@/composables/useDonationConfirmationState'

vi.mock('@/api/publicApi', () => ({
  publicApi: {
    getSettings: vi.fn(),
    getPaymentMethods: vi.fn(),
    getExpenseCategories: vi.fn(),
    submitDonation: vi.fn(),
  },
}))

function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { template: '<div />' } },
      { path: '/donate', name: 'donate', component: DonatePage },
      { path: '/donate/confirmed', name: 'donate-confirmed', component: { template: '<div />' } },
      { path: '/privacy-policy', component: { template: '<div />' } },
      { path: '/donation-policy', component: { template: '<div />' } },
    ],
  })
}

describe('DonatePage privacy defaults and error resilience', () => {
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
    vi.mocked(publicApi.getPaymentMethods).mockResolvedValue([
      {
        id: 1,
        name: 'GCash',
        channel_type: 'gcash',
        account_name: 'Owner Name',
        account_number: '09171234567',
        bank_name: null,
        instructions: 'Send via GCash app.',
        qr_image_url: null,
      },
    ])
    vi.mocked(publicApi.getExpenseCategories).mockResolvedValue([
      {
        id: 5,
        name: 'Educational Tour',
        slug: 'educational-tour',
        description: 'Airfare and study tour allowance',
      },
      {
        id: 6,
        name: 'Graduation Regalia',
        slug: 'graduation-regalia',
        description: 'Toga and academic hood',
      },
    ])
  })

  it('defaults public display consent to unchecked and disables it when anonymous', async () => {
    const router = makeRouter()
    await router.push('/donate')
    await router.isReady()

    const wrapper = mount(DonatePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Awaiting Verification')
    expect(wrapper.text()).toContain('09171234567')

    const consentCheckbox = wrapper.find('#donate-consent')
    expect((consentCheckbox.element as HTMLInputElement).checked).toBe(false)
    expect((consentCheckbox.element as HTMLInputElement).disabled).toBe(true)

    await wrapper.find('#donate-name').setValue('Maria Santos')
    expect((consentCheckbox.element as HTMLInputElement).disabled).toBe(false)
    await consentCheckbox.setValue(true)
    expect((consentCheckbox.element as HTMLInputElement).checked).toBe(true)

    // Toggling anonymous must immediately force consent off and disable it
    await wrapper.find('#donate-anonymous').setValue(true)
    expect((consentCheckbox.element as HTMLInputElement).checked).toBe(false)
    expect((consentCheckbox.element as HTMLInputElement).disabled).toBe(true)
  })

  it('preserves user-entered inputs when submission fails with validation errors', async () => {
    vi.mocked(publicApi.submitDonation).mockRejectedValue(
      new ApiError('Validation error', 422, {
        donor_reference_number: ['Invalid reference number'],
      }),
    )

    const router = makeRouter()
    await router.push('/donate')
    await router.isReady()

    const wrapper = mount(DonatePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    await wrapper.find('#donate-amount').setValue('500.00')
    await wrapper.find('#donate-reference').setValue('GCASH-12345')
    await wrapper.find('#donate-name').setValue('Maria Santos')

    // Submit without receipt triggers client validation while preserving entered inputs
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    await vi.dynamicImportSettled()
    await flushPromises()

    expect(wrapper.find('[role="alert"]').exists()).toBe(true)
    expect((wrapper.find('#donate-amount').element as HTMLInputElement).value).toBe('500.00')
    expect((wrapper.find('#donate-reference').element as HTMLInputElement).value).toBe('GCASH-12345')
    expect((wrapper.find('#donate-name').element as HTMLInputElement).value).toBe('Maria Santos')
  })

  it('switches fintech channel card themes and supports one-tap copy for number and holder name', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined)
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText },
      configurable: true,
    })

    vi.mocked(publicApi.getPaymentMethods).mockResolvedValue([
      {
        id: 1,
        name: 'GCash',
        channel_type: 'gcash',
        account_name: 'Alfie Lynard S Polacas',
        account_number: '09171234567',
        bank_name: null,
        instructions: 'Send via GCash Express Send.',
        qr_image_url: null,
      },
      {
        id: 2,
        name: 'Maya',
        channel_type: 'maya',
        account_name: 'Alfie Lynard S Polacas',
        account_number: '09189876543',
        bank_name: null,
        instructions: null,
        qr_image_url: null,
      },
      {
        id: 3,
        name: 'Bank Account',
        channel_type: 'bank_transfer',
        account_name: 'ALFIE LYNARD S POLACAS',
        account_number: '0336518083',
        bank_name: 'Landbank',
        instructions: 'Use InstaPay or PESONet.',
        qr_image_url: null,
      },
    ])

    const router = makeRouter()
    await router.push('/donate')
    await router.isReady()

    const wrapper = mount(DonatePage, {
      global: { plugins: [router] },
    })
    await flushPromises()

    // Initial channel: GCash electric blue card with official local SVG logo
    expect(wrapper.find('.fintech-card-gcash').exists()).toBe(true)
    expect(wrapper.find('.fintech-card-gcash img[src="/brands/gcash.svg"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Manual Transfer')

    // Switch to Maya card
    const radios = wrapper.findAll('#payment-channel-group [role="radio"]')
    expect(radios).toHaveLength(3)
    await radios[1].trigger('click')
    await flushPromises()
    expect(wrapper.find('.fintech-card-maya').exists()).toBe(true)
    expect(wrapper.find('.fintech-card-maya img[src="/brands/maya.svg"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('09189876543')

    // Switch to Bank Transfer card (Landbank)
    await radios[2].trigger('click')
    await flushPromises()
    expect(wrapper.find('.fintech-card-bank').exists()).toBe(true)
    expect(wrapper.find('.fintech-card-bank img[src="/brands/landbank.svg"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Landbank')
    expect(wrapper.text()).toContain('0336518083')

    // One-tap copy account number & account holder name
    await wrapper.find('button[aria-label="Copy account number"]').trigger('click')
    await flushPromises()
    expect(writeText).toHaveBeenCalledWith('0336518083')

    await wrapper.find('button[aria-label="Copy account holder name"]').trigger('click')
    await flushPromises()
    expect(writeText).toHaveBeenCalledWith('ALFIE LYNARD S POLACAS')
  })

  it('defaults preferred category to Where needed most and submits selected category ID in FormData', async () => {
    vi.mocked(publicApi.submitDonation).mockResolvedValue({
      reference_code: 'MGJ-CAT-7777',
      status: 'processing',
      status_label: 'Awaiting Verification',
      submitted_amount: '500.00',
      currency: 'PHP',
      expense_category_id: 5,
      expense_category_name: 'Educational Tour',
      payment_method_name: 'GCash',
      submitted_at: '2026-12-04T10:00:00Z',
    })

    const router = makeRouter()
    await router.push('/donate?category=5')
    await router.isReady()

    const wrapper = mount(DonatePage, {
      global: {
        plugins: [router],
        stubs: { Teleport: true },
      },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Preferred Graduation Category')
    expect(wrapper.text()).toContain('if this category is already covered')
    expect(wrapper.find('#donate-category').text()).toContain('Educational Tour')

    await wrapper.find('#donate-amount').setValue('500.00')
    await wrapper.find('#donate-reference').setValue('GCASH-55555')
    await wrapper.find('#donate-name').setValue('Maria Santos')

    const file = new File(['png-bytes'], 'receipt.png', { type: 'image/png' })
    const input = wrapper.find('#donate-receipt').element as HTMLInputElement
    Object.defineProperty(input, 'files', { value: [file], configurable: true })
    await wrapper.find('#donate-receipt').trigger('change')
    await flushPromises()

    expect(wrapper.text()).toContain('Receipt attached privately')

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    await vi.dynamicImportSettled()
    await flushPromises()

    expect(publicApi.submitDonation).toHaveBeenCalledTimes(1)
    const submittedFormData = vi.mocked(publicApi.submitDonation).mock.calls[0][0]
    expect(submittedFormData.get('expense_category_id')).toBe('5')
    expect(submittedFormData.get('transaction_date')).toMatch(/^\d{4}-\d{2}-\d{2}$/)

    // Thank-You Modal renders personalized first-name gratitude without leaking donor PII to URL
    expect(wrapper.text()).toContain('Thank you so much, Maria.')
    expect(wrapper.text()).toContain('With gratitude,')
    expect(wrapper.text()).toContain('Alfie Lynard Polacas')
    expect(wrapper.text()).toContain('MGJ-CAT-7777')

    // Form resets safely after 201 creation to prevent accidental double-submission
    expect((wrapper.find('#donate-amount').element as HTMLInputElement).value).toBe('')

    // Clicking "See Receipt Summary" navigates cleanly to /donate/confirmed using in-memory state (zero spoofable URL params)
    const viewSummaryBtn = wrapper
      .findAll('button')
      .find((b) => b.text().includes('See Receipt Summary'))
    expect(viewSummaryBtn).toBeDefined()
    await viewSummaryBtn!.trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('donate-confirmed')
    expect(Object.keys(router.currentRoute.value.query)).toHaveLength(0)

    const { confirmation } = useDonationConfirmationState()
    expect(confirmation.value?.referenceCode).toBe('MGJ-CAT-7777')
    expect(confirmation.value?.categoryName).toBe('Educational Tour')
  })

  it('populates the amount field from the sample amount dropdown and switches to Custom amount on custom input', async () => {
    const router = makeRouter()
    await router.push('/donate')
    await router.isReady()

    const wrapper = mount(DonatePage, {
      global: {
        plugins: [router],
        stubs: { Teleport: true },
      },
    })
    await flushPromises()

    const presetTrigger = wrapper.find('#donate-amount-preset')
    expect(presetTrigger.exists()).toBe(true)
    expect(presetTrigger.text()).toContain('Choose a sample amount (optional)')

    // Open dropdown and select ₱500
    await presetTrigger.trigger('click')
    await flushPromises()
    const option500 = wrapper
      .findAll('#donate-amount-preset-listbox [role="option"]')
      .find((opt) => opt.text().includes('₱500'))
    expect(option500).toBeDefined()
    await option500!.trigger('click')
    await flushPromises()

    expect((wrapper.find('#donate-amount').element as HTMLInputElement).value).toBe('500')
    expect(presetTrigger.text()).toContain('₱500')

    // Entering a custom amount automatically switches the dropdown state to Custom amount
    await wrapper.find('#donate-amount').setValue('350.50')
    await flushPromises()
    expect(presetTrigger.text()).toContain('Custom amount')
  })
})
