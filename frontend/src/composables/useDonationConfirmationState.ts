import { readonly, ref } from 'vue'
import type { DonationThankYouPayload } from '@/types/domain'

/**
 * In-memory confirmation summary for the most recent donation submitted in this browser tab.
 * Intentionally avoids URL query strings and browser storage so /donate/confirmed cannot be spoofed
 * via crafted links and no confirmation details persist on disk.
 */
const lastDonationConfirmation = ref<DonationThankYouPayload | null>(null)

export function setDonationConfirmation(payload: DonationThankYouPayload): void {
  lastDonationConfirmation.value = { ...payload }
}

export function clearDonationConfirmation(): void {
  lastDonationConfirmation.value = null
}

export function useDonationConfirmationState() {
  return {
    confirmation: readonly(lastDonationConfirmation),
    setDonationConfirmation,
    clearDonationConfirmation,
  }
}
