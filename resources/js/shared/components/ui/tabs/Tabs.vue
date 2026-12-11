<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type TabsVariant = 'default' | 'underline' | 'vertical';
interface TabItem {
  value: string;
  label: string;
  badge?: string | number;
  /** Optional inline SVG markup. */
  icon?: string;
}
const props = withDefaults(defineProps<{ tabs?: TabItem[]; activeValue?: string; variant?: TabsVariant }>(), {tabs: () => [], activeValue: '', variant: 'default'})
const emit = defineEmits<{ (e: 'tabChange', value: string): void }>()
const tabs = computed(() => props.tabs)
const activeValue = computed(() => props.activeValue)
const variant = computed(() => props.variant)
const tabChange = { emit: (...args: any[]) => (emit as any)('tabChange', ...args) }
function select(value: string): void {
    if (value !== activeValue.value) {
      tabChange.emit(value);
    }
  }

</script>

<template>

    <template v-if="variant === 'underline'">
        <nav class="flex overflow-x-auto border-b border-gray-200 dark:border-gray-800" role="tablist">
          <template v-for="tab in tabs" :key="tab.value">
            <button :class="['inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-2.5 py-2 text-sm font-medium transition-colors duration-200', (
                tab.value === activeValue
                  ? 'border-brand-500 text-brand-500 dark:border-brand-400 dark:text-brand-400'
                  : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'
              )]" type="button" role="tab" :aria-selected="tab.value === activeValue" @click="select(tab.value)">
              <template v-if="tab.icon">
                <span class="inline-flex size-5 items-center justify-center [&>svg]:size-5" v-html="tab.icon" aria-hidden="true"></span>
              </template>
              {{ tab.label }}
              <template v-if="tab.badge !== undefined">
                <span class="inline-flex items-center justify-center rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                  {{ tab.badge }}
                </span>
              </template>
            </button>
          </template></nav>
      </template><template v-else-if="variant === 'vertical'">
        <nav class="flex w-full flex-row gap-2 overflow-x-auto pb-2 sm:w-[200px] sm:flex-col sm:space-y-2 sm:pb-0" role="tablist">
          <template v-for="tab in tabs" :key="tab.value">
            <button :class="['inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-200 sm:p-3', (
                tab.value === activeValue
                  ? 'bg-brand-50 text-brand-500 dark:bg-brand-400/20 dark:text-brand-400'
                  : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'
              )]" type="button" role="tab" :aria-selected="tab.value === activeValue" @click="select(tab.value)">
              <template v-if="tab.icon">
                <span class="inline-flex size-5 items-center justify-center [&>svg]:size-5" v-html="tab.icon" aria-hidden="true"></span>
              </template>
              {{ tab.label }}
            </button>
          </template></nav>
      </template><template v-else>
        <nav class="flex overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-900" role="tablist">
          <template v-for="tab in tabs" :key="tab.value">
            <button :class="['inline-flex items-center gap-2 whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition-colors duration-200', (
                tab.value === activeValue
                  ? 'bg-white text-gray-900 shadow-theme-xs dark:bg-white/[0.03] dark:text-white'
                  : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'
              )]" type="button" role="tab" :aria-selected="tab.value === activeValue" @click="select(tab.value)">
              <template v-if="tab.icon">
                <span class="inline-flex size-5 items-center justify-center [&>svg]:size-5" v-html="tab.icon" aria-hidden="true"></span>
              </template>
              {{ tab.label }}
              <template v-if="tab.badge !== undefined">
                <span class="inline-flex items-center justify-center rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                  {{ tab.badge }}
                </span>
              </template>
            </button>
          </template></nav>
      </template>
  
</template>
