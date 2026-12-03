<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { adminApi } from '@/api/adminApi'
import { ApiError, type FieldErrors } from '@/api/http'
import BaseSelect, { type SelectOption } from '@/components/BaseSelect.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import EmptyState from '@/components/EmptyState.vue'
import type { AdminPaymentMethod, PaymentChannelType } from '@/types/domain'

const channelOptions: SelectOption[] = [
  { value: 'gcash', label: 'GCash', description: 'Mobile e-wallet transfer' },
  { value: 'maya', label: 'Maya', description: 'Mobile e-wallet transfer' },
  { value: 'bank_transfer', label: 'Bank Transfer', description: 'InstaPay / PESONet bank account' },
]

const methods = ref<AdminPaymentMethod[]>([])
const loading = ref(true)
const busy = ref(false)
const error = ref<string | null>(null)
const fieldErrors = ref<FieldErrors>({})
const successMessage = ref<string | null>(null)

const editingId = ref<number | null>(null)
const name = ref('')
const channelType = ref<PaymentChannelType>('gcash')
const accountName = ref('')
const accountNumber = ref('')
const bankName = ref('')
const instructions = ref('')
const isActive = ref(true)
const sortOrder = ref(0)
const qrFile = ref<File | null>(null)
const removeQrImage = ref(false)
const qrInputRef = ref<HTMLInputElement | null>(null)

const deleteTarget = ref<AdminPaymentMethod | null>(null)

async function loadMethods(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    methods.value = await adminApi.listPaymentMethods()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load payment methods.'
  } finally {
    loading.value = false
  }
}

function resetForm(): void {
  editingId.value = null
  name.value = ''
  channelType.value = 'gcash'
  accountName.value = ''
  accountNumber.value = ''
  bankName.value = ''
  instructions.value = ''
  isActive.value = true
  sortOrder.value = 0
  qrFile.value = null
  removeQrImage.value = false
  if (qrInputRef.value) qrInputRef.value.value = ''
}

function editMethod(item: AdminPaymentMethod): void {
  editingId.value = item.id
  name.value = item.name
  channelType.value = item.channel_type
  accountName.value = item.account_name
  accountNumber.value = item.account_number
  bankName.value = item.bank_name ?? ''
  instructions.value = item.instructions ?? ''
  isActive.value = item.is_active
  sortOrder.value = item.sort_order
  qrFile.value = null
  removeQrImage.value = false
  if (qrInputRef.value) qrInputRef.value.value = ''
}

function onQrSelected(event: Event): void {
  const input = event.target as HTMLInputElement
  qrFile.value = input.files?.[0] ?? null
}

async function saveMethod(): Promise<void> {
  error.value = null
  fieldErrors.value = {}
  successMessage.value = null
  busy.value = true
  try {
    const fd = new FormData()
    fd.append('name', name.value.trim())
    fd.append('channel_type', channelType.value)
    fd.append('account_name', accountName.value.trim())
    fd.append('account_number', accountNumber.value.trim())
    if (bankName.value.trim() !== '') fd.append('bank_name', bankName.value.trim())
    if (instructions.value.trim() !== '') fd.append('instructions', instructions.value.trim())
    fd.append('is_active', isActive.value ? '1' : '0')
    fd.append('sort_order', String(Number(sortOrder.value) || 0))
    if (removeQrImage.value) fd.append('remove_qr_image', '1')
    if (qrFile.value) fd.append('qr_image', qrFile.value)

    if (editingId.value) {
      await adminApi.updatePaymentMethod(editingId.value, fd)
      successMessage.value = 'Payment method updated.'
    } else {
      await adminApi.createPaymentMethod(fd)
      successMessage.value = 'Payment method created.'
    }

    resetForm()
    await loadMethods()
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = err.message
      fieldErrors.value = err.fieldErrors
    } else {
      error.value = 'Unable to save payment method.'
    }
  } finally {
    busy.value = false
  }
}

async function confirmDelete(): Promise<void> {
  if (!deleteTarget.value) return
  busy.value = true
  error.value = null
  successMessage.value = null
  try {
    await adminApi.deletePaymentMethod(deleteTarget.value.id)
    deleteTarget.value = null
    successMessage.value = 'Payment method removed. Past donation records retain their method snapshot.'
    await loadMethods()
  } catch (err) {
    deleteTarget.value = null
    error.value = err instanceof ApiError ? err.message : 'Unable to delete payment method.'
  } finally {
    busy.value = false
  }
}

onMounted(() => {
  void loadMethods()
})
</script>

