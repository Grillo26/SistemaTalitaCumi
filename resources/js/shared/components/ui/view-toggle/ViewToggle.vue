<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ViewMode = 'grid' | 'list';
const props = withDefaults(defineProps<{ value: ViewMode; ariaLabel?: string; gridLabel?: string; listLabel?: string }>(), { ariaLabel: 'Toggle view', gridLabel: 'Grid view', listLabel: 'List view' })
const emit = defineEmits<{ (e: 'change', value: ViewMode): void }>()
const value = computed(() => props.value)
const ariaLabel = computed(() => props.ariaLabel)
const gridLabel = computed(() => props.gridLabel)
const listLabel = computed(() => props.listLabel)
const change = { emit: (mode: ViewMode) => emit('change', mode) }
function select(mode: ViewMode): void {
    if (value.value === mode) return;
    change.emit(mode);
  }
function btnClass(mode: ViewMode): string {
    const base =
      'flex h-8 w-8 items-center justify-center rounded-md text-sm ' +
      'transition-all duration-150 focus:outline-none focus-visible:ring-2 ' +
      'focus-visible:ring-brand-500 focus-visible:ring-offset-1';
    const active = 'bg-brand-500 shadow-sm';
    const inactive = 'hover:bg-gray-100 dark:hover:bg-gray-800';
    return `${base} ${value.value === mode ? active : inactive}`;
  }
function iconClass(mode: ViewMode): string {
    return value.value === mode
      ? 'text-white'
      : 'text-gray-400 dark:text-gray-400';
  }

</script>

<template>

    <div class="inline-flex items-center rounded-lg border border-gray-200 bg-white p-1
             shadow-theme-xs dark:border-gray-700 dark:bg-gray-900" role="group" :aria-label="ariaLabel">
      <!-- Grid view -->
      <button type="button" :aria-pressed="value === 'grid'" :title="gridLabel" :aria-label="gridLabel" :class="btnClass('grid')" @click="select('grid')">
        <svg :class="['size-4', (iconClass('grid'))]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path d="M3 3h5.5v5.5H3V3Zm8.5 0H17v5.5h-5.5V3ZM3 11.5h5.5V17H3v-5.5Zm8.5 0H17V17h-5.5v-5.5Z" />
        </svg>
      </button>

      <!-- List view -->
      <button type="button" :aria-pressed="value === 'list'" :title="listLabel" :aria-label="listLabel" :class="btnClass('list')" @click="select('list')">
        <svg :class="['size-4', (iconClass('list'))]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
          <path d="M3 4h14v2H3V4Zm0 5h14v2H3V9Zm0 5h14v2H3v-2Z" />
        </svg>
      </button>
    </div>
  
</template>
