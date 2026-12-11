<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const series = ref<any>([
    {
      name: 'Income',
      data: [
        9700, 6000, 16300, 4400, 7000, 9700, 4400, 9700, 9700, 7000, 9700,
        16300, 9700,
      ],
    },
    {
      name: 'Expense',
      data: [
        10300, 6400, 3000, 14900, 4300, 6900, 14900, 4300, 6900, 4300, 6900,
        3000, 6900,
      ],
    },
  ])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    stacked: true,
    height: 200,
    toolbar: {
      show: false,
    },
    zoom: {
      enabled: false,
    },
  })
const colors = ref<string[]>(['#7592FF', '#7CD4FD'])
const plotOptions = ref<any>({
    bar: {
      horizontal: false,
      columnWidth: '39%',
      borderRadius: 8,
      borderRadiusApplication: 'end',
    },
  })
const dataLabels = ref<any>({
    enabled: false,
  })
const stroke = ref<any>({
    show: false,
  })
const xaxis = ref<any>({
    categories: [
      'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
      'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
    ],
    axisBorder: {
      show: false,
    },
    axisTicks: {
      show: false,
    },
    labels: {
      style: {
        colors: '#364153',
        fontFamily: 'Outfit, sans-serif',
        fontSize: '12px',
      },
    },
  })
const legend = ref<any>({
    show: false,
  })
const yaxis = ref<any>({
    min: 0,
    max: 25000,
    tickAmount: 5,
    labels: {
      style: {
        colors: '#364153',
        fontFamily: 'Outfit, sans-serif',
        fontSize: '12px',
      },
      formatter: (val: number) => {
        if (val === 0) return '0';
        if (val >= 1000) return `${Math.round(val / 1000)}K`;
        return val.toString();
      },
    },
  })
const grid = ref<any>({
    borderColor: '#F3F4F6',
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
  })
const fill = ref<any>({
    opacity: 1,
  })
const tooltip = ref<any>({
    x: {
      show: false,
    },
    y: {
      formatter: (val: number) => `$${val?.toLocaleString?.() ?? val}`,
    },
  })
function updateThemeConfig(isDark: boolean): void {
    const textColor = isDark ? '#94A3B8' : '#364153';
    const borderColor = isDark ? '#1E2640' : '#F3F4F6';

    grid.value = {
      ...grid.value,
      borderColor,
    };

    xaxis.value = {
      ...xaxis.value,
      labels: {
        ...xaxis.value.labels,
        style: {
          ...xaxis.value.labels?.style,
          colors: textColor,
        },
      },
    };

    yaxis.value = {
      ...yaxis.value,
      labels: {
        ...yaxis.value.labels,
        style: {
          ...yaxis.value.labels?.style,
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
<div class="flex flex-col gap-6">
  <!-- Legend Indicators -->
  <div class="flex items-center justify-end gap-5">
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-brand-600"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Income
      </span>
    </div>
    <div class="flex items-center gap-1.5">
      <span class="size-2.5 rounded-full bg-[#7CD4FD]"></span>
      <span class="text-sm font-normal text-gray-700 dark:text-gray-300">
        Expense
      </span>
    </div>
  </div>

  <div class="max-w-full overflow-x-auto custom-scrollbar">
    <div class="min-w-[650px] xl:min-w-full">
      <AppChart :series="series" :chart="chart" :colors="colors" :plotOptions="plotOptions" :dataLabels="dataLabels" :stroke="stroke" :xaxis="xaxis" :yaxis="yaxis" :grid="grid" :fill="fill" :tooltip="tooltip" :legend="legend"></AppChart>
    </div>
  </div>
</div>

</template>
