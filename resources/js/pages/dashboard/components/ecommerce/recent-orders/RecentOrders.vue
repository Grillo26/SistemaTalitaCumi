<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface Product {
  id: number;
  name: string;
  variants: string;
  category: string;
  price: string;
  image: string;
  status: 'Delivered' | 'Pending' | 'Canceled';
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const tableData = ref<Product[]>([
    {
      id: 1,
      name: 'MacBook Pro 13”',
      variants: '2 Variants',
      category: 'Laptop',
      price: '$2399.00',
      status: 'Delivered',
      image: '/images/product/product-01.jpg',
    },
    {
      id: 2,
      name: 'Apple Watch Ultra',
      variants: '1 Variant',
      category: 'Watch',
      price: '$879.00',
      status: 'Pending',
      image: '/images/product/product-02.jpg',
    },
    {
      id: 3,
      name: 'iPhone 15 Pro Max',
      variants: '2 Variants',
      category: 'SmartPhone',
      price: '$1869.00',
      status: 'Delivered',
      image: '/images/product/product-03.jpg',
    },
    {
      id: 4,
      name: 'iPad Pro 3rd Gen',
      variants: '2 Variants',
      category: 'Electronics',
      price: '$1699.00',
      status: 'Canceled',
      image: '/images/product/product-04.jpg',
    },
    {
      id: 5,
      name: 'AirPods Pro 2nd Gen',
      variants: '1 Variant',
      category: 'Accessories',
      price: '$240.00',
      status: 'Delivered',
      image: '/images/product/product-05.jpg',
    },
  ])
function getBadgeColor(status: string): 'success' | 'warning' | 'error' {
    if (status === 'Delivered') return 'success';
    if (status === 'Pending') return 'warning';
    return 'error';
  }
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
</script>

<template>
<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white px-4 pt-4 pb-3 sm:px-6 dark:border-gray-800 dark:bg-white/3">
  <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
        Recent Orders
      </h3>
    </div>

    <div class="flex items-center gap-3">
      <AppButton variant="outline" tag="button">
        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M14.653 5.905a2.57 2.57 0 00-5.141 0m5.141 0a2.57 2.57 0 01-5.141 0m5.141 0h3.055m-8.196 0h-7.22m3.055 8.192a2.57 2.57 0 015.141 0m-5.141 0a2.57 2.57 0 005.141 0m-5.141 0H2.292m8.196 0h7.22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        Filter
      </AppButton>
      <AppButton variant="outline" tag="button">
        See all
      </AppButton>
    </div>
  </div>

  <div class="max-w-full overflow-x-auto">
    <table class="w-full text-start min-w-full">
      <thead class="border-y border-gray-100 dark:border-gray-800">
        <tr>
          <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Products
          </th>
          <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Category
          </th>
          <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Price
          </th>
          <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
            Status
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        <template v-for="product in tableData" :key="product.id">
          <tr>
            <td class="py-3">
              <div class="flex items-center gap-3">
                <div class="h-12.5 w-12.5 overflow-hidden rounded-md">
                  <img class="h-12.5 w-12.5 object-cover" :src="product.image" :alt="product.name" width="50" height="50" />
                </div>
                <div>
                  <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ product.name }}
                  </p>
                  <span class="text-xs text-gray-500 dark:text-gray-400">
                    {{ product.variants }}
                  </span>
                </div>
              </div>
            </td>
            <td class="py-3 text-sm text-gray-500 dark:text-gray-400">
              {{ product.category }}
            </td>
            <td class="py-3 text-sm text-gray-500 dark:text-gray-400">
              {{ product.price }}
            </td>
            <td class="py-3 text-sm text-gray-500 dark:text-gray-400">
              <app-badge size="sm" :color="getBadgeColor(product.status)">
                {{ product.status }}
              </app-badge>
            </td>
          </tr>
        </template></tbody>
    </table>
  </div>
</div>
</template>
