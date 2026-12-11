<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ currentPage?: number; totalPages?: number; className?: string }>(), { currentPage: 1, totalPages: 10, className: '' })
const emit = defineEmits<{ (e: 'pageChange', value: number): void }>()
const currentPage = computed(() => props.currentPage)
const totalPages = computed(() => props.totalPages)
const className = computed(() => props.className)
const pageChange = { emit: (...args: any[]) => (emit as any)('pageChange', ...args) }
const pages = computed(() => {
    if (totalPages.value <= 7) {
      return Array.from({ length: totalPages.value }, (_, i) => i + 1);
    }

    if (currentPage.value <= 4) {
      return [1, 2, 3, 4, 5, 'ellipsis-end', totalPages.value];
    }

    if (currentPage.value >= totalPages.value - 3) {
      return [
        1,
        'ellipsis-start',
        totalPages.value - 4,
        totalPages.value - 3,
        totalPages.value - 2,
        totalPages.value - 1,
        totalPages.value,
      ];
    }

    return [
      1,
      'ellipsis-start',
      currentPage.value - 1,
      currentPage.value,
      currentPage.value + 1,
      'ellipsis-end',
      totalPages.value,
    ];
  })
function toNumber(val: number | string): number {
    return Number(val);
  }
function onPageChange(page: number) {
    if (page >= 1 && page <= totalPages.value) {
      pageChange.emit(page);
    }
  }
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>

    <div :class="'border-t-0 px-5 py-4 sm:px-6 ' + (className)">
      <!-- Mobile Pagination (< sm) -->
      <div class="flex w-full items-center justify-between sm:hidden">
        <span class="text-sm font-medium text-gray-700 dark:text-gray-400">
          {{ currentPage }}/{{ totalPages }}
        </span>

        <div class="flex items-center gap-2">
          <AppButton class="flex size-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5" variant="unstyled" type="button" :disabled="currentPage <= 1" aria-label="Previous page" @click="onPageChange(currentPage - 1)" tag="button">
            <svg class="size-4 rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12.5 15L7.5 10L12.5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </AppButton>
          <AppButton class="flex size-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5" variant="unstyled" type="button" :disabled="currentPage >= totalPages" aria-label="Next page" @click="onPageChange(currentPage + 1)" tag="button">
            <svg class="size-4 rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M7.5 15L12.5 10L7.5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </AppButton>
        </div>
      </div>

      <!-- Desktop Pagination (>= sm) -->
      <div class="hidden sm:flex sm:items-center sm:justify-start">
        <nav class="flex items-center gap-1.5" aria-label="Pagination">
          <AppButton class="flex size-9 cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5" variant="unstyled" type="button" :disabled="currentPage <= 1" aria-label="Previous page" @click="onPageChange(currentPage - 1)" tag="button">
            <svg class="size-4 rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12.5 15L7.5 10L12.5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </AppButton>

          <template v-for="(item, index) in pages" :key="index">
            <template v-if="item === 'ellipsis-start' || item === 'ellipsis-end'">
              <span class="flex size-9 items-center justify-center text-sm text-gray-500 dark:text-gray-400">
                ...
              </span>
            </template><template v-else>
              <AppButton :class="['flex size-9 cursor-pointer items-center justify-center rounded-lg border text-sm font-medium transition', (
                  currentPage === item
                    ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs dark:border-brand-500 dark:bg-brand-500'
                    : 'border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5'
                )]" variant="unstyled" type="button" @click="onPageChange(toNumber(item))" tag="button">
                {{ item }}
              </AppButton>
            </template>
          </template><AppButton class="flex size-9 cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5" variant="unstyled" type="button" :disabled="currentPage >= totalPages" aria-label="Next page" @click="onPageChange(currentPage + 1)" tag="button">
            <svg class="size-4 rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M7.5 15L12.5 10L7.5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </AppButton>
        </nav>
      </div>
    </div>
  
</template>
