<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ isOpen?: boolean; showCloseButton?: boolean; isFullscreen?: boolean; className?: string }>(), { isOpen: false, showCloseButton: true, isFullscreen: false, className: '' })
const emit = defineEmits<{ (e: 'close', value: void): void }>()
const isOpen = computed(() => props.isOpen)
const showCloseButton = computed(() => props.showCloseButton)
const isFullscreen = computed(() => props.isFullscreen)
const className = computed(() => props.className)
const close = { emit: (...args: any[]) => (emit as any)('close', ...args) }
const contentClasses = computed(() => {
    if (isFullscreen.value) {
      return `relative h-full w-full bg-white dark:bg-gray-900 ${className.value}`.trim();
    }
    return `relative w-full rounded-3xl bg-white dark:bg-gray-900 ${className.value}`.trim();
  })
function onBackdropClick(event: MouseEvent): void {
    if (event.target === event.currentTarget) {
      close.emit();
    }
  }
function onEscape(): void {
    if (isOpen.value) close.emit();
  }
watch(() => [props.isOpen, props.showCloseButton, props.isFullscreen, props.className], () => {
    document.body.style.overflow = isOpen.value ? 'hidden' : 'unset';
  })
onUnmounted(() => {
    document.body.style.overflow = 'unset';
  })
onMounted(() => document.addEventListener('keydown', onEscape as any))
onUnmounted(() => document.removeEventListener('keydown', onEscape as any))

</script>

<template>

    <template v-if="isOpen">
      <div class="fixed inset-0 z-[100000] flex items-center justify-center overflow-y-auto p-4" role="dialog" aria-modal="true" @mousedown="onBackdropClick($event)">
        <template v-if="!isFullscreen">
          <div class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-[32px]"></div>
        </template>

        <div :class="(contentClasses)" @mousedown="$event.stopPropagation()">
          <template v-if="showCloseButton">
            <button class="absolute end-3 top-3 z-[999] flex size-9.5 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-700 sm:end-6 sm:top-6 sm:size-11 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white" type="button" aria-label="Close modal" @click="close.emit()">
              <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z" fill="currentColor" />
              </svg>
            </button>
          </template>
          <slot />
        </div>
      </div>
    </template>
  
</template>
