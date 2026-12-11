<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppBarChartOne from '@/pages/charts/components/bar/bar-chart-one/BarChartOne.vue'
import AppBarChartTwo from '@/pages/charts/components/bar/bar-chart-two/BarChartTwo.vue'
import AppBarChartThree from '@/pages/charts/components/bar/bar-chart-three/BarChartThree.vue'
import AppBarChartFour from '@/pages/charts/components/bar/bar-chart-four/BarChartFour.vue'
import AppBarChartFive from '@/pages/charts/components/bar/bar-chart-five/BarChartFive.vue'
import AppBarChartSix from '@/pages/charts/components/bar/bar-chart-six/BarChartSix.vue'
import AppBarChartSeven from '@/pages/charts/components/bar/bar-chart-seven/BarChartSeven.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Bar Chart" />
  <div class="space-y-6 overflow-x-hidden">
    <app-component-card title="Bar Chart 1">
      <app-bar-chart-one />
    </app-component-card>

    <app-component-card title="Bar Chart 2">
      <app-bar-chart-two />
    </app-component-card>

    <app-component-card title="Bar Chart 3">
      <app-bar-chart-three />
    </app-component-card>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
      <app-component-card title="Bar Chart 4">
        <app-bar-chart-four />
      </app-component-card>

      <app-component-card title="Bar Chart 5">
        <app-bar-chart-five />
      </app-component-card>

      <app-component-card title="Bar Chart 6">
        <app-bar-chart-six />
      </app-component-card>

      <app-component-card title="Bar Chart 7">
        <app-bar-chart-seven />
      </app-component-card>
    </div>
  </div>
</div>
</template>
