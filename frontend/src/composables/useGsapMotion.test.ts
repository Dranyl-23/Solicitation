import { describe, expect, it, vi, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import {
  animateNumericValue,
  animateProgressRing,
  prefersReducedMotion,
} from '@/composables/useGsapMotion'
import ProgressBar from '@/components/ProgressBar.vue'

describe('useGsapMotion & Hero Glass ProgressBar', () => {
  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('defaults safely to reduced motion when matchMedia is absent or matches reduce', () => {
    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockReturnValue({ matches: true }),
    })
    expect(prefersReducedMotion()).toBe(true)

    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockReturnValue({ matches: false }),
    })
    expect(prefersReducedMotion()).toBe(false)
  })

  it('immediately sets exact target numeric value under reduced motion', () => {
    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockReturnValue({ matches: true }),
    })

    const updates: number[] = []
    const tween = animateNumericValue(0, 15250.5, (v) => updates.push(v))
    expect(tween).toBeNull()
    expect(updates).toEqual([15250.5])
  })

  it('sets exact clamped SVG strokeDashoffset under reduced motion', () => {
    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockReturnValue({ matches: true }),
    })

    const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle')
    const circumference = 200

    animateProgressRing(circle, circumference, 50)
    expect(circle.style.strokeDashoffset).toBe('100')

    animateProgressRing(circle, circumference, 140)
    expect(circle.style.strokeDashoffset).toBe('0')

    animateProgressRing(circle, circumference, -20)
    expect(circle.style.strokeDashoffset).toBe('200')
  })

  it('mounts and unmounts ProgressBar hero-glass variant cleanly with verified figures', () => {
    Object.defineProperty(window, 'matchMedia', {
      writable: true,
      configurable: true,
      value: vi.fn().mockReturnValue({ matches: true }),
    })

    const wrapper = mount(ProgressBar, {
      props: {
        variant: 'hero-glass',
        totalRaised: '12500.00',
        goalAmount: '30000.00',
        remainingGoal: '17500.00',
        progressPercent: 42,
        verifiedCount: 5,
      },
    })

    expect(wrapper.text()).toContain('42%')
    expect(wrapper.text()).toContain('12,500.00')
    expect(wrapper.text()).toContain('30,000.00')
    expect(wrapper.text()).toContain('5')
    expect(wrapper.text()).toContain('Only owner-verified transfers count')

    wrapper.unmount()

    const bentoWrapper = mount(ProgressBar, {
      props: {
        variant: 'bento-ring',
        totalRaised: '14842.00',
        goalAmount: '30000.00',
        remainingGoal: '15158.00',
        progressPercent: 49,
        verifiedCount: 6,
      },
    })

    expect(bentoWrapper.text()).toContain('49%')
    expect(bentoWrapper.text()).toContain('14,842.00')
    expect(bentoWrapper.text()).toContain('30,000.00')
    expect(bentoWrapper.text()).toContain('15,158.00')
    expect(bentoWrapper.text()).toContain('6 verified')
    bentoWrapper.unmount()
  })
})
