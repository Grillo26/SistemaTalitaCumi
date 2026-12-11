<script setup lang="ts">
import { computed } from 'vue'
import VueApexCharts from 'vue3-apexcharts'

const props = defineProps<{
  series?: any[]
  chart?: any
  colors?: any
  stroke?: any
  fill?: any
  markers?: any
  grid?: any
  dataLabels?: any
  tooltip?: any
  xaxis?: any
  yaxis?: any
  legend?: any
  plotOptions?: any
  labels?: any
  type?: string
  height?: number | string
  width?: number | string
}>()

const options = computed(() => ({
  chart: {
    ...(props.type ? { type: props.type } : {}),
    ...(props.height ? { height: props.height } : {}),
    ...(props.width ? { width: props.width } : {}),
    ...(props.chart || {}),
  },
  colors: props.colors,
  stroke: props.stroke,
  fill: props.fill,
  markers: props.markers,
  grid: props.grid,
  dataLabels: props.dataLabels,
  tooltip: props.tooltip,
  xaxis: props.xaxis,
  yaxis: props.yaxis,
  legend: props.legend,
  plotOptions: props.plotOptions,
  labels: props.labels,
}))
</script>

<template>
  <VueApexCharts :options="options" :series="series" />
</template>
