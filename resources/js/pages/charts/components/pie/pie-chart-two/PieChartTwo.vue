<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const series = ref<number[]>([45, 65, 25, 25])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'donut',
    width: '100%',
    height: 290,
    animations: { enabled: false },
  })
const colors = ref(['#9b8afb', '#fd853a', '#fdb022', '#32d583'])
const labels = ref(['Downloads', 'Apps', 'Documents', 'Media'])
const plotOptions = ref<any>({
    pie: {
      donut: {
        size: '65%',
        background: 'transparent',
      },
      expandOnClick: false,
    },
  })
const dataLabels = ref<any>({ enabled: false })
const legend = ref<any>({
    show: true,
    position: 'bottom',
    horizontalAlign: 'left',
    fontFamily: 'Outfit, sans-serif',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 6, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 6 },
  })
const stroke = ref<any>({
    show: false,
    width: 4,
    colors: ['transparent'],
  })
const tooltip = ref<any>({ enabled: false })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
</script>

<template>

    <div class="flex justify-center">
      <AppChart :series="series" :chart="chart" :colors="colors" :labels="labels" :plotOptions="plotOptions" :dataLabels="dataLabels" :legend="legend" :stroke="stroke" :tooltip="tooltip"></AppChart>
    </div>
  
</template>
