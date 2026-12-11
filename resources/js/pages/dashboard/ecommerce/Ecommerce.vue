<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppEcommerceMetrics from '@/pages/dashboard/components/ecommerce/metrics/EcommerceMetrics.vue'
import AppMonthlySalesChart from '@/pages/dashboard/components/ecommerce/monthly-sales-chart/MonthlySalesChart.vue'
import AppMonthlyTarget from '@/pages/dashboard/components/ecommerce/monthly-target/MonthlyTarget.vue'
import AppStatisticsChart from '@/pages/dashboard/components/ecommerce/statistics-chart/StatisticsChart.vue'
import AppDemographicCard from '@/pages/dashboard/components/ecommerce/demographic-card/DemographicCard.vue'
import AppRecentOrders from '@/pages/dashboard/components/ecommerce/recent-orders/RecentOrders.vue'
</script>

<template>
<div class="grid grid-cols-12 gap-4 md:gap-6">
  <div class="col-span-12 flex flex-col gap-4 md:gap-6 xl:col-span-7">
    <app-ecommerce-metrics class="block" />

    <app-monthly-sales-chart class="block" />
  </div>

  <div class="col-span-12 xl:col-span-5">
    <app-monthly-target class="block h-full" />
  </div>

  <div class="col-span-12">
    <app-statistics-chart class="block" />
  </div>

  <div class="col-span-12 xl:col-span-5">
    <app-demographic-card class="block h-full" />
  </div>

  <div class="col-span-12 xl:col-span-7">
    <app-recent-orders class="block" />
  </div>
</div>
</template>
