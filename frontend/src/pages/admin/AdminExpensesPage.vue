<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import { ApiError, type FieldErrors } from '@/api/http'
import BaseDatePicker from '@/components/BaseDatePicker.vue'
import BaseSelect, { type SelectOption } from '@/components/BaseSelect.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import EmptyState from '@/components/EmptyState.vue'
import type { AdminExpense, AdminExpenseCategory, ExpenseStatus } from '@/types/domain'
import { formatManilaDate, formatPhp } from '@/utils/format'

const categories = ref<AdminExpenseCategory[]>([])
const expenses = ref<AdminExpense[]>([])
const loading = ref(true)
const error = ref<string | null>(null)
const fieldErrors = ref<FieldErrors>({})
const successMessage = ref<string | null>(null)
const busy = ref(false)

// Category Form
const editingCategoryId = ref<number | null>(null)
const catName = ref('')
const catDescription = ref('')
const catSortOrder = ref(0)

// Expense Form
const editingExpenseId = ref<number | null>(null)
const expCategoryId = ref<number | null>(null)
const expTitle = ref('')
const expDescription = ref('')
const expPlanned = ref('')
const expActual = ref('')
const expStatus = ref<ExpenseStatus>('planned')
const expIncurredAt = ref('')
const expIsPublic = ref(true)
const expSortOrder = ref(0)

// Delete Confirmations
const deleteTarget = ref<{ type: 'category' | 'expense'; id: number; label: string } | null>(null)

const categoryOptions = computed<SelectOption[]>(() =>
  categories.value.map((cat) => ({
    value: cat.id,
    label: cat.name,
    description: cat.description || undefined,
  })),
)

const expenseStatusOptions: SelectOption[] = [
  { value: 'planned', label: 'Planned (Estimate)', description: 'Expected graduation expense' },
  { value: 'paid', label: 'Paid (Actual Expense)', description: 'Already settled disbursement' },
]

async function loadAll(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const [cats, exps] = await Promise.all([
      adminApi.listExpenseCategories(),
      adminApi.listExpenses(),
    ])
    categories.value = cats
    expenses.value = exps
    if (expCategoryId.value === null && cats.length > 0) {
      expCategoryId.value = cats[0].id
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load expenses.'
  } finally {
    loading.value = false
  }
}

function resetCategoryForm(): void {
  editingCategoryId.value = null
  catName.value = ''
  catDescription.value = ''
  catSortOrder.value = 0
}

function editCategory(cat: AdminExpenseCategory): void {
  editingCategoryId.value = cat.id
  catName.value = cat.name
  catDescription.value = cat.description ?? ''
  catSortOrder.value = cat.sort_order
}

async function saveCategory(): Promise<void> {
  error.value = null
  fieldErrors.value = {}
  successMessage.value = null
  busy.value = true
  try {
    const payload = {
      name: catName.value.trim(),
      description: catDescription.value.trim() || null,
      sort_order: Number(catSortOrder.value) || 0,
    }
    if (editingCategoryId.value) {
      await adminApi.updateExpenseCategory(editingCategoryId.value, payload)
      successMessage.value = 'Expense category updated.'
    } else {
      await adminApi.createExpenseCategory(payload)
      successMessage.value = 'Expense category added.'
    }
    resetCategoryForm()
    await loadAll()
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = err.message
      fieldErrors.value = err.fieldErrors
    } else {
      error.value = 'Unable to save expense category.'
    }
  } finally {
    busy.value = false
  }
}

function resetExpenseForm(): void {
  editingExpenseId.value = null
  expTitle.value = ''
  expDescription.value = ''
  expPlanned.value = ''
  expActual.value = ''
  expStatus.value = 'planned'
  expIncurredAt.value = ''
  expIsPublic.value = true
  expSortOrder.value = 0
  if (categories.value.length > 0) {
    expCategoryId.value = categories.value[0].id
  }
}

function editExpense(item: AdminExpense): void {
  editingExpenseId.value = item.id
  expCategoryId.value = item.expense_category_id
  expTitle.value = item.title
  expDescription.value = item.description ?? ''
  expPlanned.value = item.planned_amount
  expActual.value = item.actual_amount ?? ''
  expStatus.value = item.status
  expIncurredAt.value = item.incurred_at ?? ''
  expIsPublic.value = item.is_public
  expSortOrder.value = item.sort_order
}

