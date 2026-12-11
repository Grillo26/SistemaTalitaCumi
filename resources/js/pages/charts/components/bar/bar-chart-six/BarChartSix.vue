<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ChartOptions = {
  series: any;
  chart: any;
  plotOptions: any;
  dataLabels: any;
  stroke: any;
  xaxis: any;
  yaxis: any;
  grid: any;
  tooltip: any;
  legend: any;
  colors: string[];
};
const darkCount = 18;
const lightCount = 18;
const grayCount = 18;
const totalBars = darkCount + lightCount + grayCount;
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const chartOptions = ref<Partial<ChartOptions>>({})
function getChartOptions(theme: string): Partial<ChartOptions> {
    const isDark = theme === 'dark';
    const grayColor = isDark ? '#374151' : '#E5E7EB';

    return {
      series: [
        {
          name: 'Progress',
          data: Array(totalBars).fill(100),
        },
      ],
      colors: [
        ...Array(darkCount).fill('#465FFF'),
        ...Array(lightCount).fill('#9CB9FF'),
        ...Array(grayCount).fill(grayColor),
      ],
      chart: {
        fontFamily: 'Outfit, sans-serif',
        type: 'bar',
        height: 32,
        sparkline: { enabled: true },
        toolbar: { show: false },
        animations: { enabled: false },
      },
      plotOptions: {
        bar: {
          horizontal: false,
          distributed: true,
          columnWidth: '70%',
          borderRadius: 1,
          borderRadiusApplication: 'around',
        },
      },
      dataLabels: {
        enabled: false,
      },
      stroke: {
        show: false,
      },
      xaxis: {
        labels: { show: false },
        axisBorder: { show: false },
        axisTicks: { show: false },
      },
      yaxis: {
        show: false,
      },
      grid: {
        show: false,
        padding: { top: 0, right: 0, bottom: 0, left: 0 },
      },
      tooltip: {
        enabled: false,
      },
      legend: {
        show: false,
      },
    };
  }
onMounted(() => {
    watch(themeService.theme, (theme) => {
      chartOptions.value = getChartOptions(theme);
    }, { immediate: true })
  })

    chartOptions.value = getChartOptions('light');
  
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import { useTheme } from '@/core/composables/useTheme'
</script>

<template>
<div class="flex flex-col gap-5">
  <div class="max-w-full overflow-x-auto custom-scrollbar">
    <div class="min-w-[650px] xl:min-w-full">
      <AppChart :series="chartOptions.series!" :chart="chartOptions.chart!" :plotOptions="chartOptions.plotOptions!" :colors="chartOptions.colors!" :dataLabels="chartOptions.dataLabels!" :stroke="chartOptions.stroke!" :xaxis="chartOptions.xaxis!" :yaxis="chartOptions.yaxis!" :grid="chartOptions.grid!" :tooltip="chartOptions.tooltip!" :legend="chartOptions.legend!"></AppChart>
    </div>
  </div>

  <!-- Legend Indicators -->
  <div class="flex items-center gap-[26px] py-3 ps-4">
    <div class="flex items-center gap-1.5">
      <span class="size-2 rounded-full bg-brand-500"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Website
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2 rounded-full bg-brand-300"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Email
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2 rounded-full bg-gray-300 dark:bg-gray-700"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Social Media
      </span>
    </div>
  </div>
</div>

</template>
