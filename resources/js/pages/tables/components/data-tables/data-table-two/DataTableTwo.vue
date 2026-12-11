<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface OrderRow {
  id: string;
  customer: string;
  product: string;
  price: string;
  status: 'Delivered' | 'Pending' | 'Canceled';
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const orders = ref<OrderRow[]>([
    { id: '#ORD-001', customer: 'Lindsey Curtis', product: 'Wireless Headphones', price: '$120.00', status: 'Delivered' },
    { id: '#ORD-002', customer: 'Kaiya George', product: 'Smart Watch', price: '$250.00', status: 'Pending' },
    { id: '#ORD-003', customer: 'Zain Geidt', product: 'Mechanical Keyboard', price: '$89.00', status: 'Delivered' },
    { id: '#ORD-004', customer: 'Abram Schleifer', product: 'USB-C Hub', price: '$45.00', status: 'Canceled' },
    { id: '#ORD-005', customer: 'Charlotte Anderson', product: 'Monitor Stand', price: '$75.00', status: 'Pending' },
    { id: '#ORD-006', customer: 'Ethan Brown', product: 'Laptop Sleeve', price: '$35.00', status: 'Delivered' },
  ])
const page = ref(1)
function badgeColor(status: OrderRow['status']): 'success' | 'warning' | 'error' {
    const colors: Record<OrderRow['status'], 'success' | 'warning' | 'error'> = {
      Delivered: 'success',
      Pending: 'warning',
      Canceled: 'error',
    };
    return colors[status];
  }
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppPagination from '@/shared/components/ui/pagination/Pagination.vue'
</script>

<template>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="max-w-full overflow-x-auto">
        <table class="w-full min-w-[760px]">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Order ID</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Customer</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Product</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Price</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Status</th>
              <th class="px-6 py-3 text-center text-theme-sm font-medium text-gray-500 dark:text-gray-400">Action</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="order in orders" :key="order.id">
              <tr class="border-b border-gray-100 dark:border-gray-800">
                <td class="px-6 py-4 text-sm font-medium text-gray-800 dark:text-white/90">{{ order.id }}</td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ order.customer }}</td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ order.product }}</td>
                <td class="px-6 py-4 text-sm font-medium text-gray-800 dark:text-white/90">{{ order.price }}</td>
                <td class="px-6 py-4">
                  <app-badge size="sm" :color="badgeColor(order.status)">{{ order.status }}</app-badge>
                </td>
                <td class="px-6 py-4 text-center">
                  <button class="text-gray-500 hover:text-brand-500" type="button" aria-label="Open actions">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                      <circle cx="4" cy="10" r="1.5" /><circle cx="10" cy="10" r="1.5" /><circle cx="16" cy="10" r="1.5" />
                    </svg>
                  </button>
                </td>
              </tr>
            </template></tbody>
        </table>
      </div>

      <app-pagination :currentPage="page" :totalPages="5" variant="icon" @pageChange="page = $event" />
    </div>
  
</template>
