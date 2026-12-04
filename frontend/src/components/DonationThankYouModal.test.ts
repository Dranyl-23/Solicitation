import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import DonationThankYouModal from '@/components/DonationThankYouModal.vue'
import type { DonationThankYouPayload } from '@/types/domain'

const basePayload: DonationThankYouPayload = {
  referenceCode: 'MGJ-2026-GRATITUDE',
  submittedAmount: '1000.00',
  channelName: 'GCash',
  channelType: 'gcash',
  bankName: null,
  categoryName: 'Educational Tour',
  transactionDate: '2026-12-04',
  submittedAt: '2026-12-04T11:45:00Z',
  donorFirstName: 'Maria',
  isAnonymous: false,
  hasEmail: true,
  ownerDisplayName: 'Alfie Lynard Polacas',
}

describe('DonationThankYouModal personalized gratitude experience', () => {
  it('renders personalized first-name greeting, category gratitude message, owner signature, and copyable reference code', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined)
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText },
      configurable: true,
    })

    const wrapper = mount(DonationThankYouModal, {
      props: {
        open: true,
        payload: basePayload,
      },
      global: {
        stubs: {
          Teleport: true,
        },
      },
    })

    expect(wrapper.text()).toContain('Thank you so much, Maria.')
    expect(wrapper.text()).toContain('Educational Tour')
    expect(wrapper.text()).toContain('With gratitude,')
    expect(wrapper.text()).toContain('Alfie Lynard Polacas')
    expect(wrapper.text()).toContain('MGJ-2026-GRATITUDE')
    expect(wrapper.text()).toContain('Awaiting Verification')
    expect(wrapper.find('img[src="/brands/gcash.svg"]').exists()).toBe(true)

    await wrapper.find('button[aria-label="Copy confirmation reference code"]').trigger('click')
    expect(writeText).toHaveBeenCalledWith('MGJ-2026-GRATITUDE')

    const summaryBtn = wrapper.findAll('button').find((b) => b.text().includes('See Receipt Summary'))
    expect(summaryBtn).toBeDefined()
    await summaryBtn!.trigger('click')
    expect(wrapper.emitted('view-summary')).toHaveLength(1)

    const homeBtn = wrapper.findAll('button').find((b) => b.text().includes('Back to Home'))
    expect(homeBtn).toBeDefined()
    await homeBtn!.trigger('click')
    expect(wrapper.emitted('return-home')).toHaveLength(1)

    wrapper.unmount()
  })

  it('respects anonymous preference and closes on Escape key', async () => {
    const wrapper = mount(DonationThankYouModal, {
      props: {
        open: true,
        payload: {
          ...basePayload,
          donorFirstName: 'ShouldNotAppear',
          isAnonymous: true,
          categoryName: null,
          ownerDisplayName: null,
        },
      },
      global: {
        stubs: {
          Teleport: true,
        },
      },
    })

    expect(wrapper.text()).toContain('Thank you for your generous support.')
    expect(wrapper.text()).not.toContain('ShouldNotAppear')
    expect(wrapper.text()).toContain('With gratitude,')
    expect(wrapper.text()).toContain('My Graduation Journey')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    expect(wrapper.emitted('close')).toHaveLength(1)

    wrapper.unmount()
  })
})
