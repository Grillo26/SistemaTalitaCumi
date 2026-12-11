<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    baseClassName?: string
    className?: string
    variant?: 'default' | 'destructive'
  }>(),
  {
    baseClassName:
      'flex w-full cursor-pointer items-center rounded-lg px-3 py-2.5 text-start text-sm font-medium text-gray-700 transition-colors duration-200 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-gray-300',
    className: '',
    variant: 'default',
  },
)

const emit = defineEmits<{ (e: 'itemClick'): void; (e: 'click'): void }>()

const DESTRUCTIVE =
  'text-red-500 hover:bg-red-50 hover:text-red-600 focus-visible:bg-red-50 focus-visible:text-red-600 dark:text-red-400 dark:hover:bg-red-500/10 dark:hover:text-red-400'

const combinedClasses = computed(() => {
  if (props.variant === 'destructive') {
    const strip = (v: string) =>
      v
        .split(/\s+/)
        .filter((c) => c && !/^(dark:)?(hover:|focus-visible:)?(text|bg)-(gray|white|red|black)/.test(c))
        .join(' ')
    return `${strip(props.baseClassName)} ${strip(props.className)} ${DESTRUCTIVE}`.trim()
  }
  return `${props.baseClassName} ${props.className}`.trim()
})

function handleClick(event: Event) {
  event.preventDefault()
  emit('click')
  emit('itemClick')
}
</script>

<template>
  <button type="button" :class="combinedClasses" @click="handleClick">
    <slot />
  </button>
</template>
