<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { Campaign } from './types';
const props = defineProps<{ campaign: Campaign }>()
const emit = defineEmits<{}>()
const campaign = computed(() => props.campaign)

</script>

<template>

    <td class="py-3">
      <div class="flex items-center gap-4.5">
        <div class="size-10 overflow-hidden rounded-full">
          <img class="size-full object-cover" :src="campaign.creator.image" :alt="campaign.creator.name" />
        </div>
        <div>
          <p class="text-sm text-gray-700 dark:text-gray-400">
            {{ campaign.creator.name }}
          </p>
        </div>
      </div>
    </td>
    <td class="py-3">
      <div class="flex w-full items-center gap-5">
        <div class="w-full max-w-8">
          <img class="size-8 object-contain" :src="campaign.campaign.image" alt="brand" />
        </div>
        <div class="truncate">
          <p class="mb-0.5 truncate text-sm font-medium text-gray-700 dark:text-gray-400">
            {{ campaign.campaign.name }}
          </p>
          <span class="text-xs text-gray-500 dark:text-gray-400">
            {{ campaign.campaign.type }}
          </span>
        </div>
      </div>
    </td>
    <td class="py-3">
      <span :class="['inline-flex items-center justify-center rounded-lg px-2 py-0.5 text-xs font-medium', ({
          'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-500': campaign.status.toLowerCase() === 'success',
          'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-orange-400': campaign.status.toLowerCase() === 'pending',
          'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-500': campaign.status.toLowerCase() === 'failed'
        })]">
        {{ campaign.status }}
      </span>
    </td>
  
</template>