<template>
  <div class="space-y-6">
    <header>
      <h1 class="font-editorial text-3xl font-semibold text-foreground">
        Payment Methods &amp; QR Assets
      </h1>
      <p class="mt-1 text-sm text-muted-foreground">
        Configure your manual GCash, Maya, and bank transfer details. Only active channels appear on the public Donate page.
      </p>
    </header>

    <div
      v-if="successMessage"
      role="status"
      class="rounded-md border border-status-verified-fg/30 bg-status-verified-bg p-3.5 text-sm font-medium text-status-verified-fg"
    >
      {{ successMessage }}
    </div>

    <FormErrorSummary :summary-message="error" :field-errors="fieldErrors" />

    <!-- Form Card -->
    <section class="glass-surface rounded-2xl p-5">
      <h2 class="font-editorial text-xl font-semibold text-foreground">
        {{ editingId ? 'Edit Payment Method' : 'Add Payment Method' }}
      </h2>

      <form class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="saveMethod">
        <div>
          <label for="pm-name" class="block text-xs font-bold text-foreground">Display Label *</label>
          <input
            id="pm-name"
            v-model.trim="name"
            type="text"
            required
            placeholder="e.g. GCash, Maya, BPI Savings"
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="pm-channel" class="block text-xs font-bold text-foreground">Channel Type *</label>
          <div class="mt-1">
            <BaseSelect
              id="pm-channel"
              :model-value="channelType"
              :options="channelOptions"
              aria-label="Channel type"
              @update:model-value="channelType = $event as PaymentChannelType"
            />
          </div>
        </div>

        <div>
          <label for="pm-acc-name" class="block text-xs font-bold text-foreground">Account Name *</label>
          <input
            id="pm-acc-name"
            v-model.trim="accountName"
            type="text"
            required
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="pm-acc-num" class="block text-xs font-bold text-foreground">Account / Mobile Number *</label>
          <input
            id="pm-acc-num"
            v-model.trim="accountNumber"
            type="text"
            required
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3 font-mono text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div v-if="channelType === 'bank_transfer'">
          <label for="pm-bank" class="block text-xs font-bold text-foreground">Bank Name</label>
          <input
            id="pm-bank"
            v-model.trim="bankName"
            type="text"
            placeholder="e.g. BPI, BDO, UnionBank"
            class="glass-input mt-1 block min-h-11 w-full rounded-xl px-3 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div>
          <label for="pm-qr" class="block text-xs font-bold text-foreground">
            Optional QR Code Image (JPG/PNG/WebP, max 2 MB)
          </label>
          <input
            id="pm-qr"
            ref="qrInputRef"
            type="file"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            class="glass-input mt-1 block w-full rounded-xl p-2 text-xs text-foreground"
            @change="onQrSelected"
          />
          <label v-if="editingId" class="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
            <input v-model="removeQrImage" type="checkbox" class="h-4 w-4 accent-primary" />
            <span>Remove existing QR image</span>
          </label>
        </div>

        <div class="sm:col-span-2">
          <label for="pm-instructions" class="block text-xs font-bold text-foreground">
            Manual Transfer Instructions (Optional)
          </label>
          <textarea
            id="pm-instructions"
            v-model="instructions"
            rows="2"
            placeholder="Helpful guidance for supporters transferring through this channel"
            class="glass-input mt-1 block w-full rounded-xl p-2.5 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
          />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
          <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-foreground">
            <input v-model="isActive" type="checkbox" class="h-5 w-5 rounded border-border-strong accent-primary" />
            <span>Active (visible on public Donate page)</span>
          </label>

          <div class="flex gap-2">
            <button
              v-if="editingId"
              type="button"
              class="glass-pill inline-flex min-h-11 items-center rounded-xl px-4 text-xs font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              @click="resetForm"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="busy"
              class="btn-glass-primary inline-flex min-h-11 items-center rounded-xl px-5 text-xs font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
            >
              {{ editingId ? 'Save Changes' : 'Add Payment Method' }}
            </button>
          </div>
        </div>
      </form>
    </section>

    <!-- Configured Methods List -->
    <EmptyState
      v-if="!loading && methods.length === 0"
      title="No payment methods configured"
      description="Add your GCash, Maya, or bank transfer account above so visitors can view manual transfer instructions."
    />

    <div v-else-if="methods.length > 0" class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <article
        v-for="item in methods"
        :key="item.id"
        class="glass-surface flex flex-col justify-between gap-4 rounded-2xl p-5"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="space-y-1">
            <span
              class="inline-block rounded-full border px-2.5 py-0.5 text-xs font-bold"
              :class="
                item.is_active
                  ? 'border-status-verified-fg/20 bg-status-verified-bg text-status-verified-fg'
                  : 'border-border bg-muted text-muted-foreground'
              "
            >
              {{ item.is_active ? 'Active' : 'Inactive' }}
            </span>
            <h3 class="font-editorial text-xl font-semibold text-foreground">{{ item.name }}</h3>
            <p class="text-sm font-medium text-foreground">{{ item.account_name }}</p>
            <p class="font-mono text-sm text-muted-foreground">{{ item.account_number }}</p>
            <p v-if="item.bank_name" class="text-xs text-muted-foreground">{{ item.bank_name }}</p>
          </div>

          <img
            v-if="item.qr_image_url"
            :src="item.qr_image_url"
            :alt="`${item.name} QR code`"
            class="h-20 w-20 shrink-0 rounded-xl border border-border/80 bg-card object-contain p-1.5"
          />
        </div>

        <div class="flex justify-end gap-2 border-t border-border/70 pt-3">
          <button
            type="button"
            class="glass-pill inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold text-foreground transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="editMethod(item)"
          >
            <PencilSquareIcon class="h-4 w-4" aria-hidden="true" />
            <span>Edit</span>
          </button>
          <button
            type="button"
            class="glass-pill inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold text-destructive transition-all hover:bg-status-rejected-bg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="deleteTarget = item"
          >
            <TrashIcon class="h-4 w-4" aria-hidden="true" />
            <span>Delete</span>
          </button>
        </div>
      </article>
    </div>

    <ConfirmDialog
      :open="deleteTarget !== null"
      title="Delete Payment Method"
      :description="`Remove '${deleteTarget?.name}'? Existing donation submissions preserve their historical method snapshot.`"
      confirm-label="Delete Method"
      variant="destructive"
      :loading="busy"
      @confirm="confirmDelete"
      @cancel="deleteTarget = null"
    />
  </div>
</template>
