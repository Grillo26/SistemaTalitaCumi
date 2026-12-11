<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { Order } from './types';
const props = defineProps<{ order: Order }>()
const emit = defineEmits<{}>()
const order = computed(() => props.order)

</script>

<template>

    <td class="px-5 py-4 text-start sm:px-6">
      <div class="flex items-center gap-3">
        <div class="size-10 overflow-hidden rounded-full">
          <img class="size-full object-cover" :src="order.user.image" :alt="order.user.name" />
        </div>
        <div>
          <span class="block text-sm font-medium text-gray-800 dark:text-white/90">
            {{ order.user.name }}
          </span>
          <span class="block text-xs text-gray-500 dark:text-gray-400">
            {{ order.user.role }}
          </span>
        </div>
      </div>
    </td>
    <td class="px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400">
      {{ order.projectName }}
    </td>
    <td class="px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400">
      <div class="flex -space-x-2">
        <template v-for="(image, index) in order.team.images" :key="index">
          <div class="relative flex size-6 shrink-0 rounded-full ring-2 ring-white select-none dark:ring-gray-800">
            <img class="aspect-square size-full rounded-full object-cover" :src="image" :alt="'Team member ' + (index + 1)" />
          </div>
        </template></div>
    </td>
    <td class="px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400">
      <span :class="['inline-flex items-center justify-center rounded-lg px-2 py-0.5 text-xs font-medium', ({
          'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-500': order.status === 'Active',
          'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-orange-400': order.status === 'Pending',
          'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-500': order.status === 'Cancel'
        })]">
        {{ order.status }}
      </span>
    </td>
    <td class="px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400">
      {{ order.budget }}
    </td>
  
</template>
