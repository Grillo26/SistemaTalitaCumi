<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = withDefaults(
  defineProps<{
    isOpen?: boolean
    className?: string
  }>(),
  { isOpen: false, className: '' },
)

const emit = defineEmits<{ (e: 'close'): void }>()
const rootEl = ref<HTMLElement | null>(null)

const dropdownClasses = computed(() => {
  const base =
    'absolute z-40 mt-2 flex flex-col gap-1 rounded-2xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-[#1E2635]'
  const hasCustomPadding = /\bp-/.test(props.className)
  const padding = hasCustomPadding ? '' : 'p-3'
  const hasCustomMinW = /\bmin-w-/.test(props.className)
  const minW = hasCustomMinW ? '' : 'min-w-65'
  const align =
    props.className.includes('right-') ||
    props.className.includes('left-') ||
    props.className.includes('start-') ||
    props.className.includes('end-')
      ? ''
      : 'ltr:right-0 rtl:left-0'
  return `${base} ${padding} ${minW} ${align} ${props.className}`.replace(/\s+/g, ' ').trim()
})

function onDocumentPointer(event: MouseEvent) {
  if (!props.isOpen) return
  const target = event.target as Node | null
  if (rootEl.value?.contains(target)) return
  if ((target as HTMLElement | null)?.closest?.('.dropdown-toggle')) return
  emit('close')
}

onMounted(() => document.addEventListener('mousedown', onDocumentPointer))
onUnmounted(() => document.removeEventListener('mousedown', onDocumentPointer))
</script>

<template>
  <div v-if="isOpen" ref="rootEl" :class="dropdownClasses">
    <slot />
  </div>
</template>
