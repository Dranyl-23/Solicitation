import { describe, expect, it } from 'vitest'
import { clampProgressPercent, formatManilaDate, formatPhp } from '@/utils/format'

describe('format utilities', () => {
  it('formats PHP currency accurately from decimal strings and numbers', () => {
    expect(formatPhp('30000.00')).toBe('₱30,000.00')
    expect(formatPhp(1250.5)).toBe('₱1,250.50')
    expect(formatPhp(null)).toBe('₱0.00')
    expect(formatPhp('invalid')).toBe('₱0.00')
  })

  it('clamps progress percentages safely between 0 and 100', () => {
    expect(clampProgressPercent(-5)).toBe(0)
    expect(clampProgressPercent(42.56)).toBe(42.6)
    expect(clampProgressPercent(145)).toBe(100)
    expect(clampProgressPercent(Number.NaN)).toBe(0)
  })

  it('formats dates in Asia/Manila timezone cleanly', () => {
    expect(formatManilaDate('2026-12-03T18:00:00Z')).toContain('2026')
    expect(formatManilaDate(null)).toBe('—')
  })
})
