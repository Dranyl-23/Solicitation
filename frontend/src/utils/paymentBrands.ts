import type { PaymentChannelType } from '@/types/domain'

export type PaymentBrandKey = 'gcash' | 'maya' | 'landbank' | 'bank'

export const PAYMENT_BRAND_ASSETS: Record<Exclude<PaymentBrandKey, 'bank'>, { src: string; name: string }> = {
  gcash: {
    src: '/brands/gcash.svg',
    name: 'GCash',
  },
  maya: {
    src: '/brands/maya.svg',
    name: 'Maya',
  },
  landbank: {
    src: '/brands/landbank.svg',
    name: 'LANDBANK',
  },
}

export function resolvePaymentBrand(
  channelType: PaymentChannelType,
  bankName?: string | null,
  name?: string | null,
): PaymentBrandKey {
  if (channelType === 'gcash') return 'gcash'
  if (channelType === 'maya') return 'maya'
  const combined = `${bankName ?? ''} ${name ?? ''}`.toLowerCase()
  if (combined.includes('landbank') || combined.includes('land bank')) {
    return 'landbank'
  }
  return 'bank'
}

/**
 * Returns true when the official brand SVG already spells out the label,
 * allowing adjacent text to use sr-only so labels do not visually repeat.
 */
export function isRedundantBrandLabel(brand: PaymentBrandKey, displayLabel: string): boolean {
  const normalized = displayLabel.trim().toLowerCase()
  if (brand === 'gcash') return normalized === 'gcash'
  if (brand === 'maya') return normalized === 'maya'
  if (brand === 'landbank') {
    return (
      normalized === 'landbank' ||
      normalized === 'land bank' ||
      normalized === 'landbank of the philippines'
    )
  }
  return false
}
