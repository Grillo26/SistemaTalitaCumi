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
    toolbar: { show: false },
  })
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
      fontWeight: '400',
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
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'May',
      'Jun',
      'Jul',
      'Aug',
      'Sep',
      'Oct',
      'Nov',
      'Dec',
    ],
    axisBorder: { show: false },
    axisTicks: { show: false },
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
    x: { show: false },
    y: {
      formatter: (val: number) => `${(val / 100).toFixed(1)}%`,
    },
  })
const colors = ref<string[]>(['#465FFF'])
const isOpen = ref(false)
function toggleDropdown() {
    isOpen.value = !isOpen.value;
  }
function closeDropdown() {
    isOpen.value = false;
  }
onMounted(() => {
    watch(themeService.isDark, (isDark) => {
      const labelColor = isDark ? '#94A3B8' : '#364153';
      dataLabels.value = {
        ...dataLabels.value,
        style: { ...dataLabels.value.style, colors: [labelColor] },
      };
      xaxis.value = {
        ...xaxis.value,
        labels: { ...xaxis.value.labels, style: { ...xaxis.value.labels?.style, colors: labelColor } },
      };
      grid.value = { ...grid.value, borderColor: isDark ? '#1E2640' : '#F3F4F6' };
    }, { immediate: true })
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import { useTheme } from '@/core/composables/useTheme'
import AppDropdownItem from '@/shared/components/ui/dropdown/dropdown-item/DropdownItem.vue'
import AppDropdown from '@/shared/components/ui/dropdown/Dropdown.vue'
</script>

<template>
<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white px-5 pt-5 pb-5 sm:px-6 sm:pt-6 sm:pb-5 dark:border-gray-800 dark:bg-white/3">
  <div class="flex items-center justify-between">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
      Monthly Sales
    </h3>
    <div class="relative inline-block">
      <AppButton :class="['dropdown-toggle inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white', ({ 'bg-gray-50 text-gray-800 dark:bg-gray-700/50 dark:text-white': isOpen })]" variant="unstyled" aria-label="Toggle options" type="button" @click="toggleDropdown()" tag="button">
        <svg class="size-5 stroke-current" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="1" />
          <circle cx="19" cy="12" r="1" />
          <circle cx="5" cy="12" r="1" />
        </svg>
      </AppButton>

      <app-dropdown :isOpen="isOpen" className="w-40" @close="closeDropdown()">
        <app-dropdown-item @itemClick="closeDropdown()">
          View More
        </app-dropdown-item>
        <app-dropdown-item variant="destructive" @itemClick="closeDropdown()">
          Delete
        </app-dropdown-item>
      </app-dropdown>
    </div>
  </div>

  <div class="custom-scrollbar max-w-full overflow-x-auto">
    <div class="min-w-162.5 xl:min-w-full">
      <AppChart :series="series" :chart="chart" :xaxis="xaxis" :plotOptions="plotOptions" :dataLabels="dataLabels" :stroke="stroke" :legend="legend" :yaxis="yaxis" :grid="grid" :fill="fill" :tooltip="tooltip" :colors="colors" />
    </div>
  </div>
</div>
</template>
