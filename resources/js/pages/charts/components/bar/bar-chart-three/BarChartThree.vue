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
  fill: any;
  tooltip: any;
  legend: any;
  colors: string[];
};
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const chartOptions = ref<Partial<ChartOptions>>({})
function getChartOptions(theme: string): Partial<ChartOptions> {
    const isDark = theme === 'dark';
    const textColor = isDark ? '#94A3B8' : '#364153';
    const borderColor = isDark ? '#1E2640' : '#F3F4F6';

    return {
      colors: ['#7592FF', '#BDB4FE', '#7CD4FD'],
      chart: {
        fontFamily: 'Outfit, sans-serif',
        type: 'bar',
        height: 200,
        toolbar: {
          show: false,
        },
      },
      plotOptions: {
        bar: {
          horizontal: false,
          columnWidth: '39%',
          borderRadius: 2,
          borderRadiusApplication: 'end',
        },
      },
      dataLabels: {
        enabled: false,
      },
      stroke: {
        show: false,
      },
      xaxis: {
        categories: [
          'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
          'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
        ],
        axisBorder: {
          show: false,
        },
        axisTicks: {
          show: false,
        },
        labels: {
          style: {
            colors: textColor,
            fontFamily: 'Outfit, sans-serif',
            fontSize: '12px',
          },
        },
      },
      legend: {
        show: false,
      },
      yaxis: {
        min: 0,
        max: 200,
        tickAmount: 4,
        labels: {
          style: {
            colors: textColor,
            fontFamily: 'Outfit, sans-serif',
            fontSize: '12px',
          },
        },
      },
      grid: {
        borderColor,
        strokeDashArray: 0,
        yaxis: {
          lines: {
            show: true,
          },
        },
        xaxis: {
          lines: {
            show: false,
          },
        },
      },
      fill: {
        opacity: 1,
      },
      tooltip: {
        x: {
          show: false,
        },
      },
      series: [
        {
          name: 'Shipment',
          data: [50, 75, 78, 78, 50, 92, 92, 118, 50, 116, 102, 50],
        },
        {
          name: 'In Transit',
          data: [120, 140, 192, 185, 120, 142, 142, 204, 120, 202, 172, 120],
        },
        {
          name: 'Delivery',
          data: [42, 54, 44, 32, 42, 60, 60, 76, 42, 74, 64, 42],
        },
      ],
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
<div class="flex flex-col gap-6">
  <!-- Legend Indicators -->
  <div class="flex items-center gap-5">
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-[#7592FF]"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Shipment
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-[#BDB4FE]"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        In Transit
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-[#7CD4FD]"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Delivery
      </span>
    </div>
  </div>

  <div class="max-w-full overflow-x-auto custom-scrollbar">
    <div class="min-w-[650px] xl:min-w-full">
      <AppChart :series="chartOptions.series!" :chart="chartOptions.chart!" :plotOptions="chartOptions.plotOptions!" :colors="chartOptions.colors!" :dataLabels="chartOptions.dataLabels!" :stroke="chartOptions.stroke!" :xaxis="chartOptions.xaxis!" :yaxis="chartOptions.yaxis!" :grid="chartOptions.grid!" :fill="chartOptions.fill!" :tooltip="chartOptions.tooltip!" :legend="chartOptions.legend!"></AppChart>
    </div>
  </div>
</div>
</template>
