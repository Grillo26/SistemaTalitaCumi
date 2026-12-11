<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type TabOption = 'optionOne' | 'optionTwo' | 'optionThree';
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const selected = ref<TabOption>('optionOne')
function setSelected(option: TabOption): void {
    selected.value = option;
  }
function getButtonClass(option: TabOption): string {
    return selected.value === option
      ? 'shadow-theme-xs text-gray-900 dark:text-white bg-white dark:bg-gray-800'
      : 'text-gray-500 dark:text-gray-400';
  }

</script>

<template>
<div class="flex items-center gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900" role="tablist" aria-label="Chart time range">
  <button :class="['w-full rounded-md px-3 py-2 font-medium text-theme-sm hover:text-gray-900 dark:hover:text-white', (getButtonClass('optionOne'))]" type="button" role="tab" :aria-selected="selected === 'optionOne'" @click="setSelected('optionOne')">
    Monthly
  </button>

  <button :class="['w-full rounded-md px-3 py-2 font-medium text-theme-sm hover:text-gray-900 dark:hover:text-white', (getButtonClass('optionTwo'))]" type="button" role="tab" :aria-selected="selected === 'optionTwo'" @click="setSelected('optionTwo')">
    Quarterly
  </button>

  <button :class="['w-full rounded-md px-3 py-2 font-medium text-theme-sm hover:text-gray-900 dark:hover:text-white', (getButtonClass('optionThree'))]" type="button" role="tab" :aria-selected="selected === 'optionThree'" @click="setSelected('optionThree')">
    Annually
  </button>
</div>

</template>
