import { ref } from 'vue'
import { defineStore } from 'pinia'
import { publicApi } from '@/api/publicApi'
import type {
  FundraisingProgress,
  PublicExpenseItem,
  PublicSiteSettings,
  PublicSupporter,
} from '@/types/domain'

export const useSiteStore = defineStore('site', () => {
  const settings = ref<PublicSiteSettings | null>(null)
  const progress = ref<FundraisingProgress | null>(null)
  const expenses = ref<PublicExpenseItem[]>([])
  const expenseSummary = ref<{ planned_total: string; actual_paid_total: string }>({
    planned_total: '0.00',
    actual_paid_total: '0.00',
  })
  const supporters = ref<PublicSupporter[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function loadPublicOverview(): Promise<void> {
    loading.value = true
    error.value = null
    try {
      const [settingsRes, progressRes, expensesRes, supportersRes] = await Promise.all([
        publicApi.getSettings(),
        publicApi.getProgress(),
        publicApi.getExpenses(),
        publicApi.getSupporters(),
      ])
      settings.value = settingsRes
      progress.value = progressRes
      expenses.value = expensesRes.data
      expenseSummary.value = {
        planned_total: expensesRes.summary.planned_total,
        actual_paid_total: expensesRes.summary.actual_paid_total,
      }
      supporters.value = supportersRes
    } catch (err) {
      error.value =
        err instanceof Error
          ? err.message
          : 'Unable to load fundraising overview right now.'
    } finally {
      loading.value = false
    }
  }

  async function ensureSettingsLoaded(): Promise<void> {
    if (settings.value !== null) return
    try {
      settings.value = await publicApi.getSettings()
    } catch {
      // Fall back silently to default policy text when offline.
    }
  }

  return {
    settings,
    progress,
    expenses,
    expenseSummary,
    supporters,
    loading,
    error,
    loadPublicOverview,
    ensureSettingsLoaded,
  }
})
