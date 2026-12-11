<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { TaskFilterButton } from '../../../models/task-filter.model';
const props = defineProps<{ selectedKey?: string }>()
const emit = defineEmits<{ (e: 'selectionChange', value: string): void }>()
const selectedKey = computed(() => props.selectedKey)
const selectionChange = { emit: (...args: any[]) => (emit as any)('selectionChange', ...args) }
const _buttons = ref<TaskFilterButton[]>([])
const buttons = computed(() => {
    return _buttons.value;
  })
function selectButton(key: string): void {
    selectionChange.emit(key);
  }
function isSelected(key: string): boolean {
    return selectedKey.value === key;
  }

</script>

<template>
<div class="flex flex-nowrap items-center gap-x-1 gap-y-2 overflow-x-auto rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
  <template v-for="btn in buttons" :key="btn.key">
    <button :class="['group inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md px-4 py-2 text-sm font-medium transition-colors hover:text-gray-900 xl:justify-start dark:hover:text-white', ({
        'text-gray-900 dark:text-white bg-white dark:bg-gray-800': isSelected(btn.key),
        'text-gray-500 dark:text-gray-400 bg-transparent': !isSelected(btn.key)
      })]" type="button" @click="selectButton(btn.key)">
      {{ btn.label }}
      <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal transition-colors', ({
          'text-brand-500 bg-brand-50 dark:text-brand-400 dark:bg-brand-500/15 group-hover:bg-brand-50 group-hover:text-brand-500 dark:group-hover:bg-brand-500/15 dark:group-hover:text-brand-400':
            isSelected(btn.key),
          'bg-white dark:bg-white/[0.03] text-gray-700 dark:text-gray-400':
            !isSelected(btn.key)
        })]">
        {{ btn.count }}
      </span>
    </button>
  </template></div>

</template>
