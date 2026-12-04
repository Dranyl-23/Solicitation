import { describe, expect, it, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import AdminDonationDetailPage from '@/pages/admin/AdminDonationDetailPage.vue'
import { adminApi } from '@/api/adminApi'
import type { AdminDonation } from '@/types/domain'

vi.mock('@/api/adminApi', () => ({
  adminApi: {
    getDonation: vi.fn(),
    listExpenseCategories: vi.fn(),
    updateDonationCategory: vi.fn(),
    verifyDonation: vi.fn(),
    rejectDonation: vi.fn(),
    refundDonation: vi.fn(),
  },
}))

function baseDonation(overrides: Partial<AdminDonation> = {}): AdminDonation {
  return {
    id: 42,
    reference_code: 'MGJ-ABCD-1234',
    submitted_amount: '1000.00',
    verified_amount: null,
    currency: 'PHP',
    status: 'processing',
    expense_category_id: null,
    expense_category_name: null,
    donor_name: 'Juan Dela Cruz',
    donor_email: 'juan@example.com',
    donor_message: 'Best wishes!',
    is_anonymous: false,
    public_display_consent: true,
    verified_at: null,
    rejected_at: null,
    rejection_reason: null,
    refunded_at: null,
    refund_reason: null,
    created_at: '2026-12-03T08:00:00Z',
    updated_at: '2026-12-03T08:00:00Z',
    has_duplicate_reference: true,
    has_duplicate_receipt: true,
    duplicate_reference_codes: ['MGJ-OLD-0001 (rejected)'],
    submission: {
      id: 99,
      payment_method_id: 1,
      method_name: 'GCash',
      method_type: 'gcash',
      donor_reference_number: 'GCASH-DUP-777',
      receipt_mime_type: 'image/png',
      receipt_size_bytes: 20480,
      receipt_original_ext: 'png',
      receipt_sha256: 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789',
      receipt_stream_url: '/api/admin/donations/42/receipt',
      owner_notes: null,
      submitted_at: '2026-12-03T08:00:00Z',
    },
    ...overrides,
  }
}

async function mountDetail(donation: AdminDonation) {
  vi.mocked(adminApi.getDonation).mockResolvedValue(donation)
  vi.mocked(adminApi.listExpenseCategories).mockResolvedValue([
    {
      id: 5,
      name: 'Educational Tour',
      slug: 'educational-tour',
      description: 'Airfare and allowance',
      sort_order: 1,
    },
    {
      id: 6,
      name: 'Graduation Regalia',
      slug: 'graduation-regalia',
      description: 'Toga rental',
      sort_order: 2,
    },
  ])
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin/donations', component: { template: '<div />' } },
      { path: '/admin/donations/:id', component: AdminDonationDetailPage },
    ],
  })
  await router.push(`/admin/donations/${donation.id}`)
  await router.isReady()

  const wrapper = mount(AdminDonationDetailPage, {
    global: { plugins: [router] },
  })
  await flushPromises()
  return wrapper
}

describe('AdminDonationDetailPage verification controls', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('displays duplicate reference warning and requires reconciliation note when verified amount changes', async () => {
    const wrapper = await mountDetail(baseDonation())

    expect(wrapper.text()).toContain('Duplicate transfer reference and matching receipt file detected')
    expect(wrapper.text()).toContain('MGJ-OLD-0001 (rejected)')
    expect(wrapper.text()).toContain('abcdef0123456789')
    expect(wrapper.text()).toContain('Awaiting Verification')
    expect(wrapper.text()).toContain('Verify & Count Toward Total')

    await wrapper.find('#verify-amount').setValue('750.00')
    expect(wrapper.text()).toContain('reconciliation note required')

    const verifyButton = wrapper
      .findAll('button')
      .find((b) => b.text().includes('Verify & Count Toward Total'))
    await verifyButton!.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Reconciliation note is required')
  })

  it('shows full refund control only for verified donations and hides verify/reject forms', async () => {
    const wrapper = await mountDetail(
      baseDonation({
        status: 'verified',
        verified_amount: '1000.00',
        verified_at: '2026-12-03T09:00:00Z',
        has_duplicate_reference: false,
        has_duplicate_receipt: false,
        duplicate_reference_codes: [],
      }),
    )

    expect(wrapper.text()).toContain('Payment Verified')
    expect(wrapper.text()).toContain('Record Full Refund')
    expect(wrapper.text()).not.toContain('Verify & Count Toward Total')
  })

  it('allows owner to view and reassign the donation category via BaseSelect', async () => {
    vi.mocked(adminApi.updateDonationCategory).mockResolvedValue(
      baseDonation({
        expense_category_id: 5,
        expense_category_name: 'Educational Tour',
      }),
    )

    const wrapper = await mountDetail(baseDonation())

    expect(wrapper.text()).toContain('Where Needed Most (General Fund)')

    // Open BaseSelect listbox and select Educational Tour
    await wrapper.find('#detail-category-select').trigger('click')
    await flushPromises()

    const tourOption = Array.from(document.querySelectorAll('[role="option"]')).find((el) =>
      el.textContent?.includes('Educational Tour'),
    ) as HTMLElement | undefined
    expect(tourOption).toBeDefined()
    tourOption!.click()
    await flushPromises()

    const saveBtn = wrapper
      .findAll('button')
      .find((b) => b.text().includes('Save Category'))
    expect(saveBtn).toBeDefined()
    await saveBtn!.trigger('click')
    await flushPromises()

    expect(adminApi.updateDonationCategory).toHaveBeenCalledWith(42, {
      expense_category_id: 5,
    })
    expect(wrapper.text()).toContain('Category updated to "Educational Tour"')
  })
})
