<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface CategoryItem {
  name: string;
  color: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const categories = ref<CategoryItem[]>([
    { name: 'Activity', color: 'bg-[#7592FF]' },
    { name: 'Online Purchases', color: 'bg-[#7CD4FD]' },
    { name: 'Groceries', color: 'bg-[#BDB4FE]' },
    { name: 'Digital Goods', color: 'bg-[#FE9EFE]' },
    { name: 'Stationery', color: 'bg-[#6FEAA6]' },
    { name: 'Others', color: 'bg-[#D0D5DD] dark:bg-gray-700' },
  ])

</script>

<template>
<div class="max-w-full overflow-x-auto custom-scrollbar">
  <div class="flex min-w-[420px] flex-col gap-5 xl:min-w-full">
    <!-- Progress Bar Row -->
    <div class="flex w-full items-center gap-0.5">
      <div class="h-8 min-w-px flex-1 rounded bg-[#7592FF]"></div>
      <div class="h-8 w-[42px] shrink-0 rounded bg-[#7CD4FD]"></div>
      <div class="h-8 w-[26px] shrink-0 rounded bg-[#BDB4FE]"></div>
      <div class="h-8 w-10 shrink-0 rounded bg-[#FE9EFE]"></div>
      <div class="h-8 w-[13px] shrink-0 rounded bg-[#6FEAA6]"></div>
      <div class="h-8 w-[52px] shrink-0 rounded bg-[#D0D5DD] dark:bg-gray-700"></div>
    </div>

    <!-- Spending Categories Grid -->
    <div class="grid grid-cols-2 gap-x-3 gap-y-3">
      <template v-for="category in categories" :key="category.name">
        <div class="flex items-center gap-2">
          <span :class="('size-2.5 shrink-0 rounded-full ' + category.color)"></span>
          <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
            {{ category.name }}
          </span>
        </div>
      </template></div>
  </div>
</div>

</template>
