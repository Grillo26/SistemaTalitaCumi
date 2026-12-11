<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const series = ref<any>([
    {
      name: 'Sales',
      data: [
        8000, 13000, 7000, 6500, 3500, 7500, 6000, 18500, 12000, 4000, 9500,
        7500,
      ],
    },
  ])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 310,
    type: 'area',
    toolbar: {
      show: false,
    },
  })
const colors = ref<string[]>(['#465FFF'])
const stroke = ref<any>({
    curve: 'smooth',
    width: 2,
  })
const fill = ref<any>({
    type: 'gradient',
    gradient: {
      opacityFrom: 0.55,
      opacityTo: 0,
    },
  })
const markers = ref<any>({
    size: 0,
    colors: ['#ffffff'],
    strokeColors: ['#465FFF'],
    strokeWidth: 2,
    hover: {
      size: 5,
    },
  })
const dataLabels = ref<any>({
    enabled: false,
  })
const grid = ref<any>({
    position: 'back',
    borderColor: '#F3F4F6',
    strokeDashArray: 0,
    xaxis: {
      lines: {
        show: false,
      },
    },
    yaxis: {
      lines: {
        show: true,
      },
    },
  })
const legend = ref<any>({
    show: false,
  })
const xaxis = ref<any>({
    type: 'category',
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
    crosshairs: {
      show: true,
      width: 2,
      position: 'back',
      opacity: 1,
      stroke: {
        width: 0,
        color: 'none',
      },
      fill: {
        type: 'gradient',
        gradient: {
          colorFrom: '#ffffff',
          colorTo: '#9CB9FF',
          stops: [0, 100],
          opacityFrom: 1,
          opacityTo: 1,
        },
      },
    },
    labels: {
      style: {
        fontSize: '12px',
        fontFamily: 'Outfit, sans-serif',
        colors: '#6B7280',
      },
    },
    tooltip: {
      enabled: false,
    },
  })
const yaxis = ref<any>({
    min: 0,
    max: 20000,
    tickAmount: 4,
    labels: {
      formatter: (val: number): string => {
        if (val === 0) return '0';
        return `${(val / 1000).toFixed(0)}K`;
      },
      style: {
        fontSize: '12px',
        fontFamily: 'Outfit, sans-serif',
        colors: '#6B7280',
      },
    },
    title: {
      text: undefined,
    },
  })
const tooltip = ref<any>({
    enabled: true,
    shared: true,
    intersect: false,
    custom: ({ series: chartSeries, dataPointIndex, w }: any) => {
      const category =
        w.globals?.categoryLabels?.[dataPointIndex] ??
        w.config.xaxis?.categories?.[dataPointIndex] ??
        '';
      const colors = w.config.colors ?? ['#465FFF'];
      const seriesList = w.config.series ?? [];

      const rows = seriesList
        .map((s: any, idx: number) => {
          const val = chartSeries[idx]?.[dataPointIndex];
          const color = colors[idx] ?? '#465FFF';
          const formattedVal =
            typeof val === 'number' ? val.toLocaleString() : (val ?? '');
          return `
            <div class="flex items-center gap-2">
              <div class="flex items-center gap-1.5">
                <span class="size-1.5 rounded-full shrink-0" style="background-color: ${color}"></span>
                <span class="w-13 text-xs text-gray-800 dark:text-white/90">${s.name ?? ''}</span>
                <span class="text-xs font-medium text-gray-400 dark:text-gray-500">:</span>
              </div>
              <span class="text-xs font-medium text-gray-800 dark:text-white/90">${formattedVal}</span>
            </div>
          `;
        })
        .join('');

      return `
        <div class="min-w-32.5">
          <p class="mb-1 text-[10px] leading-4 text-gray-500 dark:text-gray-400">${category}</p>
          <div class="flex flex-col gap-1">
            ${rows}
          </div>
        </div>
      `;
    },
  })
function updateThemeConfig(isDark: boolean): void {
    const textColor = isDark ? '#94A3B8' : '#6B7280';
    const borderColor = isDark ? '#1E2640' : '#F3F4F6';

    grid.value = {
      ...grid.value,
      borderColor,
    };

    xaxis.value = {
      ...xaxis.value,
      crosshairs: {
        ...xaxis.value.crosshairs,
        fill: {
          type: 'gradient',
          gradient: {
            colorFrom: isDark ? 'rgba(255, 255, 255, 0.1)' : '#ffffff',
            colorTo: '#9CB9FF',
            stops: [0, 100],
            opacityFrom: 1,
            opacityTo: 1,
          },
        },
      },
      labels: {
        ...xaxis.value.labels,
        style: {
          fontSize: '12px',
          fontFamily: 'Outfit, sans-serif',
          colors: textColor,
        },
      },
    };

    yaxis.value = {
      ...yaxis.value,
      labels: {
        ...yaxis.value.labels,
        style: {
          fontSize: '12px',
          fontFamily: 'Outfit, sans-serif',
          colors: textColor,
        },
      },
    };
  }
onMounted(() => {
    watch(themeService.isDark, (isDark) => {
      updateThemeConfig(isDark);
    }, { immediate: true })
  })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import { useTheme } from '@/core/composables/useTheme'
</script>

<template>
<div class="max-w-full overflow-x-auto custom-scrollbar">
  <div class="min-w-[1000px] xl:min-w-full" id="chartOne">
    <AppChart :series="series" :chart="chart" :colors="colors" :stroke="stroke" :fill="fill" :markers="markers" :grid="grid" :dataLabels="dataLabels" :tooltip="tooltip" :xaxis="xaxis" :yaxis="yaxis" :legend="legend"></AppChart>
  </div>
</div>

</template>
