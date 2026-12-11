<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ open?: boolean; title?: string; width?: 'normal' | 'wide' }>(), { open: false, title: '', width: 'normal' })
const emit = defineEmits<{ (e: 'openChange', value: boolean): void }>()
const open = computed(() => props.open)
const title = computed(() => props.title)
const width = computed(() => props.width)
const openChange = { emit: (...args: any[]) => (emit as any)('openChange', ...args) }
function close(): void {
    openChange.emit(false);
  }
function onEscape(): void {
    if (open.value) close();
  }
onMounted(() => document.addEventListener('keydown', onEscape as any))
onUnmounted(() => document.removeEventListener('keydown', onEscape as any))

</script>

<template>

    <!-- Overlay -->
    <template v-if="open">
      <div class="fixed inset-0 z-[55] bg-black/20 transition-opacity dark:bg-black/60" @click="close()"></div>
    </template>

    <!-- Drawer -->
    <div :class="['fixed inset-y-0 end-0 z-[60] flex h-dvh flex-col bg-white shadow-theme-xl transition-transform duration-300 ease-in-out dark:bg-gray-800', ([
        width === 'wide' ? 'w-full sm:w-[720px]' : 'w-full sm:w-[420px]',
        open ? 'translate-x-0' : 'ltr:translate-x-full rtl:-translate-x-full',
      ])]" role="dialog" aria-modal="true" :aria-label="title || undefined">
      <!-- Header -->
      <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
          {{ title }}
        </h3>

        <button class="flex size-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800 dark:hover:bg-gray-700 dark:hover:text-white" type="button" aria-label="Close drawer" @click="close()">
          <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>

      <!-- Content -->
      <div class="flex-1 overflow-y-auto p-5">
        <slot />
      </div>
    </div>
  
</template>
