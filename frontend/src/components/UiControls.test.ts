import { describe, expect, it, vi, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import BaseDatePicker from '@/components/BaseDatePicker.vue'
import BaseSelect from '@/components/BaseSelect.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { useAuthStore } from '@/stores/auth'

describe('BaseSelect custom dropdown', () => {
  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('opens teleported listbox, supports keyboard navigation, and emits selected option', async () => {
    const wrapper = mount(BaseSelect, {
      attachTo: document.body,
      props: {
        id: 'channel-select',
        modelValue: 'gcash',
        ariaLabel: 'Payment channel',
        options: [
          { value: 'gcash', label: 'GCash' },
          { value: 'maya', label: 'Maya' },
          { value: 'bank_transfer', label: 'Bank Transfer' },
        ],
      },
    })

    const trigger = wrapper.get('button[role="combobox"]')
    expect(trigger.text()).toContain('GCash')
    expect(trigger.attributes('aria-expanded')).toBe('false')

    await trigger.trigger('click')
    expect(trigger.attributes('aria-expanded')).toBe('true')
    const options = document.body.querySelectorAll('[role="option"]')
    expect(options).toHaveLength(3)

    await trigger.trigger('keydown', { key: 'ArrowDown' })
    await trigger.trigger('keydown', { key: 'Enter' })

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['maya'])
    expect(wrapper.emitted('change')?.[0]).toEqual(['maya'])
    expect(trigger.attributes('aria-expanded')).toBe('false')
    wrapper.unmount()
  })
})

describe('PasswordInput visibility toggle', () => {
  it('toggles input type between password and text with accessible button labels', async () => {
    const wrapper = mount(PasswordInput, {
      props: {
        id: 'test-password',
        modelValue: 'MyStrongPass123',
      },
    })

    const input = wrapper.get('input#test-password')
    const toggleBtn = wrapper.get('button[type="button"]')

    expect(input.attributes('type')).toBe('password')
    expect(toggleBtn.attributes('aria-label')).toBe('Show password')
    expect(toggleBtn.attributes('aria-pressed')).toBe('false')

    await toggleBtn.trigger('click')
    expect(input.attributes('type')).toBe('text')
    expect(toggleBtn.attributes('aria-label')).toBe('Hide password')
    expect(toggleBtn.attributes('aria-pressed')).toBe('true')

    await toggleBtn.trigger('click')
    expect(input.attributes('type')).toBe('password')
  })
})

describe('AdminLayout logout confirmation modal', () => {
  afterEach(() => {
    document.body.innerHTML = ''
    vi.restoreAllMocks()
  })

  it('requires modal confirmation before calling authStore.logout()', async () => {
    const pinia = createPinia()
    setActivePinia(pinia)
    const authStore = useAuthStore()
    authStore.user = { id: 1, name: 'Owner', email: 'owner@example.com' }
    const logoutSpy = vi.spyOn(authStore, 'logout').mockResolvedValue()

    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/admin', component: { template: '<div>Admin Home</div>' } },
        { path: '/admin/donations', component: { template: '<div>Queue</div>' } },
        { path: '/admin/expenses', component: { template: '<div>Expenses</div>' } },
        { path: '/admin/payment-methods', component: { template: '<div>Methods</div>' } },
        { path: '/admin/settings', component: { template: '<div>Settings</div>' } },
        { path: '/admin/audit-logs', component: { template: '<div>Logs</div>' } },
        { path: '/admin/profile', component: { template: '<div>Profile</div>' } },
        { path: '/admin/login', component: { template: '<div>Login</div>' } },
        { path: '/', component: { template: '<div>Public</div>' } },
      ],
    })
    await router.push('/admin')
    await router.isReady()

    const wrapper = mount(AdminLayout, {
      attachTo: document.body,
      global: {
        plugins: [pinia, router],
      },
    })

    const signOutTrigger = wrapper
      .findAll('button')
      .find((btn) => btn.text().trim() === 'Sign Out')
    expect(signOutTrigger).toBeDefined()

    await signOutTrigger!.trigger('click')
    expect(logoutSpy).not.toHaveBeenCalled()

    const dialog = document.body.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()
    expect(dialog?.textContent).toContain('Sign Out of Owner Portal?')

    const confirmBtn = Array.from(dialog!.querySelectorAll('button')).find(
      (btn) => btn.textContent?.trim() === 'Sign Out',
    )
    expect(confirmBtn).toBeDefined()
    confirmBtn!.click()
    await new Promise((resolve) => setTimeout(resolve, 10))

    expect(logoutSpy).toHaveBeenCalledTimes(1)
    wrapper.unmount()
  })
})

describe('BaseDatePicker custom calendar', () => {
  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('formats YYYY-MM-DD cleanly, teleports calendar popover above stacking contexts, selects a day, and clears', async () => {
    const wrapper = mount(BaseDatePicker, {
      attachTo: document.body,
      props: {
        id: 'expense-date',
        modelValue: '2026-12-03',
        ariaLabel: 'Date incurred',
      },
    })

    const trigger = wrapper.get('button#expense-date')
    expect(trigger.text()).toContain('Dec 3, 2026')
    expect(trigger.attributes('aria-expanded')).toBe('false')

    await trigger.trigger('click')
    expect(trigger.attributes('aria-expanded')).toBe('true')
    const dialog = document.body.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()

    const day15 = dialog!.querySelector<HTMLButtonElement>('button[data-iso="2026-12-15"]')
    expect(day15).not.toBeNull()
    day15!.click()
    await wrapper.vm.$nextTick()

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['2026-12-15'])
    expect(trigger.attributes('aria-expanded')).toBe('false')

    const clearBtn = wrapper.get('button[aria-label="Clear selected date"]')
    await clearBtn.trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([''])
    wrapper.unmount()
  })
})
