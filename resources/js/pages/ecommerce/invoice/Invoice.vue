<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppInvoiceSidebar from '@/pages/ecommerce/components/invoice-detail/InvoiceSidebar.vue'
import AppInvoiceMain from '@/pages/ecommerce/components/invoice-detail/InvoiceMain.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Invoices" />
  <div class="flex flex-col h-full gap-6 sm:gap-5 xl:flex-row">
    <!-- Invoice Sidebar Start -->
    <app-invoice-sidebar class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/3 xl:w-1/5" />
    <!-- Invoice Sidebar End -->
  
    <!-- Invoice Mainbox Start -->
    <app-invoice-main class="xl:w-4/5" />
    <!-- Invoice Mainbox End -->
  </div>
</div>
</template>