async function saveExpense(): Promise<void> {
  if (!expCategoryId.value) {
    error.value = 'Create and select an expense category first.'
    return
  }
  error.value = null
  fieldErrors.value = {}
  successMessage.value = null
  busy.value = true
  try {
    const payload = {
      expense_category_id: expCategoryId.value,
      title: expTitle.value.trim(),
      description: expDescription.value.trim() || null,
      planned_amount: expPlanned.value.trim(),
      actual_amount: expActual.value.trim() || null,
      status: expStatus.value,
      incurred_at: expIncurredAt.value || null,
      is_public: expIsPublic.value,
      sort_order: Number(expSortOrder.value) || 0,
    }
    if (editingExpenseId.value) {
      await adminApi.updateExpense(editingExpenseId.value, payload)
      successMessage.value = 'Graduation expense updated.'
    } else {
      await adminApi.createExpense(payload)
      successMessage.value = 'Graduation expense added.'
    }
    resetExpenseForm()
    await loadAll()
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = err.message
      fieldErrors.value = err.fieldErrors
    } else {
      error.value = 'Unable to save graduation expense.'
    }
  } finally {
    busy.value = false
  }
}

async function confirmDelete(): Promise<void> {
  if (!deleteTarget.value) return
  const target = deleteTarget.value
  busy.value = true
  error.value = null
  successMessage.value = null
  try {
    if (target.type === 'category') {
      await adminApi.deleteExpenseCategory(target.id)
      successMessage.value = 'Expense category deleted.'
    } else {
      await adminApi.deleteExpense(target.id)
      successMessage.value = 'Expense item deleted.'
    }
    deleteTarget.value = null
    await loadAll()
  } catch (err) {
    deleteTarget.value = null
    error.value = err instanceof ApiError ? err.message : 'Unable to delete item.'
  } finally {
    busy.value = false
  }
}

onMounted(() => {
  void loadAll()
})
</script>

