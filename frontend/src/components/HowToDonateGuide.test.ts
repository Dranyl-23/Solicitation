import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import HowToDonateGuide from '@/components/HowToDonateGuide.vue'
import type { PaymentChannelType, PublicPaymentMethod } from '@/types/domain'

const sampleMethods: PublicPaymentMethod[] = [
  {
    id: 1,
    name: 'GCash',
    channel_type: 'gcash',
    account_name: 'Alfie Lynard S Polacas',
    account_number: '09171234567',
    bank_name: null,
    instructions: null,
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
    instructions: null,
    qr_image_url: null,
  },
]

describe('HowToDonateGuide interactive 6-route payment instructions', () => {
  it('switches cleanly across all 6 GCash and Maya routes and shows only one guide at a time', async () => {
    const wrapper = mount(HowToDonateGuide, {
      props: {
        paymentMethods: sampleMethods,
        selectedDestination: 'bank_transfer' as PaymentChannelType,
      },
    })

    // 1. Default: GCash -> LANDBANK
    expect(wrapper.text()).toContain('GCash to LANDBANK')
    expect(wrapper.text()).toContain('Landbank of the Philippines')
    expect(wrapper.text()).toContain('0336518083')
    expect(wrapper.text()).not.toContain('Express Send')

    // Official local SVG logos rendered in selector and route schematic
    const logoSrcs = wrapper.findAll('img').map((img) => img.attributes('src'))
    expect(logoSrcs).toContain('/brands/gcash.svg')
    expect(logoSrcs).toContain('/brands/maya.svg')
    expect(logoSrcs).toContain('/brands/landbank.svg')

    // 2. Switch source to Maya -> Maya to LANDBANK
    const sourceRadios = wrapper.findAll('[aria-label="Select your sending payment app"] [role="radio"]')
    expect(sourceRadios).toHaveLength(2)
    await sourceRadios[1].trigger('click')
    expect(wrapper.text()).toContain('Maya to LANDBANK')
    expect(wrapper.text()).toContain('PESONet')
    expect(wrapper.text()).toContain('Maya Wallet vs. Maya Savings')

    // 3. Switch destination to GCash -> Maya to GCash
    await wrapper.setProps({ selectedDestination: 'gcash' })
    expect(wrapper.text()).toContain('Maya to GCash')
    expect(wrapper.text()).toContain('09171234567')
    expect(wrapper.text()).toContain('G-Xchange')

    // 4. Switch destination to Maya -> Maya to Maya (shows Maya Wallet distinction)
    await wrapper.setProps({ selectedDestination: 'maya' })
    expect(wrapper.text()).toContain('Maya to Maya')
    expect(wrapper.text()).toContain('Send Money')
    expect(wrapper.text()).toContain('09189876543')
    expect(wrapper.text()).toContain('Maya Wallet (Maya Philippines, Inc. · 11-digit mobile)')

    // 5. Switch source back to GCash -> GCash to Maya (distinguishes Maya Philippines vs Maya Bank)
    await sourceRadios[0].trigger('click')
    expect(wrapper.text()).toContain('GCash to Maya')
    expect(wrapper.text()).toContain('Maya Philippines, Inc.')
    expect(wrapper.text()).toContain('Maya Bank, Inc.')

    // 6. Switch destination to GCash -> GCash to GCash (Express Send)
    await wrapper.setProps({ selectedDestination: 'gcash' })
    expect(wrapper.text()).toContain('GCash to GCash')
    expect(wrapper.text()).toContain('Express Send')
    expect(wrapper.text()).toContain('Free (₱0)')
  })

  it('auto-detects 12-digit Maya Savings account vs 11-digit Maya Wallet and emits proceed-to-form', async () => {
    const savingsMethods: PublicPaymentMethod[] = [
      {
        id: 2,
        name: 'Maya Savings',
        channel_type: 'maya',
        account_name: 'Alfie Lynard S Polacas',
        account_number: '801234567890',
        bank_name: 'Maya Bank',
        instructions: null,
        qr_image_url: null,
      },
    ]

    const wrapper = mount(HowToDonateGuide, {
      props: {
        paymentMethods: savingsMethods,
        selectedDestination: 'maya',
      },
    })

    expect(wrapper.text()).toContain('Maya Savings (Maya Bank, Inc. · Bank account #)')
    expect(wrapper.text()).toContain('801234567890')

    const proceedBtn = wrapper
      .findAll('button')
      .find((b) => b.text().includes('Done Sending? Upload Your Receipt'))
    expect(proceedBtn).toBeDefined()
    await proceedBtn!.trigger('click')
    expect(wrapper.emitted('proceed-to-form')).toHaveLength(1)
  })

  it('shows aligned Active/Not active destination badges and structured Tap Order breadcrumb list', () => {
    const bankOnlyMethods: PublicPaymentMethod[] = [sampleMethods[2]]

    const wrapper = mount(HowToDonateGuide, {
      props: {
        paymentMethods: bankOnlyMethods,
        selectedDestination: 'bank_transfer' as PaymentChannelType,
      },
    })

    const destinationRadios = wrapper.findAll(
      '[aria-label="Select receiving destination account"] [role="radio"]',
    )
    expect(destinationRadios).toHaveLength(3)
    expect(destinationRadios[0].attributes('aria-checked')).toBe('true')
    expect(destinationRadios[0].text()).toContain('Active')
    expect(destinationRadios[1].text()).toContain('Not active')
    expect(destinationRadios[2].text()).toContain('Not active')

    const tapOrderItems = wrapper.findAll('ol li')
    expect(tapOrderItems.length).toBeGreaterThanOrEqual(5)
    expect(tapOrderItems[0].text()).toContain('Home')

    // Account Details to Copy renders both Account Name and Account Number with aligned Copy buttons
    expect(wrapper.text()).toContain('Account Details to Copy')
    expect(wrapper.text()).toContain('ALFIE LYNARD S POLACAS')
    expect(wrapper.text()).toContain('0336518083')
    const copyButtons = wrapper.findAll('button').filter((b) => b.text().trim() === 'Copy')
    expect(copyButtons).toHaveLength(2)
  })
})
