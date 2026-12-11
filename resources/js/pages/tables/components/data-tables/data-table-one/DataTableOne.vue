<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface Employee {
  id: number;
  name: string;
  image: string;
  position: string;
  location: string;
  age: number;
  date: string;
  salary: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const employees = ref<Employee[]>([
    { id: 1, name: 'Abram Schleifer', image: '/images/user/user-20.jpg', position: 'Sales Assistant', location: 'Edinburgh', age: 57, date: '25 Apr, 2027', salary: '$89,500' },
    { id: 2, name: 'Charlotte Anderson', image: '/images/user/user-21.jpg', position: 'Marketing Manager', location: 'London', age: 42, date: '12 Mar, 2025', salary: '$105,000' },
    { id: 3, name: 'Ethan Brown', image: '/images/user/user-22.jpg', position: 'Software Engineer', location: 'San Francisco', age: 30, date: '01 Jan, 2024', salary: '$120,000' },
    { id: 4, name: 'Sophia Martinez', image: '/images/user/user-23.jpg', position: 'Product Manager', location: 'New York', age: 35, date: '15 Jun, 2026', salary: '$95,000' },
    { id: 5, name: 'James Wilson', image: '/images/user/user-24.jpg', position: 'Data Analyst', location: 'Chicago', age: 28, date: '20 Sep, 2025', salary: '$80,000' },
    { id: 6, name: 'Olivia Johnson', image: '/images/user/user-25.jpg', position: 'UX Designer', location: 'Berlin', age: 31, date: '03 Aug, 2026', salary: '$92,000' },
  ])
const page = ref(1)
const selected = ref(new Set<number>())
const allSelected = computed(() => {
    return selected.value.size === employees.value.length;
  })
function toggle(id: number): void {
    if (selected.value.has(id)) {
      selected.value.delete(id);
    } else {
      selected.value.add(id);
    }
  }
function toggleAll(event: Event): void {
    if ((event.target as HTMLInputElement).checked) {
      employees.value.forEach((employee) => selected.value.add(employee.id));
    } else {
      selected.value.clear();
    }
  }
import AppPagination from '@/shared/components/ui/pagination/Pagination.vue'
</script>

<template>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="max-w-full overflow-x-auto">
        <table class="w-full min-w-[900px]">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="px-6 py-3 text-start">
                <input class="size-5 cursor-pointer rounded border-gray-300 accent-brand-500 dark:border-gray-700" type="checkbox" :checked="allSelected" @change="toggleAll($event)" />
              </th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">User</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Position</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Location</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Age</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Date</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Salary</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="employee in employees" :key="employee.id">
              <tr class="border-b border-gray-100 dark:border-gray-800">
                <td class="px-6 py-4">
                  <input class="size-5 cursor-pointer rounded border-gray-300 accent-brand-500 dark:border-gray-700" type="checkbox" :checked="selected.has(employee.id)" @change="toggle(employee.id)" />
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <img class="size-10 rounded-full object-cover" :src="employee.image" :alt="employee.name" />
                    <span class="text-sm font-medium text-gray-800 dark:text-white/90">{{ employee.name }}</span>
                  </div>
                </td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ employee.position }}</td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ employee.location }}</td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ employee.age }}</td>
                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-400">{{ employee.date }}</td>
                <td class="px-6 py-4 text-sm font-medium text-gray-800 dark:text-white/90">{{ employee.salary }}</td>
              </tr>
            </template></tbody>
        </table>
      </div>

      <app-pagination :currentPage="page" :totalPages="5" variant="icon" @pageChange="page = $event" />
    </div>
  
</template>