<template>
  <div class="space-y-6">
    <!-- Overtake Header Strip -->
    <header class="overtake-shell-light rounded-[26px] px-5 py-6 sm:px-7">
      <div class="overtake-hairlines-light pointer-events-none absolute inset-0" aria-hidden="true" />
      <div class="relative z-10 space-y-2">
        <span class="inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1 text-xs font-semibold text-foreground shadow-2xs">
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
          <span>Graduation budget</span>
          <span class="h-1.5 w-1.5 rounded-full bg-foreground" aria-hidden="true" />
        </span>
        <h1 class="text-3xl font-semibold tracking-[-0.035em] text-foreground sm:text-4xl">
          Graduation Expenses &amp; Categories
        </h1>
        <p class="max-w-2xl text-sm text-muted-foreground">
          Keep planned estimates distinct from actual paid costs. Only items marked Public appear on the landing page.
        </p>
      </div>
    </header>

    <div
      v-if="successMessage"
      role="status"
      class="rounded-2xl border border-status-verified-fg/30 bg-status-verified-bg p-3.5 text-sm font-medium text-status-verified-fg"
    >
      {{ successMessage }}
    </div>

    <FormErrorSummary :summary-message="error" :field-errors="fieldErrors" />

    <!-- Two-Column Management Grid -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
      <!-- Categories Panel -->
      <section class="space-y-4 rounded-[26px] bg-surface-subtle p-5 sm:p-6 xl:col-span-4">
        <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
          {{ editingCategoryId ? 'Edit Category' : 'Add Expense Category' }}
        </h2>
        <form class="space-y-3" @submit.prevent="saveCategory">
          <div>
            <label for="cat-name" class="block text-xs font-bold text-foreground">Category Name *</label>
            <input
              id="cat-name"
              v-model.trim="catName"
              type="text"
              required
              placeholder="e.g. Graduation Fees"
              class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
          </div>
          <div>
            <label for="cat-desc" class="block text-xs font-bold text-foreground">Description</label>
            <input
              id="cat-desc"
              v-model.trim="catDescription"
              type="text"
              class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
          </div>
          <div class="flex flex-wrap gap-2 pt-1">
            <button
              type="submit"
              :disabled="busy"
              class="btn-overtake-dark inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
            >
              <PlusIcon class="h-4 w-4 text-overtake-lime" aria-hidden="true" />
              <span>{{ editingCategoryId ? 'Update' : 'Add Category' }}</span>
            </button>
            <button
              v-if="editingCategoryId"
              type="button"
              class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full bg-card px-4 text-xs font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              @click="resetCategoryForm"
            >
              Cancel
            </button>
          </div>
        </form>

        <div class="border-t border-border pt-4">
          <h3 class="text-xs font-bold tracking-wider text-muted-foreground uppercase">
            Categories ({{ categories.length }})
          </h3>
          <ul class="mt-2.5 space-y-2 text-sm">
            <li
              v-for="cat in categories"
              :key="cat.id"
              class="flex items-center justify-between gap-2 rounded-2xl bg-card px-3.5 py-2.5"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-foreground">{{ cat.name }}</p>
                <p class="text-xs text-muted-foreground">
                  {{ cat.expenses_count ?? 0 }} item{{ (cat.expenses_count ?? 0) === 1 ? '' : 's' }}
                </p>
              </div>
              <div class="flex shrink-0 gap-1.5">
                <button
                  type="button"
                  :aria-label="`Edit ${cat.name}`"
                  class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="editCategory(cat)"
                >
                  <PencilSquareIcon class="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                  type="button"
                  :aria-label="`Delete ${cat.name}`"
                  class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-surface-subtle text-destructive transition-colors hover:bg-status-rejected-bg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="deleteTarget = { type: 'category', id: cat.id, label: cat.name }"
                >
                  <TrashIcon class="h-4 w-4" aria-hidden="true" />
                </button>
              </div>
            </li>
          </ul>
        </div>
      </section>

      <!-- Expense Item Form + List -->
      <section class="space-y-5 xl:col-span-8">
        <div class="rounded-[26px] bg-surface-subtle p-5 sm:p-6">
          <h2 class="text-xl font-semibold tracking-[-0.02em] text-foreground">
            {{ editingExpenseId ? 'Edit Expense Item' : 'Add Expense Item' }}
          </h2>
          <form class="mt-4 grid grid-cols-1 gap-4 rounded-[20px] bg-card p-5 sm:grid-cols-2" @submit.prevent="saveExpense">
            <div>
              <label for="exp-category" class="block text-xs font-bold text-foreground">Category *</label>
              <div class="mt-1">
                <BaseSelect
                  id="exp-category"
                  :model-value="expCategoryId"
                  :options="categoryOptions"
                  placeholder="Add a category first"
                  aria-label="Expense category"
                  :disabled="categories.length === 0"
                  @update:model-value="expCategoryId = Number($event)"
                />
              </div>
            </div>

            <div>
              <label for="exp-title" class="block text-xs font-bold text-foreground">Expense Title *</label>
              <input
                id="exp-title"
                v-model.trim="expTitle"
                type="text"
                required
                placeholder="e.g. Academic Regalia & Toga Rental"
                class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div>
              <label for="exp-planned" class="block text-xs font-bold text-foreground">Planned Amount (PHP) *</label>
              <input
                id="exp-planned"
                v-model.trim="expPlanned"
                type="text"
                inputmode="decimal"
                required
                placeholder="2500.00"
                class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 font-mono text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div>
              <label for="exp-status" class="block text-xs font-bold text-foreground">Status *</label>
              <div class="mt-1">
                <BaseSelect
                  id="exp-status"
                  :model-value="expStatus"
                  :options="expenseStatusOptions"
                  aria-label="Expense status"
                  @update:model-value="expStatus = $event as ExpenseStatus"
                />
              </div>
            </div>

            <div>
              <label for="exp-actual" class="block text-xs font-bold text-foreground">
                Actual Paid Amount (PHP) {{ expStatus === 'paid' ? '*' : '(Optional)' }}
              </label>
              <input
                id="exp-actual"
                v-model.trim="expActual"
                type="text"
                inputmode="decimal"
                :required="expStatus === 'paid'"
                placeholder="2300.00"
                class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 font-mono text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div>
              <label for="exp-date" class="block text-xs font-bold text-foreground">Date Incurred (Optional)</label>
              <div class="mt-1">
                <BaseDatePicker
                  id="exp-date"
                  v-model="expIncurredAt"
                  placeholder="Select date…"
                  aria-label="Date incurred"
                />
              </div>
            </div>

            <div class="sm:col-span-2">
              <label for="exp-desc" class="block text-xs font-bold text-foreground">Description (Optional)</label>
              <input
                id="exp-desc"
                v-model.trim="expDescription"
                type="text"
                class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1 sm:col-span-2">
              <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-foreground">
                <input
                  v-model="expIsPublic"
                  type="checkbox"
                  class="h-5 w-5 rounded border-border-strong accent-primary"
                />
                <span>Show publicly on landing page</span>
              </label>

              <div class="flex gap-2">
                <button
                  v-if="editingExpenseId"
                  type="button"
                  class="btn-overtake-outline inline-flex min-h-11 items-center rounded-full px-4 text-xs font-semibold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                  @click="resetExpenseForm"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  :disabled="busy || categories.length === 0"
                  class="btn-overtake-dark inline-flex min-h-11 items-center rounded-full px-6 text-xs font-semibold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                >
                  {{ editingExpenseId ? 'Save Changes' : 'Add Expense' }}
                </button>
              </div>
            </div>
          </form>
        </div>

        <EmptyState
          v-if="!loading && expenses.length === 0"
          title="No expense items recorded yet"
          description="Add a category on the left, then record planned graduation expenses above."
        />

        <div
          v-else-if="expenses.length > 0"
          class="overflow-x-auto rounded-[24px] border border-border bg-card"
        >
          <table class="w-full min-w-160 border-collapse text-left text-sm">
            <thead class="border-b border-border bg-surface-subtle text-xs font-semibold tracking-wider text-muted-foreground uppercase">
              <tr>
                <th scope="col" class="px-5 py-3.5">Item</th>
                <th scope="col" class="px-4 py-3.5 text-right">Planned</th>
                <th scope="col" class="px-4 py-3.5 text-right">Actual Paid</th>
                <th scope="col" class="px-4 py-3.5">Visibility</th>
                <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border/70">
              <tr v-for="item in expenses" :key="item.id" class="transition-colors hover:bg-surface-subtle/50">
                <td class="px-5 py-3.5">
                  <p class="font-semibold text-foreground">{{ item.title }}</p>
                  <p class="text-xs text-muted-foreground">
                    {{ item.category_name }} &middot; {{ item.status === 'paid' ? 'Paid' : 'Planned' }}
                    <span v-if="item.incurred_at"> &middot; {{ formatManilaDate(item.incurred_at) }}</span>
                  </p>
                </td>
                <td class="px-4 py-3.5 text-right font-mono tabular-nums">
                  {{ formatPhp(item.planned_amount) }}
                </td>
                <td class="px-4 py-3.5 text-right font-mono font-semibold tabular-nums">
                  {{ item.actual_amount !== null ? formatPhp(item.actual_amount) : '—' }}
                </td>
                <td class="px-4 py-3.5 text-xs font-bold">
                  <span
                    class="inline-flex rounded-full px-2.5 py-0.5"
                    :class="
                      item.is_public
                        ? 'bg-status-verified-bg text-status-verified-fg'
                        : 'bg-surface-subtle text-muted-foreground'
                    "
                  >
                    {{ item.is_public ? 'Public' : 'Private' }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-right">
                  <div class="inline-flex gap-1.5">
                    <button
                      type="button"
                      :aria-label="`Edit ${item.title}`"
                      class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-surface-subtle text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                      @click="editExpense(item)"
                    >
                      <PencilSquareIcon class="h-4 w-4" aria-hidden="true" />
                    </button>
                    <button
                      type="button"
                      :aria-label="`Delete ${item.title}`"
                      class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-surface-subtle text-destructive transition-colors hover:bg-status-rejected-bg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                      @click="deleteTarget = { type: 'expense', id: item.id, label: item.title }"
                    >
                      <TrashIcon class="h-4 w-4" aria-hidden="true" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <ConfirmDialog
      :open="deleteTarget !== null"
      :title="`Delete ${deleteTarget?.type === 'category' ? 'Expense Category' : 'Expense Item'}`"
      :description="`Are you sure you want to delete '${deleteTarget?.label}'? This action is recorded in the audit log.`"
      confirm-label="Delete"
      variant="destructive"
      :loading="busy"
      @confirm="confirmDelete"
      @cancel="deleteTarget = null"
    />
  </div>
</template>
