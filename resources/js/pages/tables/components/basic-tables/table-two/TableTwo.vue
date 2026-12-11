<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { recentOrdersData } from './data';
import { CrmOrder, DealStatus } from './types';
const props = withDefaults(defineProps<{ data?: CrmOrder[]; className?: string }>(), {data: () => recentOrdersData, className: ''})
const emit = defineEmits<{}>()
const data = computed(() => props.data)
const className = computed(() => props.className)
const orders = ref<CrmOrder[]>([...data.value])
const searchQuery = ref('')
const statusFilter = ref<DealStatus | 'all'>('all')
const selectedRows = ref(new Set<string>(['1']))
const filteredOrders = computed(() => {
    return orders.value.filter((order) => {
      const matchesStatus =
        statusFilter.value === 'all' || order.status === statusFilter.value;
      const query = searchQuery.value.trim().toLowerCase();
      const matchesQuery =
        !query ||
        order.dealId.toLowerCase().includes(query) ||
        order.user.name.toLowerCase().includes(query) ||
        order.user.email.toLowerCase().includes(query) ||
        order.productName.toLowerCase().includes(query);
      return matchesStatus && matchesQuery;
    });
  })
const isAllSelected = computed(() => {
    const list = filteredOrders.value;
    return list.length > 0 && list.every((item) => selectedRows.value.has(item.id));
  })
function toggleSelectAll() {
    const list = filteredOrders.value;
    if (isAllSelected.value) {
      list.forEach((item) => selectedRows.value.delete(item.id));
    } else {
      list.forEach((item) => selectedRows.value.add(item.id));
    }
  }
function isRowSelected(id: string): boolean {
    return selectedRows.value.has(id);
  }
function toggleRowSelect(id: string) {
    if (selectedRows.value.has(id)) {
      selectedRows.value.delete(id);
    } else {
      selectedRows.value.add(id);
    }
  }
function deleteOrder(id: string) {
    orders.value = orders.value.filter((o) => o.id !== id);
    selectedRows.value.delete(id);
  }
function onSearchChange(query: string) {
    searchQuery.value = query;
  }
function onStatusFilterChange(filter: DealStatus | 'all') {
    statusFilter.value = filter;
  }
onMounted(() => {
    orders.value = [...data.value];
  })
import AppTableTwoCardHeader from '@/pages/tables/components/basic-tables/table-two/CardHeader.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import TableTwoOrderRow from '@/pages/tables/components/basic-tables/table-two/OrderRow.vue'
</script>

<template>

    <div :class="'w-full max-w-full min-w-0 gap-0 overflow-hidden rounded-2xl border border-gray-200 bg-white p-0 sm:p-0 dark:border-gray-800 dark:bg-white/3 ' + (className)">
      <!-- Table Header Controls -->
      <app-table-two-card-header :searchQuery="searchQuery" :statusFilter="statusFilter" @searchChange="onSearchChange($event)" @statusFilterChange="onStatusFilterChange($event)" />

      <!-- Table Content -->
      <div class="max-w-full overflow-x-auto">
        <div class="min-w-175 2xl:min-w-202">
          <table class="min-w-full">
            <thead class="border-y border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
              <tr>
                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  <div class="flex items-center gap-3">
                    <AppButton :class="['peer relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-md border shadow-theme-xs outline-hidden transition-colors', (
                        isAllSelected
                          ? 'border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
                          : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400'
                      )]" variant="unstyled" type="button" aria-label="Select all orders" @click="toggleSelectAll()" tag="button">
                      <template v-if="isAllSelected">
                        <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M20 6L9 17l-5-5" />
                        </svg>
                      </template>
                    </AppButton>
                    <span>Deal ID</span>
                  </div>
                </th>

                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Customer
                </th>

                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Product/Service
                </th>

                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Deal Value
                </th>

                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Close Date
                </th>

                <th class="px-6 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Status
                </th>

                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400">
                  Action
                </th>
              </tr>
            </thead>

            <tbody class="min-h-96 divide-y divide-gray-100 dark:divide-gray-800">
              <template v-if="filteredOrders.length > 0">
                <template v-for="order in filteredOrders" :key="order.id">
                  <TableTwoOrderRow :order="order" :isSelected="isRowSelected(order.id)" @select="toggleRowSelect($event)" @delete="deleteOrder($event)" />
                </template></template><template v-else>
                <tr>
                  <td class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400" colspan="7">
                    <div class="flex flex-col items-center justify-center">
                      <div class="mb-3 flex size-12 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
                        <svg class="size-6 text-gray-800 dark:text-white/90" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path d="M12 21.072V11.029m0 0c-.23 0-.46-.053-.67-.159m.67.159c.23 0 .46-.053.671-.159m0 0a1.5 1.5 0 01-1.341 0m1.341 0l7.55-3.774M11.33 10.87L3.78 7.096m16.441 0a1.499 1.499 0 00-.592-.533L12.67 3.084a1.5 1.5 0 00-1.341 0L4.372 6.563c-.247.123-.45.309-.592.533m16.441 0a1.5 1.5 0 01.237.808v8.19a1.5 1.5 0 01-.83 1.341l-6.957 3.479a1.5 1.5 0 01-1.341 0l-6.958-3.479a1.5 1.5 0 01-.829-1.342V7.904c0-.292.085-.571.237-.808" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                      </div>
                      <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">
                        No orders found
                      </h4>
                      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Try adjusting your search or filter to find what you're looking for.
                      </p>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  
</template>
