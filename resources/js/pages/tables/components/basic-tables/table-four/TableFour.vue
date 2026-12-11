<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { Campaign } from './types';
import { featuredCampaignsData } from './data';
const props = withDefaults(defineProps<{ data?: Campaign[]; className?: string }>(), {data: () => featuredCampaignsData, className: ''})
const emit = defineEmits<{}>()
const data = computed(() => props.data)
const className = computed(() => props.className)
const isMenuOpen = ref(false)
import AppButton from '@/shared/components/ui/button/Button.vue'
import TableFourCampaignRow from '@/pages/tables/components/basic-tables/table-four/CampaignRow.vue'
import { vClickOutside } from '@/core/directives/clickOutside'
</script>

<template>

    <div :class="['overflow-hidden rounded-2xl border border-gray-200 bg-white px-5 pt-4 pb-3 sm:px-6 dark:border-gray-800 dark:bg-white/3', (className)]">
      <div class="mb-4 flex justify-between gap-2 sm:items-center">
        <div>
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
            Featured Campaigns
          </h3>
        </div>

        <div class="relative" v-click-outside="{ active: isMenuOpen, handler: () => { isMenuOpen = false } }">
          <AppButton class="dropdown-toggle text-gray-400 hover:text-gray-700 dark:hover:text-gray-300" variant="unstyled" type="button" @click="isMenuOpen = !isMenuOpen" tag="button">
            <svg class="size-6 text-gray-400 hover:text-gray-700 dark:hover:text-gray-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="1" />
              <circle cx="12" cy="5" r="1" />
              <circle cx="12" cy="19" r="1" />
            </svg>
          </AppButton>

          <template v-if="isMenuOpen">
            <div class="absolute end-0 z-50 mt-2 flex min-w-65 flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-lg duration-100 outline-none dark:border-gray-800 dark:bg-[#1E2635]">
              <AppButton class="flex w-full cursor-pointer items-center rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" variant="unstyled" type="button" @click="isMenuOpen = false" tag="button">
                View More
              </AppButton>
              <AppButton class="flex w-full cursor-pointer items-center rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" variant="unstyled" type="button" @click="isMenuOpen = false" tag="button">
                Delete
              </AppButton>
            </div>
          </template>
        </div>
      </div>

      <div class="custom-scrollbar max-w-full overflow-x-auto">
        <div class="min-w-full">
          <table class="w-full text-start min-w-full">
            <!-- Table Header -->
            <thead class="border-y border-gray-100 dark:border-gray-800">
              <tr>
                <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Products
                </th>
                <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Campaign
                </th>
                <th class="py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">
                  Status
                </th>
              </tr>
            </thead>

            <!-- Table Body -->
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
              <template v-for="campaign in data" :key="campaign.id">
                <TableFourCampaignRow :campaign="campaign" />
              </template></tbody>
          </table>
        </div>
      </div>
    </div>
  
</template>
