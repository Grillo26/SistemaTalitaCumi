<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; content?: string; isOpen?: boolean }>(), { title: '', content: '', isOpen: false })
const emit = defineEmits<{ (e: 'toggle', value: void): void }>()
const title = computed(() => props.title)
const content = computed(() => props.content)
const isOpen = computed(() => props.isOpen)
const toggle = { emit: (...args: any[]) => (emit as any)('toggle', ...args) }

</script>

<template>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <button :class="['flex w-full cursor-pointer items-center justify-between py-3 ps-6 pe-3 text-start', (isOpen ? 'bg-gray-50 dark:bg-white/[0.03]' : '')]" type="button" @click="toggle.emit()">
        <h4 class="text-lg font-medium text-gray-800 dark:text-white/90">
          {{ title }}
        </h4>
        <span :class="['flex size-12 items-center justify-center rounded-full bg-gray-100 transition-transform duration-200 ease-linear dark:bg-white/[0.03]', (isOpen ? 'text-gray-800 dark:text-white/90' : 'text-gray-500 dark:text-gray-400'), { 'rotate-180': isOpen }]">
          <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </span>
      </button>

      <template v-if="isOpen">
        <div class="px-6 py-7">
          <p class="text-base text-gray-500 dark:text-gray-400">{{ content }}</p>
        </div>
      </template>
    </div>
  
</template>
