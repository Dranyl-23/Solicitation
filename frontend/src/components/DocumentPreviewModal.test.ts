import { describe, expect, it, afterEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import DocumentPreviewModal from '@/components/DocumentPreviewModal.vue'

describe('DocumentPreviewModal', () => {
  afterEach(() => {
    document.body.innerHTML = ''
    document.body.style.overflow = ''
  })

  it('renders atomic metadata chips, toggles Zoom In / Fit View, locks scroll, and closes on Escape', async () => {
    const wrapper = mount(DocumentPreviewModal, {
      props: {
        open: true,
        src: '/api/public/expenses/10/proof',
        mimeType: 'image/jpeg',
        eyebrow: 'Educational Tour · Price Proof',
        title: 'Airline Fare',
        dialogLabel: 'Supporting document for Airline Fare',
        closeLabel: 'Close supporting proof preview',
        metaBadges: [
          { label: 'Planned', value: '₱20,000.00' },
          { label: 'Paid', value: '₱20,579.00', tone: 'verified' },
          { value: 'Jan 25, 2027' },
        ],
        actionMode: 'open',
      },
      attachTo: document.body,
    })

    await flushPromises()

    const dialog = document.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()
    expect(dialog?.textContent).toContain('Airline Fare')
    expect(dialog?.textContent).toContain('Planned')
    expect(dialog?.textContent).toContain('₱20,000.00')
    expect(dialog?.textContent).toContain('Paid')
    expect(dialog?.textContent).toContain('₱20,579.00')
    expect(dialog?.textContent).toContain('Jan 25, 2027')
    expect(document.body.style.overflow).toBe('hidden')

    const zoomBtn = Array.from(dialog?.querySelectorAll('button') ?? []).find((btn) =>
      btn.textContent?.includes('Zoom In'),
    )
    expect(zoomBtn).toBeDefined()
    expect(zoomBtn?.getAttribute('aria-pressed')).toBe('false')

    zoomBtn!.click()
    await flushPromises()

    expect(zoomBtn?.getAttribute('aria-pressed')).toBe('true')
    expect(zoomBtn?.textContent).toContain('Fit View')

    const openLink = dialog?.querySelector('a[href="/api/public/expenses/10/proof"]')
    expect(openLink?.getAttribute('target')).toBe('_blank')
    expect(openLink?.textContent).toContain('Open Full')

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await flushPromises()
    expect(wrapper.emitted('close')).toHaveLength(1)

    await wrapper.setProps({ open: false })
    await flushPromises()
    expect(document.body.style.overflow).toBe('')
    wrapper.unmount()
  })

  it('renders PDF preview iframe and hides zoom button, and supports download action mode', async () => {
    const wrapper = mount(DocumentPreviewModal, {
      props: {
        open: true,
        src: '/api/admin/expenses/10/proof',
        mimeType: 'application/pdf',
        eyebrow: 'Yearbook · Private to Owner',
        title: 'Yearbook Contract',
        dialogLabel: 'Supporting proof for Yearbook Contract',
        actionMode: 'download',
        actionUrl: '/api/admin/expenses/10/proof?download=1',
      },
      attachTo: document.body,
    })

    await flushPromises()

    const dialog = document.querySelector('[role="dialog"]')
    expect(dialog?.querySelector('iframe[src="/api/admin/expenses/10/proof"]')).not.toBeNull()
    expect(dialog?.textContent).not.toContain('Zoom In')

    const downloadLink = dialog?.querySelector('a[href="/api/admin/expenses/10/proof?download=1"]')
    expect(downloadLink).not.toBeNull()
    expect(downloadLink?.textContent).toContain('Download')

    wrapper.unmount()
  })

  it('shows accessible error state when image fails to load', async () => {
    const wrapper = mount(DocumentPreviewModal, {
      props: {
        open: true,
        src: '/api/public/expenses/99/proof',
        mimeType: 'image/png',
        eyebrow: 'Regalia · Price Proof',
        title: 'Toga Rental',
        dialogLabel: 'Supporting document for Toga Rental',
      },
      attachTo: document.body,
    })

    await flushPromises()

    const img = document.querySelector('[role="dialog"] img')
    expect(img).not.toBeNull()
    img!.dispatchEvent(new Event('error'))
    await flushPromises()

    const alert = document.querySelector('[role="dialog"] [role="alert"]')
    expect(alert?.textContent).toContain('Unable to preview this image inline')
    wrapper.unmount()
  })
})
