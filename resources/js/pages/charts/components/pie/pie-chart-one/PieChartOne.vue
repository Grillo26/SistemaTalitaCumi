<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const series = ref<number[]>([45, 65, 25])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'donut',
    width: '100%',
    height: 290,
    animations: { enabled: false },
  })
const colors = ref(['#465fff', '#7592ff', '#dde9ff'])
const labels = ref(['Desktop', 'Mobile', 'Tablet'])
const plotOptions = ref<any>({
    pie: {
      donut: {
        size: '65%',
        background: 'transparent',
      },
    },
  })
const dataLabels = ref<any>({ enabled: false })
const legend = ref<any>({
    show: true,
    position: 'bottom',
    horizontalAlign: 'center',
    fontFamily: 'Outfit',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 4, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 0 },
  })
const stroke = ref<any>({ show: false, width: 4 })
const tooltip = ref<any>({ enabled: false })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
</script>

<template>

    <div class="flex justify-center">
      <AppChart :series="series" :chart="chart" :colors="colors" :labels="labels" :plotOptions="plotOptions" :dataLabels="dataLabels" :legend="legend" :stroke="stroke" :tooltip="tooltip"></AppChart>
    </div>
  
</template>
