<script setup lang="ts">
import { computed } from 'vue'

interface SelectFieldOption {
  value: string
  label: string
}

const props = withDefaults(
  defineProps<{
    options?: (SelectFieldOption | string)[]
    value?: string
    placeholder?: string
    ariaLabel?: string
    disabled?: boolean
    triggerClass?: string
    className?: string
  }>(),
  {
    options: () => [],
    value: undefined,
    placeholder: 'Select Option',
    ariaLabel: '',
    disabled: false,
    triggerClass: '',
    className: '',
  },
)

const emit = defineEmits<{ (e: 'valueChange', value: string): void }>()

const normalizedOptions = computed(() =>
  props.options.map((o) => (typeof o === 'string' ? { value: o, label: o } : o)),
)

const selectClass = computed(
  () =>
    `w-full min-w-0 cursor-pointer appearance-none rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-10 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-all duration-200 select-none hover:border-gray-400 hover:bg-gray-50/50 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:hover:border-gray-600 dark:hover:bg-gray-800/50 dark:focus:border-brand-500/40 ${props.triggerClass} ${props.className}`,
)

function onChange(event: Event) {
  emit('valueChange', (event.target as HTMLSelectElement).value)
}
</script>

<template>
  <div class="relative block w-full">
    <select
      :value="value ?? ''"
      :disabled="disabled"
      :aria-label="ariaLabel || undefined"
      :class="selectClass"
      @change="onChange"
    >
      <option value="" disabled>{{ placeholder }}</option>
      <option v-for="option in normalizedOptions" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
    <svg
      class="pointer-events-none absolute end-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-500 transition-transform duration-200 dark:text-gray-400"
      width="20"
      height="20"
      viewBox="0 0 20 20"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      aria-hidden="true"
    >
      <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
  </div>
</template>
