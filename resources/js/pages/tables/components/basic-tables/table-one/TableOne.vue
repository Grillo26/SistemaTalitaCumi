<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { tableData } from './data';
import { Order } from './types';
const props = withDefaults(defineProps<{ data?: Order[]; className?: string }>(), {data: () => tableData, className: ''})
const emit = defineEmits<{}>()
const data = computed(() => props.data)
const className = computed(() => props.className)
import TableOneRow from '@/pages/tables/components/basic-tables/table-one/TableOneRow.vue'
</script>

<template>

    <div :class="'overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3 ' + (className)">
      <div class="max-w-full overflow-x-auto">
        <table class="min-w-full">
          <thead class="border-b border-gray-100 dark:border-white/5">
            <tr>
              <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">
                User
              </th>
              <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">
                Project Name
              </th>
              <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">
                Team
              </th>
              <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">
                Status
              </th>
              <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">
                Budget
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            <template v-for="order in data" :key="order.id">
              <TableOneRow :order="order" />
            </template></tbody>
        </table>
      </div>
    </div>
  
</template>
