import { apiRequest } from '@/api/http'
import type {
  AdminAuditLog,
  AdminDashboardData,
  AdminDonation,
  AdminExpense,
  AdminExpenseCategory,
  AdminPaymentMethod,
  AdminUser,
  DonationStatus,
  ExpenseStatus,
  PaginatedResponse,
  PublicSiteSettings,
} from '@/types/domain'

export const adminApi = {
  async getDashboard(): Promise<AdminDashboardData> {
    const res = await apiRequest<{ data: AdminDashboardData }>('/api/admin/dashboard')
    return res.data
  },

  async listDonations(params: {
    page?: number
    per_page?: number
    status?: DonationStatus | ''
    expense_category_id?: number | 'general' | ''
    search?: string
  }): Promise<PaginatedResponse<AdminDonation>> {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.status) query.set('status', params.status)
    if (params.expense_category_id !== undefined && params.expense_category_id !== '') {
      query.set('expense_category_id', String(params.expense_category_id))
    }
    if (params.search && params.search.trim() !== '') query.set('search', params.search.trim())

    const qs = query.toString()
    return apiRequest<PaginatedResponse<AdminDonation>>(
      `/api/admin/donations${qs ? `?${qs}` : ''}`,
    )
  },

  async getDonation(id: number): Promise<AdminDonation> {
    const res = await apiRequest<{ data: AdminDonation }>(`/api/admin/donations/${id}`)
    return res.data
  },

  async updateDonationCategory(
    id: number,
    payload: { expense_category_id: number | null; reason?: string },
  ): Promise<AdminDonation> {
    const res = await apiRequest<{ data: AdminDonation }>(`/api/admin/donations/${id}/category`, {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async verifyDonation(
    id: number,
    payload: { verified_amount?: string; owner_notes?: string },
  ): Promise<AdminDonation> {
    const res = await apiRequest<{ data: AdminDonation }>(`/api/admin/donations/${id}/verify`, {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async rejectDonation(
    id: number,
    payload: { rejection_reason: string; owner_notes?: string },
  ): Promise<AdminDonation> {
    const res = await apiRequest<{ data: AdminDonation }>(`/api/admin/donations/${id}/reject`, {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async refundDonation(id: number, payload: { refund_reason: string }): Promise<AdminDonation> {
    const res = await apiRequest<{ data: AdminDonation }>(`/api/admin/donations/${id}/refund`, {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async getSettings(): Promise<PublicSiteSettings> {
    const res = await apiRequest<{ data: PublicSiteSettings }>('/api/admin/settings')
    return res.data
  },

  async updateSettings(formData: FormData): Promise<PublicSiteSettings> {
    const res = await apiRequest<{ data: PublicSiteSettings }>('/api/admin/settings', {
      method: 'POST',
      body: formData,
      isFormData: true,
    })
    return res.data
  },

  async listPaymentMethods(): Promise<AdminPaymentMethod[]> {
    const res = await apiRequest<{ data: AdminPaymentMethod[] }>('/api/admin/payment-methods')
    return res.data
  },

  async createPaymentMethod(formData: FormData): Promise<AdminPaymentMethod> {
    const res = await apiRequest<{ data: AdminPaymentMethod }>('/api/admin/payment-methods', {
      method: 'POST',
      body: formData,
      isFormData: true,
    })
    return res.data
  },

  async updatePaymentMethod(id: number, formData: FormData): Promise<AdminPaymentMethod> {
    const res = await apiRequest<{ data: AdminPaymentMethod }>(`/api/admin/payment-methods/${id}`, {
      method: 'POST',
      body: formData,
      isFormData: true,
    })
    return res.data
  },

  async deletePaymentMethod(id: number): Promise<void> {
    await apiRequest(`/api/admin/payment-methods/${id}`, { method: 'DELETE' })
  },

  async listExpenseCategories(): Promise<AdminExpenseCategory[]> {
    const res = await apiRequest<{ data: AdminExpenseCategory[] }>('/api/admin/expense-categories')
    return res.data
  },

  async createExpenseCategory(payload: {
    name: string
    description?: string | null
    sort_order?: number
  }): Promise<AdminExpenseCategory> {
    const res = await apiRequest<{ data: AdminExpenseCategory }>('/api/admin/expense-categories', {
      method: 'POST',
      body: payload,
    })
    return res.data
  },

  async updateExpenseCategory(
    id: number,
    payload: { name: string; description?: string | null; sort_order?: number },
  ): Promise<AdminExpenseCategory> {
    const res = await apiRequest<{ data: AdminExpenseCategory }>(
      `/api/admin/expense-categories/${id}`,
      {
        method: 'PATCH',
        body: payload,
      },
    )
    return res.data
  },

  async deleteExpenseCategory(id: number): Promise<void> {
    await apiRequest(`/api/admin/expense-categories/${id}`, { method: 'DELETE' })
  },

  async listExpenses(): Promise<AdminExpense[]> {
    const res = await apiRequest<{ data: AdminExpense[] }>('/api/admin/expenses')
    return res.data
  },

  async createExpense(payload: {
    expense_category_id: number
    title: string
    description?: string | null
    planned_amount: string
    actual_amount?: string | null
    status: ExpenseStatus
    incurred_at?: string | null
    is_public: boolean
    sort_order?: number
  }): Promise<AdminExpense> {
    const res = await apiRequest<{ data: AdminExpense }>('/api/admin/expenses', {
      method: 'POST',
      body: payload,
    })
    return res.data
  },

  async updateExpense(
    id: number,
    payload: {
      expense_category_id: number
      title: string
      description?: string | null
      planned_amount: string
      actual_amount?: string | null
      status: ExpenseStatus
      incurred_at?: string | null
      is_public: boolean
      sort_order?: number
    },
  ): Promise<AdminExpense> {
    const res = await apiRequest<{ data: AdminExpense }>(`/api/admin/expenses/${id}`, {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async deleteExpense(id: number): Promise<void> {
    await apiRequest(`/api/admin/expenses/${id}`, { method: 'DELETE' })
  },

  async listAuditLogs(params: {
    page?: number
    per_page?: number
    action?: string
  }): Promise<PaginatedResponse<AdminAuditLog>> {
    const query = new URLSearchParams()
    if (params.page) query.set('page', String(params.page))
    if (params.per_page) query.set('per_page', String(params.per_page))
    if (params.action && params.action.trim() !== '') query.set('action', params.action.trim())

    const qs = query.toString()
    return apiRequest<PaginatedResponse<AdminAuditLog>>(
      `/api/admin/audit-logs${qs ? `?${qs}` : ''}`,
    )
  },

  async updateProfile(payload: { name: string; email: string }): Promise<AdminUser> {
    const res = await apiRequest<{ data: AdminUser }>('/api/auth/profile', {
      method: 'PATCH',
      body: payload,
    })
    return res.data
  },

  async updatePassword(payload: {
    current_password: string
    password: string
    password_confirmation: string
  }): Promise<void> {
    await apiRequest('/api/auth/password', {
      method: 'PATCH',
      body: payload,
    })
  },
}
