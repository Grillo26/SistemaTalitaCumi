<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { defaultInvoiceData } from './data';
import { InvoiceItem } from './types';
const props = withDefaults(defineProps<{ items?: InvoiceItem[] }>(), { items: () => defaultInvoiceData.items })
const emit = defineEmits<{}>()
const items = computed(() => props.items)

</script>

<template>

    <table class="min-w-full">
      <thead>
        <tr class="border-b border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900/50">
          <th class="h-11 px-5 py-2 text-start text-sm font-medium text-gray-700 dark:text-gray-300">
            S.No.
          </th>
          <th class="h-11 px-5 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Products
          </th>
          <th class="h-11 px-5 py-2 text-center text-sm font-medium text-gray-700 dark:text-gray-300">
            Quantity
          </th>
          <th class="h-11 px-5 py-2 text-center text-sm font-medium text-gray-700 dark:text-gray-300">
            Unit Cost
          </th>
          <th class="h-11 px-5 py-2 text-center text-sm font-medium text-gray-700 dark:text-gray-300">
            Discount
          </th>
          <th class="h-11 px-5 py-2 text-end text-sm font-medium text-gray-700 dark:text-gray-300">
            Total
          </th>
        </tr>
      </thead>
      <tbody>
        <template v-for="(item, index) in items" :key="item.id">
          <tr :class="['border-gray-100 dark:border-gray-800', { 'border-b': !(index === items.length - 1) }]">
            <td class="h-13.5 px-5 py-3 text-start text-sm font-normal text-gray-500 dark:text-gray-400">
              {{ item.id }}
            </td>
            <td class="h-13.5 px-5 py-3 text-start text-sm font-medium text-gray-800 dark:text-white/90">
              {{ item.product }}
            </td>
            <td class="h-13.5 px-5 py-3 text-center text-sm font-normal text-gray-500 dark:text-gray-400">
              {{ item.quantity }}
            </td>
            <td class="h-13.5 px-5 py-3 text-center text-sm font-normal text-gray-500 dark:text-gray-400">
              ${{ item.unitCost.toLocaleString() }}
            </td>
            <td class="h-13.5 px-5 py-3 text-center text-sm font-normal text-gray-500 dark:text-gray-400">
              {{ item.discount }}%
            </td>
            <td class="h-13.5 px-5 py-3 text-end text-sm font-normal text-gray-500 dark:text-gray-400">
              ${{ item.total.toLocaleString() }}
            </td>
          </tr>
        </template></tbody>
    </table>
  
</template>
