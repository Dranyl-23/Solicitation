<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline'
import type { FieldErrors } from '@/api/http'

const props = defineProps<{
  summaryMessage: string | null
  fieldErrors?: FieldErrors
  fieldIdMap?: Record<string, string>
  title?: string
}>()

const containerRef = ref<HTMLDivElement | null>(null)

const flattenedErrors = computed(() => {
  const entries: Array<{ key: string; targetId: string | null; message: string }> = []
  if (!props.fieldErrors) return entries

  for (const [key, messages] of Object.entries(props.fieldErrors)) {
    const targetId = props.fieldIdMap?.[key] ?? null
    for (const message of messages) {
      entries.push({ key, targetId, message })
    }
  }

  return entries
})

const hasErrors = computed(
  () => Boolean(props.summaryMessage) || flattenedErrors.value.length > 0,
)

async function focusSummary(): Promise<void> {
  await nextTick()
  containerRef.value?.focus()
}

watch(
  () => [props.summaryMessage, flattenedErrors.value.length],
  ([msg, count]) => {
    if (msg || (typeof count === 'number' && count > 0)) {
      void focusSummary()
    }
  },
)

defineExpose({ focusSummary })
</script>

<template>
  <div
    v-if="hasErrors"
    ref="containerRef"
    role="alert"
    tabindex="-1"
    aria-labelledby="form-error-summary-title"
    class="rounded-xl border border-status-rejected-fg/30 bg-status-rejected-bg/92 p-4 text-status-rejected-fg shadow-xs backdrop-blur-sm focus:ring-2 focus:ring-ring focus:outline-none"
  >
    <div class="flex items-start gap-3">
      <ExclamationTriangleIcon class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
      <div class="min-w-0 flex-1 space-y-2">
        <h2 id="form-error-summary-title" class="text-sm font-bold">
          {{ title || 'Please review the following before submitting' }}
        </h2>
        <p v-if="summaryMessage && flattenedErrors.length === 0" class="text-sm">
          {{ summaryMessage }}
        </p>
        <ul v-if="flattenedErrors.length > 0" class="list-disc space-y-1 pl-5 text-sm">
          <li v-for="(item, idx) in flattenedErrors" :key="`${item.key}-${idx}`">
            <a
              v-if="item.targetId"
              :href="`#${item.targetId}`"
              class="font-medium underline underline-offset-4 hover:opacity-80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
              {{ item.message }}
            </a>
            <span v-else>{{ item.message }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
