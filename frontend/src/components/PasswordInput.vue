<script setup lang="ts">
import { ref } from 'vue'
import { EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline'

withDefaults(
  defineProps<{
    modelValue: string
    id: string
    required?: boolean
    minlength?: number | string
    autocomplete?: string
    placeholder?: string
    disabled?: boolean
    inputClass?: string
  }>(),
  {
    required: false,
    minlength: undefined,
    autocomplete: undefined,
    placeholder: undefined,
    disabled: false,
    inputClass: 'min-h-11 text-sm',
  },
)

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const visible = ref(false)

function handleInput(event: Event): void {
  const target = event.target as HTMLInputElement
  emit('update:modelValue', target.value)
}
</script>

<template>
  <div class="relative">
    <input
      :id="id"
      :value="modelValue"
      :type="visible ? 'text' : 'password'"
      :required="required"
      :minlength="minlength"
      :autocomplete="autocomplete"
      :placeholder="placeholder"
      :disabled="disabled"
      class="glass-input block w-full rounded-xl pr-12 pl-3.5 text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
      :class="inputClass"
      @input="handleInput"
    />
    <button
      type="button"
      :disabled="disabled"
      :aria-label="visible ? 'Hide password' : 'Show password'"
      :aria-pressed="visible"
      class="absolute top-1/2 right-1.5 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-surface-subtle hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
      @click="visible = !visible"
    >
      <EyeSlashIcon v-if="visible" class="h-5 w-5" aria-hidden="true" />
      <EyeIcon v-else class="h-5 w-5" aria-hidden="true" />
    </button>
  </div>
</template>
