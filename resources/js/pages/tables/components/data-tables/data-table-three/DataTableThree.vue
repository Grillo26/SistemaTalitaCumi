<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface Campaign {
  name: string;
  status: 'Active' | 'Paused' | 'Completed';
  progress: number;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const campaigns = ref<Campaign[]>([
    { name: 'Summer Sale', status: 'Active', progress: 72 },
    { name: 'Newsletter Launch', status: 'Completed', progress: 100 },
    { name: 'Product Launch', status: 'Active', progress: 45 },
    { name: 'Black Friday', status: 'Paused', progress: 28 },
    { name: 'Holiday Promo', status: 'Active', progress: 61 },
    { name: 'Spring Campaign', status: 'Completed', progress: 100 },
  ])
const page = ref(1)
function badgeColor(status: Campaign['status']): 'success' | 'warning' | 'info' {
    const colors: Record<Campaign['status'], 'success' | 'warning' | 'info'> = {
      Active: 'success',
      Paused: 'warning',
      Completed: 'info',
    };
    return colors[status];
  }
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppProgressBar from '@/shared/components/ui/progress-bar/ProgressBar.vue'
import AppPagination from '@/shared/components/ui/pagination/Pagination.vue'
</script>

<template>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="max-w-full overflow-x-auto">
        <table class="w-full min-w-[680px]">
          <thead>
            <tr class="border-b border-gray-200 dark:border-gray-800">
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Campaign</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Status</th>
              <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Progress</th>
              <th class="px-6 py-3 text-center text-theme-sm font-medium text-gray-500 dark:text-gray-400">Action</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="campaign in campaigns" :key="campaign.name">
              <tr class="border-b border-gray-100 dark:border-gray-800">
                <td class="px-6 py-4 text-sm font-medium text-gray-800 dark:text-white/90">{{ campaign.name }}</td>
                <td class="px-6 py-4">
                  <app-badge size="sm" :color="badgeColor(campaign.status)">{{ campaign.status }}</app-badge>
                </td>
                <td class="w-[260px] px-6 py-4">
                  <app-progress-bar :progress="campaign.progress" size="sm" label="outside" />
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
