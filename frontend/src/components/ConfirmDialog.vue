<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import { XMarkIcon } from '@heroicons/vue/24/outline'

const props = withDefaults(
  defineProps<{
    open: boolean
    title: string
    description: string
    confirmLabel?: string
    cancelLabel?: string
    variant?: 'primary' | 'destructive'
    loading?: boolean
  }>(),
  {
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    variant: 'primary',
    loading: false,
  },
)

const emit = defineEmits<{
  confirm: []
  cancel: []
}>()

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && props.open && !props.loading) {
    emit('cancel')
  }
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="confirm-dialog-title"
      aria-describedby="confirm-dialog-description"
    >
      <div
        class="glass-scrim fixed inset-0"
        aria-hidden="true"
        @click="!loading && emit('cancel')"
      />

      <div class="glass-elevated relative z-10 w-full max-w-md rounded-3xl p-6">
        <div class="flex items-start justify-between gap-3">
          <h2 id="confirm-dialog-title" class="font-editorial text-2xl font-semibold text-foreground">
            {{ title }}
          </h2>
          <button
            type="button"
            :disabled="loading"
            aria-label="Close confirmation dialog"
            class="glass-pill inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
            @click="emit('cancel')"
          >
            <XMarkIcon class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <p id="confirm-dialog-description" class="mt-2 text-sm leading-relaxed text-muted-foreground">
          {{ description }}
        </p>

        <slot />

        <div class="mt-6 flex flex-wrap justify-end gap-3">
          <button
            type="button"
            :disabled="loading"
            class="glass-pill inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
            @click="emit('cancel')"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            :disabled="loading"
            :aria-busy="loading"
            class="inline-flex min-h-11 items-center rounded-xl px-4.5 text-sm font-bold transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
            :class="
              variant === 'destructive'
                ? 'bg-destructive text-on-destructive shadow-sm hover:opacity-90'
                : 'btn-glass-primary'
            "
            @click="emit('confirm')"
          >
            {{ loading ? 'Processing…' : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
