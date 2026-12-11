<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppLineChartOne from '@/pages/charts/components/line/line-chart-one/LineChartOne.vue'
import AppLineChartTwo from '@/pages/charts/components/line/line-chart-two/LineChartTwo.vue'
import AppLineChartThree from '@/pages/charts/components/line/line-chart-three/LineChartThree.vue'
import AppLineChartFour from '@/pages/charts/components/line/line-chart-four/LineChartFour.vue'
import AppLineChartFive from '@/pages/charts/components/line/line-chart-five/LineChartFive.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
</script>

<template>
<app-page-breadcrumb pageTitle="Line Chart" />
<div class="space-y-6 overflow-x-hidden">
  <app-component-card title="Line Chart 1">
    <app-line-chart-one />
  </app-component-card>

  <app-component-card title="Line Chart 2">
    <app-line-chart-two />
  </app-component-card>

  <app-component-card title="Line Chart 3">
    <app-line-chart-three />
  </app-component-card>

  <app-component-card title="Line Chart 4">
    <app-line-chart-four />
  </app-component-card>

  <app-component-card title="Line Chart 5">
    <app-line-chart-five />
  </app-component-card>
</div>
</template>
