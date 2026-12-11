<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    modelValue?: string | number
    disabled?: boolean
    error?: boolean
    success?: boolean
    className?: string
    unstyled?: boolean
  }>(),
  {
    modelValue: '',
    disabled: false,
    error: false,
    success: false,
    className: '',
    unstyled: false,
  },
)

const emit = defineEmits<{ (e: 'update:modelValue', value: string | number): void }>()

const inputClass = computed(() => {
  if (props.unstyled) return props.className.trim()
  let classes = `h-11 w-full rounded-lg border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 ${props.className}`

  if (props.disabled) {
    classes += ' text-gray-500 border-gray-300 opacity-40 bg-gray-100 cursor-not-allowed dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700'
  } else if (props.error) {
    classes += ' border-error-500 focus:border-error-300 focus:ring-error-500/20 dark:text-error-400 dark:border-error-500 dark:focus:border-error-800'
  } else if (props.success) {
    classes += ' border-success-500 focus:border-success-300 focus:ring-success-500/20 dark:text-success-400 dark:border-success-500 dark:focus:border-success-800'
  } else {
    classes += ' bg-transparent text-gray-800 border-gray-300 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:text-white/90 dark:focus:border-brand-800'
  }
  return classes
})

function onInput(event: Event) {
  emit('update:modelValue', (event.target as HTMLInputElement).value)
}
</script>

<template>
  <input
    :class="inputClass"
    :value="modelValue"
    :disabled="disabled"
    @input="onInput"
  />
</template>
