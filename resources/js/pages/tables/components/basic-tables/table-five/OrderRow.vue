<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { AnalyticsOrder } from './types';
const categoryMap: Record<string, string> = {
  uiKits: 'UI Kits',
  templates: 'Templates',
  saas: 'SaaS',
};
const props = defineProps<{ order: AnalyticsOrder }>()
const emit = defineEmits<{}>()
const order = computed(() => props.order)
const category = computed(() => {
    return categoryMap[order.value.category] ?? order.value.category;
  })

</script>

<template>

    <td class="py-3 ps-4 text-start text-sm font-medium text-gray-800 sm:ps-6 dark:text-white/90">
      {{ order.name }}
    </td>
    <td class="py-3 text-start text-sm text-gray-500 dark:text-gray-400">
      {{ category }}
    </td>
    <td class="py-3 text-start text-sm text-gray-500 dark:text-gray-400">
      <div class="h-5 w-5">
        <img class="h-5 w-5 rounded-sm object-fill" :src="order.country" :alt="order.name" width="20" height="20" />
      </div>
    </td>
    <td class="py-3 text-start text-sm text-gray-500 dark:text-gray-400">
      {{ order.cr }}
    </td>
    <td class="py-3 pe-4 text-start text-sm font-medium text-green-600 sm:pe-6 dark:text-green-500">
      ${{ order.value }}
    </td>
  
</template>
