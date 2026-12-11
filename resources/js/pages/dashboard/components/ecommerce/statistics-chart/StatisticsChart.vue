<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import flatpickr from 'flatpickr';
import { areaChartCrosshairs, areaChartTooltip } from '../../../../../shared/utils/apex-tooltip';
type StatisticTab = 'overview' | 'sales' | 'revenue';
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const datepickerEl = useTemplateRef<HTMLElement>('datepickerEl')
const datepicker = { get nativeElement() { return datepickerEl.value } } as any
const selectedTab = ref<StatisticTab>('overview')
const dateRangeFactor = ref(1)
const tabs = ref<StatisticTab[]>(['overview', 'sales', 'revenue'])
const salesData = ref([
    180, 190, 170, 160, 175, 165, 170, 205, 230, 210, 240, 235,
  ])
const revenueData = ref([
    40, 30, 50, 40, 55, 40, 70, 100, 110, 120, 150, 140,
  ])
const chart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 310,
    type: 'area',
    toolbar: { show: false },
  })
const markers = ref<any>({
    size: 0,
    strokeColors: '#fff',
    strokeWidth: 2,
    hover: { size: 6 },
  })
const grid = ref<any>({
    borderColor: '#F3F4F6',
    strokeDashArray: 0,
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
  })
const dataLabels = ref<any>({ enabled: false })
const fill = ref<any>({
    type: 'gradient',
    gradient: {
      opacityFrom: 0.55,
      opacityTo: 0,
    },
  })
const tooltip = ref<any>({
    enabled: true,
    shared: true,
    intersect: false,
    custom: areaChartTooltip,
  })
const xaxis = ref<any>({
    type: 'category',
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
    crosshairs: areaChartCrosshairs(
      typeof document !== 'undefined' &&
        document.documentElement.classList.contains('dark'),
    ),
    tooltip: { enabled: false },
    labels: {
      style: {
        fontSize: '12px',
        fontFamily: 'Outfit, sans-serif',
        colors: ['#6B7280'],
      },
    },
  })
const yaxis = ref<any>({
    labels: {
      style: {
        fontSize: '12px',
        fontFamily: 'Outfit, sans-serif',
        colors: ['#6B7280'],
      },
    },
    title: {
      text: '',
      style: { fontSize: '0px' },
    },
  })
const legend = ref<any>({
    show: false,
  })
const colors = computed(() => {
    switch (selectedTab.value) {
      case 'sales':
        return ['#465FFF'];
      case 'revenue':
        return ['#9CB9FF'];
      case 'overview':
      default:
        return ['#465FFF', '#9CB9FF'];
    }
  })
const stroke = computed(() => {
    return {
      curve: 'straight',
      width: selectedTab.value === 'overview' ? [2, 2] : [2],
    };
  })
const series = computed(() => {
    const scaledSales = salesData.value.map((val) =>
      Math.round(val * dateRangeFactor.value)
    );
    const scaledRevenue = revenueData.value.map((val) =>
      Math.round(val * dateRangeFactor.value)
    );

    switch (selectedTab.value) {
      case 'sales':
        return [
          {
            name: 'Sales',
            data: scaledSales,
          },
        ];
      case 'revenue':
        return [
          {
            name: 'Revenue',
            data: scaledRevenue,
          },
        ];
      case 'overview':
      default:
        return [
          {
            name: 'Sales',
            data: scaledSales,
          },
          {
            name: 'Revenue',
            data: scaledRevenue,
          },
        ];
    }
  })
function setTab(tab: StatisticTab) {
    selectedTab.value = tab;
  }
