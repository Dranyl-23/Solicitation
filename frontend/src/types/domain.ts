export type DonationStatus =
  | 'pending'
  | 'processing'
  | 'verified'
  | 'rejected'
  | 'refunded'

export type PaymentChannelType = 'gcash' | 'maya' | 'bank_transfer'

export type ExpenseStatus = 'planned' | 'paid'

export interface PublicSiteSettings {
  site_title: string
  tagline: string | null
  owner_display_name: string | null
  story_title: string | null
  story_body: string | null
  portrait_url: string | null
  goal_amount: string
  currency: 'PHP'
  contact_email: string | null
  contact_note: string | null
  privacy_policy: string | null
  donation_policy: string | null
}

export interface FundraisingProgress {
  goal_amount: string
  total_raised: string
  remaining_goal: string
  progress_percent: number
  verified_count: number
  currency: 'PHP'
}

export interface PublicPaymentMethod {
  id: number
  name: string
  channel_type: PaymentChannelType
  account_name: string
  account_number: string
  bank_name: string | null
  instructions: string | null
  qr_image_url: string | null
}

export interface PublicExpenseCategory {
  id: number
  name: string
  slug: string
  description: string | null
}

export interface PublicExpenseItem {
  id: number
  expense_category_id: number
  category_name: string
  title: string
  description: string | null
  planned_amount: string
  actual_amount: string | null
  currency: 'PHP'
  status: ExpenseStatus
  incurred_at: string | null
  has_public_proof?: boolean
  proof_mime_type?: string | null
  proof_url?: string | null
}

export interface PublicExpensesResponse {
  data: PublicExpenseItem[]
  summary: {
    planned_total: string
    actual_paid_total: string
    currency: 'PHP'
  }
}

export interface PublicSupporter {
  reference_code: string
  display_name: string
  verified_amount: string
  currency: 'PHP'
  category_name: string | null
  verified_at: string | null
}

export interface PublicDonationConfirmation {
  reference_code: string
  status: DonationStatus
  status_label: string
  submitted_amount: string
  currency: 'PHP'
  expense_category_id: number | null
  expense_category_name: string | null
  payment_method_name: string | null
  transaction_date?: string | null
  submitted_at: string | null
}

export interface DonationThankYouPayload {
  referenceCode: string
  submittedAmount: string
  channelName: string
  channelType: PaymentChannelType
  bankName?: string | null
  categoryName?: string | null
  transactionDate?: string | null
  submittedAt?: string | null
  donorFirstName?: string | null
  isAnonymous: boolean
  hasEmail: boolean
  ownerDisplayName?: string | null
}

export interface AdminUser {
  id: number
  name: string
  email: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}

export interface AdminPaymentSubmission {
  id: number
  payment_method_id: number | null
  method_name: string
  method_type: PaymentChannelType
  donor_reference_number: string
  transaction_date?: string | null
  receipt_mime_type: string
  receipt_size_bytes: number
  receipt_original_ext: string
  receipt_sha256?: string | null
  receipt_stream_url: string
  owner_notes: string | null
  submitted_at: string | null
}

export interface AdminDonation {
  id: number
  reference_code: string
  submitted_amount: string
  verified_amount: string | null
  currency: 'PHP'
  status: DonationStatus
  expense_category_id: number | null
  expense_category_name: string | null
  donor_name: string | null
  donor_email: string | null
  donor_message: string | null
  is_anonymous: boolean
  public_display_consent: boolean
  verified_at: string | null
  rejected_at: string | null
  rejection_reason: string | null
  refunded_at: string | null
  refund_reason: string | null
  created_at: string | null
  updated_at: string | null
  has_duplicate_reference: boolean
  has_duplicate_receipt?: boolean
  duplicate_reference_codes?: string[]
  submission: AdminPaymentSubmission | null
}

export interface AdminCategoryBreakdownItem {
  expense_category_id: number | null
  category_name: string
  is_general: boolean
  planned_total: string | null
  actual_paid_total: string | null
  verified_total: string
  verified_count: number
  processing_total: string
  processing_count: number
}

export interface AdminFinancialSummary {
  currency: 'PHP'
  goal_amount: string
  verified_net_raised: string
  verified_gross_total: string
  verified_count: number
  remaining_goal: string
  progress_percent: number
  processing_total: string
  processing_count: number
  pending_total: string
  pending_count: number
  refunded_total: string
  refunded_count: number
  rejected_total: string
  rejected_count: number
  expenses_planned_total: string
  expenses_actual_paid_total: string
}

export interface AdminDashboardData {
  summary: AdminFinancialSummary
  category_breakdown: AdminCategoryBreakdownItem[]
  recent_processing: AdminDonation[]
}

export interface AdminPaymentMethod extends PublicPaymentMethod {
  is_active: boolean
  sort_order: number
  created_at: string | null
  updated_at: string | null
}

export interface AdminExpenseCategory {
  id: number
  name: string
  slug: string
  description: string | null
  sort_order: number
  expenses_count?: number
}

export interface AdminExpense {
  id: number
  expense_category_id: number
  category_name: string | null
  title: string
  description: string | null
  planned_amount: string
  actual_amount: string | null
  currency: 'PHP'
  status: ExpenseStatus
  incurred_at: string | null
  is_public: boolean
  has_proof: boolean
  proof_is_public: boolean
  proof_mime_type: string | null
  proof_size_bytes: number | null
  proof_stream_url: string | null
  sort_order: number
  created_at: string | null
  updated_at: string | null
}

export interface AdminAuditLog {
  id: number
  actor_id: number | null
  actor_name: string | null
  action: string
  auditable_type: string | null
  auditable_id: number | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  reason: string | null
  ip_address: string | null
  created_at: string | null
}
