import { describe, expect, it } from 'vitest'
import { buildApiUrl } from '@/api/http'

describe('buildApiUrl', () => {
  it('keeps relative API paths unchanged when VITE_API_BASE_URL is empty (single-origin reverse proxy)', () => {
    expect(buildApiUrl('/api/admin/donations/42/receipt', '')).toBe('/api/admin/donations/42/receipt')
    expect(buildApiUrl('/api/public/expenses/10/proof', '')).toBe('/api/public/expenses/10/proof')
  })

  it('prefixes relative receipt, proof, and storage URLs with API base in split-subdomain setups', () => {
    expect(buildApiUrl('/api/admin/donations/42/receipt', 'https://api.example.com/')).toBe(
      'https://api.example.com/api/admin/donations/42/receipt',
    )
    expect(
      buildApiUrl('/api/admin/donations/42/receipt?download=1', 'https://api.example.com'),
    ).toBe('https://api.example.com/api/admin/donations/42/receipt?download=1')
    expect(buildApiUrl('/api/public/expenses/10/proof', 'https://api.example.com')).toBe(
      'https://api.example.com/api/public/expenses/10/proof',
    )
    expect(buildApiUrl('/storage/payment-qr/gcash.png', 'https://api.example.com')).toBe(
      'https://api.example.com/storage/payment-qr/gcash.png',
    )
  })

  it('leaves absolute HTTP(S), blob, and data URLs untouched', () => {
    expect(buildApiUrl('https://cdn.example.com/portrait.jpg', 'https://api.example.com')).toBe(
      'https://cdn.example.com/portrait.jpg',
    )
    expect(buildApiUrl('blob:https://example.com/1234', 'https://api.example.com')).toBe(
      'blob:https://example.com/1234',
    )
    expect(buildApiUrl('', 'https://api.example.com')).toBe('')
  })
})
