import { describe, expect, it, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import DonatePage from '@/pages/public/DonatePage.vue'
import { publicApi } from '@/api/publicApi'
import { ApiError } from '@/api/http'

vi.mock('@/api/publicApi', () => ({
  publicApi: {
    getPaymentMethods: vi.fn(),
    submitDonation: vi.fn(),
  },
}))

function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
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

    expect(wrapper.find('[role="alert"]').exists()).toBe(true)
    expect((wrapper.find('#donate-amount').element as HTMLInputElement).value).toBe('500.00')
    expect((wrapper.find('#donate-reference').element as HTMLInputElement).value).toBe('GCASH-12345')
    expect((wrapper.find('#donate-name').element as HTMLInputElement).value).toBe('Maria Santos')
  })
})
