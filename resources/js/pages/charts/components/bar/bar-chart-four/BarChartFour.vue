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
  legend: any;
  grid: any;
  fill: any;
  tooltip: any;
  colors: string[];
};
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const chartOptions = ref<Partial<ChartOptions>>({})
function getChartOptions(theme: string): Partial<ChartOptions> {
    const isDark = theme === 'dark';

    return {
      colors: ['#465FFF', isDark ? '#344054' : '#E4E7EC'],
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
          horizontal: true,
          barHeight: '35%',
          borderRadius: 4,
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
        categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May'],
        min: 0,
        max: 700,
        tickAmount: 7,
        axisBorder: {
          show: false,
        },
        axisTicks: {
          show: false,
        },
        labels: {
          style: {
            colors: isDark ? '#94A3B8' : '#364153',
            fontFamily: 'Outfit, sans-serif',
            fontSize: '12px',
          },
        },
      },
      yaxis: {
        labels: {
          style: {
            colors: isDark ? '#94A3B8' : '#364153',
            fontFamily: 'Outfit, sans-serif',
            fontSize: '12px',
          },
        },
      },
      legend: {
        show: false,
      },
      grid: {
        borderColor: isDark ? '#1E2640' : '#F3F4F6',
        strokeDashArray: 0,
        xaxis: {
          lines: {
            show: true,
          },
        },
        yaxis: {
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
          show: true,
        },
      },
      series: [
        {
          name: 'Category A',
          data: [610, 530, 490, 465, 600],
        },
        {
          name: 'Category B',
          data: [540, 560, 480, 510, 540],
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
      <span class="size-2.5 rounded-full bg-brand-500"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Category A
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-gray-200 dark:bg-gray-700"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Category B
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
