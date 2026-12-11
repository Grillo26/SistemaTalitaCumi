<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { defaultInvoiceData } from './data';
import { InvoiceParty } from './types';
const props = withDefaults(defineProps<{ from?: InvoiceParty; to?: InvoiceParty }>(), { from: () => defaultInvoiceData.from, to: () => defaultInvoiceData.to })
const emit = defineEmits<{}>()
const from = computed(() => props.from)
const to = computed(() => props.to)
import AppSeparator from '@/shared/components/ui/separator/Separator.vue'
</script>

<template>

    <!-- From Address -->
    <div class="flex flex-col gap-4 text-start">
      <div class="flex flex-col gap-2">
        <div class="flex flex-col gap-1">
          <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ from.label }}
          </span>
          <p class="text-base font-semibold text-gray-800 dark:text-white/90">
            {{ from.name }}
          </p>
        </div>
        <div class="text-sm text-gray-500 dark:text-gray-400 leading-5">
          <template v-for="(line, index) in from.addressLines" :key="index">
            <p>{{ line }}</p>
          </template></div>
      </div>

      <div class="flex flex-col gap-1.5 text-sm leading-5">
        <span class="font-medium text-gray-700 dark:text-gray-300">
          {{ from.dateLabel }}
        </span>
        <span class="text-gray-500 dark:text-gray-400">
          {{ from.date }}
        </span>
      </div>
    </div>

    <!-- Responsive Separator -->
    <app-separator orientation="vertical" className="hidden sm:block self-stretch" />
    <app-separator orientation="horizontal" className="sm:hidden" />

    <!-- To Address -->
    <div class="flex flex-col gap-4 text-start sm:text-end sm:items-end">
      <div class="flex flex-col gap-2 sm:items-end">
        <div class="flex flex-col gap-1 sm:items-end">
          <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ to.label }}
          </span>
          <p class="text-base font-semibold text-gray-800 dark:text-white/90">
            {{ to.name }}
          </p>
        </div>
        <div class="text-sm text-gray-500 dark:text-gray-400 leading-5 sm:text-end">
          <template v-for="(line, index) in to.addressLines" :key="index">
            <p>{{ line }}</p>
          </template></div>
      </div>

      <div class="flex flex-col gap-1.5 text-sm leading-5 sm:items-end">
        <span class="font-medium text-gray-700 dark:text-gray-300">
          {{ to.dateLabel }}
        </span>
        <span class="text-gray-500 dark:text-gray-400 sm:text-end">
          {{ to.date }}
        </span>
      </div>
    </div>
  
</template>
