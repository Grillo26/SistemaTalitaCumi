<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { defaultInvoiceData } from './data';
import { InvoiceSummaryData } from './types';
const props = withDefaults(defineProps<{ summary?: InvoiceSummaryData }>(), { summary: () => defaultInvoiceData.summary })
const emit = defineEmits<{}>()
const summary = computed(() => props.summary)

</script>

<template>

    <div class="flex w-55 flex-col gap-4">
      <h4 class="text-start text-sm font-medium text-gray-800 dark:text-white/90">
        Order summary
      </h4>
      <div class="flex flex-col gap-2 text-sm">
        <div class="flex items-center justify-between gap-5 leading-5">
          <span class="w-30 text-start text-gray-500 dark:text-gray-400">
            Subtotal
          </span>
          <span class="text-end font-medium text-gray-700 dark:text-gray-300">
            ${{ summary.subtotal.toLocaleString() }}
          </span>
        </div>
        <div class="flex items-center justify-between gap-5 leading-5">
          <span class="w-30 text-start text-gray-500 dark:text-gray-400">
            Vat ({{ summary.vatRate }}%):
          </span>
          <span class="text-end font-medium text-gray-700 dark:text-gray-300">
            ${{ summary.vatAmount.toLocaleString() }}
          </span>
        </div>
        <div class="flex items-center justify-between gap-5 pt-1">
          <span class="w-30 text-start text-base font-medium text-gray-700 dark:text-gray-300">
            Total
          </span>
          <span class="text-end text-title-sm font-semibold text-gray-800 dark:text-white/90">
            ${{ summary.total.toLocaleString() }}
          </span>
        </div>
      </div>
    </div>
  
</template>
