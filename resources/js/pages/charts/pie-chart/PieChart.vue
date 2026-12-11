<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPieChartOne from '@/pages/charts/components/pie/pie-chart-one/PieChartOne.vue'
import AppPieChartTwo from '@/pages/charts/components/pie/pie-chart-two/PieChartTwo.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Pie Chart" />

      <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <app-component-card title="Pie Chart 1">
          <app-pie-chart-one />
        </app-component-card>

        <app-component-card title="Pie Chart 2">
          <app-pie-chart-two />
        </app-component-card>
      </div>
    </div>
  
</template>
