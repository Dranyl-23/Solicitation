import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import StatusBadge from '@/components/StatusBadge.vue'
import type { DonationStatus } from '@/types/domain'

describe('StatusBadge', () => {
  const cases: Array<[DonationStatus, string]> = [
    ['processing', 'Awaiting Verification'],
    ['verified', 'Payment Verified'],
    ['rejected', 'Submission Rejected'],
    ['refunded', 'Refunded'],
    ['pending', 'Pending Proof'],
  ]

  it.each(cases)('renders explicit accessible text label for %s status', (status, expectedLabel) => {
    const wrapper = mount(StatusBadge, {
      props: { status },
    })

    expect(wrapper.text()).toContain(expectedLabel)
    expect(wrapper.find('svg').attributes('aria-hidden')).toBe('true')
  })
})