onMounted(async () => { await nextTick(); 
    if (!datepickerEl.value) return;

    const today = new Date();
    const startDate = new Date();
    startDate.setDate(today.getDate() - 30);

    flatpickr(datepickerEl.value, {
      mode: 'range',
      static: true,
      monthSelectorType: 'static',
      dateFormat: 'd M',
      defaultDate: [startDate, today],
      clickOpens: true,
      prevArrow:
        '<svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.5 15L7.5 10L12.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      nextArrow:
        '<svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 15L12.5 10L7.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      onChange: (selectedDates: Date[]) => {
        if (selectedDates.length === 2) {
          const days = Math.round(
            Math.abs(selectedDates[1].getTime() - selectedDates[0].getTime()) /
              (1000 * 60 * 60 * 24)
          );
          dateRangeFactor.value = Math.max(
            0.6,
            Math.min(1.4, Number((days / 30).toFixed(2)))
          );
        }
      },
    });
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
</script>

<template>
<div class="rounded-2xl border border-gray-200 bg-white px-5 pt-5 pb-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/3">
  <div class="mb-6 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
        Statistics
      </h3>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
        Target you’ve set for each month
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-3 sm:justify-end">
      <!-- Tabs -->
      <div class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
        <template v-for="tab in tabs" :key="tab">
          <AppButton :class="['h-8 rounded-md px-3 text-sm font-medium transition-colors', (
              selectedTab === tab
                ? 'bg-white text-gray-900 shadow-theme-xs hover:bg-white hover:text-gray-900 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-800 dark:hover:text-white'
                : 'text-gray-500 hover:bg-transparent hover:text-gray-900 dark:text-gray-400 dark:hover:bg-transparent dark:hover:text-white'
            )]" variant="unstyled" type="button" @click="setTab(tab)" tag="button">
            {{ (tab === 'overview' ? 'Overview' : tab === 'sales' ? 'Sales' : 'Revenue') }}
          </AppButton>
        </template></div>

      <!-- Date Range Picker -->
      <div class="relative inline-flex items-center">
        <svg class="pointer-events-none absolute start-3 top-1/2 z-10 size-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66683 1.54199C7.08104 1.54199 7.41683 1.87778 7.41683 2.29199V3.00033H12.5835V2.29199C12.5835 1.87778 12.9193 1.54199 13.3335 1.54199C13.7477 1.54199 14.0835 1.87778 14.0835 2.29199V3.00033L15.4168 3.00033C16.5214 3.00033 17.4168 3.89576 17.4168 5.00033V7.50033V15.8337C17.4168 16.9382 16.5214 17.8337 15.4168 17.8337H4.5835C3.47893 17.8337 2.5835 16.9382 2.5835 15.8337V7.50033V5.00033C2.5835 3.89576 3.47893 3.00033 4.5835 3.00033L5.91683 3.00033V2.29199C5.91683 1.87778 6.25262 1.54199 6.66683 1.54199ZM6.66683 4.50033H4.5835C4.30735 4.50033 4.0835 4.72418 4.0835 5.00033V6.75033H15.9168V5.00033C15.9168 4.72418 15.693 4.50033 15.4168 4.50033H13.3335H6.66683ZM15.9168 8.25033H4.0835V15.8337C4.0835 16.1098 4.30735 16.3337 4.5835 16.3337H15.4168C15.693 16.3337 15.9168 16.1098 15.9168 15.8337V8.25033Z" fill="currentColor" />
        </svg>
        <input class="h-9 w-40 cursor-pointer rounded-lg border border-gray-200 bg-white ps-9 pe-3 text-sm font-medium text-gray-700 shadow-theme-xs outline-none hover:bg-gray-50 focus:border-brand-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50" ref="datepickerEl" type="text" placeholder="Select date" readonly />
      </div>
    </div>
  </div>

  <div class="custom-scrollbar max-w-full overflow-x-auto">
    <div class="min-w-250 xl:min-w-full">
      <AppChart :series="series" :chart="chart" :colors="colors" :stroke="stroke" :fill="fill" :markers="markers" :grid="grid" :dataLabels="dataLabels" :tooltip="tooltip" :xaxis="xaxis" :yaxis="yaxis" :legend="legend" />
    </div>
  </div>
</div>
</template>
