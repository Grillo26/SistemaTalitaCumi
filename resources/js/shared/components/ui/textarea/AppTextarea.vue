<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    modelValue?: string
    disabled?: boolean
    error?: boolean
    className?: string
    unstyled?: boolean
  }>(),
  {
    modelValue: '',
    disabled: false,
    error: false,
    className: '',
    unstyled: false,
  },
)

const emit = defineEmits<{ (e: 'update:modelValue', value: string): void }>()

const textareaClass = computed(() => {
  if (props.unstyled) return props.className.trim()
  let base = `w-full rounded-lg border px-4 py-2.5 text-sm shadow-theme-xs focus:outline-hidden ${props.className} `
  if (props.disabled) {
    base += 'bg-gray-100 opacity-50 text-gray-500 border-gray-300 cursor-not-allowed dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700'
  } else if (props.error) {
    base += 'bg-transparent border-gray-300 focus:border-error-300 focus:ring-3 focus:ring-error-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-error-800'
  } else {
    base += 'bg-transparent text-gray-900 dark:text-gray-300 border-gray-300 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800'
  }
  return base
})

function onInput(event: Event) {
  emit('update:modelValue', (event.target as HTMLTextAreaElement).value)
}
</script>

<template>
  <textarea
    :class="textareaClass"
    :value="modelValue"
    :disabled="disabled"
    @input="onInput"
  />
</template>
