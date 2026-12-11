<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const themeService = useTheme()
const series = ref<any>([
    {
      name: 'Sales',
      data: [230, 310, 270, 390, 210, 170, 260, 270, 150, 80, 180, 120],
    },
  ])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    height: 200,
    toolbar: {
      show: false,
    },
  })
const colors = ref<string[]>(['#465FFF'])
const plotOptions = ref<any>({
    bar: {
      horizontal: false,
      columnWidth: '38%',
      borderRadius: 8,
      borderRadiusApplication: 'around',
      dataLabels: {
        position: 'top',
      },
    },
  })
const dataLabels = ref<any>({
    enabled: true,
    formatter: (val: number) => `${(val / 100).toFixed(1)}%`,
    offsetY: -20,
    style: {
      fontSize: '12px',
      fontFamily: 'Outfit, sans-serif',
      fontWeight: 400,
      colors: ['#364153'],
    },
    dropShadow: {
      enabled: false,
    },
  })
const stroke = ref<any>({
    show: false,
  })
const xaxis = ref<any>({
    categories: [
      'Jan', 'Feb', 'Mar', 'Apr', 'May', 'June',
      'July', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec',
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
      },
    },
  })
const legend = ref<any>({
    show: false,
  })
const yaxis = ref<any>({
    max: 420,
    min: 0,
    tickAmount: 4,
    labels: {
      show: false,
    },
  })
const grid = ref<any>({
    borderColor: '#F3F4F6',
    strokeDashArray: 0,
    padding: {
      left: -10,
      right: 0,
    },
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
    type: 'gradient',
    gradient: {
      type: 'vertical',
      shadeIntensity: 1,
      opacityFrom: 1,
      opacityTo: 1,
      stops: [0, 100],
      colorStops: [
        {
          offset: 0,
          color: '#7592FF',
          opacity: 1,
        },
        {
          offset: 100,
          color: '#465FFF',
          opacity: 1,
        },
      ],
    },
  })
const tooltip = ref<any>({
    x: {
      show: false,
    },
    y: {
      formatter: (val: number) => `${(val / 100).toFixed(1)}%`,
    },
  })
function updateThemeConfig(isDark: boolean): void {
    const textColor = isDark ? '#94A3B8' : '#364153';
    const borderColor = isDark ? '#1E2640' : '#F3F4F6';

    grid.value = {
      ...grid.value,
      borderColor,
    };

    dataLabels.value = {
      ...dataLabels.value,
      style: {
        ...dataLabels.value.style,
        colors: [textColor],
      },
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
  <div class="min-w-[650px] xl:min-w-full">
    <AppChart :series="series" :chart="chart" :colors="colors" :plotOptions="plotOptions" :dataLabels="dataLabels" :stroke="stroke" :xaxis="xaxis" :yaxis="yaxis" :grid="grid" :fill="fill" :tooltip="tooltip" :legend="legend"></AppChart>
  </div>
</div>

</template>
