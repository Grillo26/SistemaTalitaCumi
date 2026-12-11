<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { TaskFilterButton } from '../../../models/task-filter.model';
const props = withDefaults(defineProps<{ tabs?: TaskFilterButton[]; activeKey?: string }>(), {tabs: () => [], activeKey: ''})
const emit = defineEmits<{ (e: 'tabChange', value: string): void }>()
const tabs = computed(() => props.tabs)
const activeKey = computed(() => props.activeKey)
const tabChange = { emit: (...args: any[]) => (emit as any)('tabChange', ...args) }
function select(key: string): void {
    if (key !== activeKey.value) tabChange.emit(key);
  }

</script>

<template>
<nav class="@container" role="tablist">
  <!--
    Reflujo responsivo por container query (sin scroll): 5 pestañas se reordenan
    5 → 3+2 → 2+2+1 → columna, según el ancho REAL del contenedor.
  -->
  <div class="grid grid-cols-1 gap-x-1 gap-y-0.5 border-b border-gray-100 dark:border-gray-800 @2xs:grid-cols-2 @xs:grid-cols-3 @lg:grid-cols-5">
    <template v-for="t in tabs" :key="t.key">
      <button :class="['group flex flex-col items-center justify-center gap-1 whitespace-nowrap border-b-2 px-2 pb-2.5 pt-1.5 text-center transition-colors focus:outline-none @lg:px-3', (t.key === activeKey ? 'border-brand-500 dark:border-brand-400' : 'border-transparent')]" type="button" role="tab" :aria-selected="t.key === activeKey" @click="select(t.key)">
        <span :class="['text-sm font-medium transition-colors', (t.key === activeKey
            ? 'text-brand-600 dark:text-brand-400'
            : 'text-gray-500 group-hover:text-gray-800 dark:text-gray-400 dark:group-hover:text-gray-200')]">
          {{ t.label }}
        </span>
        <span :class="['inline-flex min-w-[1.5rem] items-center justify-center rounded-md px-1.5 py-0.5 text-xs font-semibold leading-normal transition-colors', (t.key === activeKey
            ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
            : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400')]">
          {{ t.count }}
        </span>
      </button>
    </template></div>
</nav>

</template>
