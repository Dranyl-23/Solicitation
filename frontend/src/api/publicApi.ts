import { apiRequest } from '@/api/http'
import type {
  FundraisingProgress,
  PublicDonationConfirmation,
  PublicExpenseCategory,
  PublicExpensesResponse,
  PublicPaymentMethod,
  PublicSiteSettings,
  PublicSupporter,
} from '@/types/domain'

export const publicApi = {
  async getSettings(): Promise<PublicSiteSettings> {
    const res = await apiRequest<{ data: PublicSiteSettings }>('/api/public/settings')
    return res.data
  },

  async getProgress(): Promise<FundraisingProgress> {
    const res = await apiRequest<{ data: FundraisingProgress }>('/api/public/progress')
    return res.data
  },

  async getPaymentMethods(): Promise<PublicPaymentMethod[]> {
    const res = await apiRequest<{ data: PublicPaymentMethod[] }>('/api/public/payment-methods')
    return res.data
  },

  async getExpenseCategories(): Promise<PublicExpenseCategory[]> {
    const res = await apiRequest<{ data: PublicExpenseCategory[] }>('/api/public/expense-categories')
    return res.data
  },

  async getExpenses(): Promise<PublicExpensesResponse> {
    return apiRequest<PublicExpensesResponse>('/api/public/expenses')
  },

  async getSupporters(): Promise<PublicSupporter[]> {
    const res = await apiRequest<{ data: PublicSupporter[] }>('/api/public/supporters')
    return res.data
  },

  async submitDonation(formData: FormData): Promise<PublicDonationConfirmation> {
    const res = await apiRequest<{ data: PublicDonationConfirmation }>('/api/public/donations', {
      method: 'POST',
      body: formData,
      isFormData: true,
    })
    return res.data
  },
}
