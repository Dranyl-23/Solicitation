import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import FormErrorSummary from '@/components/FormErrorSummary.vue'

describe('FormErrorSummary', () => {
  it('renders nothing when there are no errors', () => {
    const wrapper = mount(FormErrorSummary, {
      props: { summaryMessage: null, fieldErrors: {} },
    })
    expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  })

  it('renders focusable role=alert container with anchor links to mapped invalid fields', () => {
    const wrapper = mount(FormErrorSummary, {
      props: {
        summaryMessage: 'Validation failed',
        fieldErrors: {
          submitted_amount: ['Amount must be at least 1.00'],
          receipt: ['Receipt file is required'],
        },
        fieldIdMap: {
          submitted_amount: 'donate-amount',
          receipt: 'donate-receipt',
        },
      },
    })

    const alert = wrapper.find('[role="alert"]')
    expect(alert.exists()).toBe(true)
    expect(alert.attributes('tabindex')).toBe('-1')

    const links = wrapper.findAll('a')
    expect(links).toHaveLength(2)
    expect(links[0].attributes('href')).toBe('#donate-amount')
    expect(links[1].attributes('href')).toBe('#donate-receipt')
  })
})
