<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    value: unknown
    radioId?: string
    checked?: boolean
    disabled?: boolean
    ariaLabel?: string
  }>(),
  {
    radioId: `app-radio-${Math.random().toString(36).slice(2, 8)}`,
    checked: false,
    disabled: false,
    ariaLabel: '',
  },
)

const emit = defineEmits<{ (e: 'change', value: unknown): void }>()

const circleClasses = computed(() =>
  [
    'relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-full border shadow-theme-xs outline-hidden transition-colors',
    'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400',
    props.checked
      ? 'border-brand-500 bg-brand-500 hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
      : '',
    'peer-focus-visible:ring-3 peer-focus-visible:ring-brand-500/20',
    props.disabled
      ? 'cursor-not-allowed border-gray-200 bg-gray-100/50 opacity-50 shadow-none dark:border-gray-800 dark:bg-gray-800/50'
      : '',
  ]
    .join(' ')
    .trim(),
)
</script>

<template>
  <label class="group/radio inline-flex cursor-pointer items-center" :class="{ 'cursor-not-allowed': disabled }">
    <input
      :id="radioId"
      class="peer sr-only"
      type="radio"
      :checked="checked"
      :disabled="disabled"
      :aria-label="ariaLabel || undefined"
      @change="emit('change', value)"
    />
    <span :class="circleClasses">
      <span v-if="checked" class="block size-2 rounded-full bg-white" />
    </span>
    <slot />
  </label>
</template>
