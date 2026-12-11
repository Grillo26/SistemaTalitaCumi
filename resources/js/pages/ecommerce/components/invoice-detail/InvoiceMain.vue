<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { defaultInvoiceData } from './data';
import { InvoiceData } from './types';
const props = withDefaults(defineProps<{ data?: InvoiceData }>(), {data: () => defaultInvoiceData})
const emit = defineEmits<{}>()
const data = computed(() => props.data)
import AppInvoiceHeader from '@/pages/ecommerce/components/invoice-detail/InvoiceHeader.vue'
import AppSeparator from '@/shared/components/ui/separator/Separator.vue'
import AppInvoiceAddress from '@/pages/ecommerce/components/invoice-detail/InvoiceAddress.vue'
import AppInvoiceTable from '@/pages/ecommerce/components/invoice-detail/InvoiceTable.vue'
import AppInvoiceSummary from '@/pages/ecommerce/components/invoice-detail/InvoiceSummary.vue'
import AppInvoiceActions from '@/pages/ecommerce/components/invoice-detail/InvoiceActions.vue'
</script>

<template>

    <app-invoice-header :invoiceId="data.invoiceId" />

    <app-separator orientation="horizontal" />

    <div class="space-y-8 p-6 sm:space-y-9 sm:p-8">
      <app-invoice-address :from="data.from" :href="data.to" />

      <app-invoice-table :items="data.items" />

      <app-invoice-summary :summary="data.summary" />

      <app-invoice-actions />
    </div>
  
</template>
