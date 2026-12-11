<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ProductTab = 'daily' | 'online' | 'new';
interface Invoice {
  id: string;
  date: string;
  user: string;
  amount: string;
  status: 'Complete' | 'Pending' | 'Cancelled';
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const overviewMetrics = ref([
    { label: 'Total Revenue', value: '$200,45.87', change: '+2.5%', positive: true },
    { label: 'Active Users', value: '9,528', change: '+ 9.5%', positive: true },
    { label: 'Customer Lifetime Value', value: '$849.54', change: '-1.6%', positive: false },
    { label: 'Customer Acquisition Cost', value: '9,528', change: '+3.5%', positive: true },
  ])
const productTabs = ref<{ id: ProductTab; label: string }[]>([
    { id: 'daily', label: 'Daily Sales' },
    { id: 'online', label: 'Online Sales' },
    { id: 'new', label: 'New Users' },
  ])
const selectedTab = ref<ProductTab>('daily')
const productMenuOpen = ref(false)
const activitiesMenuOpen = ref(false)
const invoices = ref<Invoice[]>([
    { id: '#DF429', date: 'April 28, 2016', user: 'Jenny Wilson', amount: '$473.85', status: 'Complete' },
    { id: '#HTY274', date: 'October 30, 2017', user: 'Wade Warren', amount: '$293.01', status: 'Complete' },
    { id: '#LKE600', date: 'May 29, 2017', user: 'Darlene Robertson', amount: '$782.01', status: 'Pending' },
    { id: '#HRP447', date: 'May 20, 2015', user: 'Arlene McCoy', amount: '$202.87', status: 'Cancelled' },
    { id: '#WRH647', date: 'March 13, 2014', user: 'Bessie Cooper', amount: '$490.51', status: 'Complete' },
  ])
const activities = ref([
    { name: 'Francisco Grbbs', code: 'PQ-4491C', time: 'Just Now', image: '/images/user/user-01.jpg', invoice: true },
    { name: 'Courtney Henry', code: 'HK-234G', time: '15 minutes ago', image: '/images/user/user-03.jpg', invoice: false },
    { name: 'Bessie Cooper', code: 'LH-2891C', time: '5 months ago', image: '/images/user/user-04.jpg', invoice: false },
    { name: 'Theresa Web', code: 'CK-125NH', time: '2 weeks ago', image: '/images/user/user-05.jpg', invoice: false },
  ])
const churnSeries = ref<any>([
    { name: 'Churn Rate', data: [4.5, 4.2, 4.6, 4.3, 4.1, 4.2, 4.26] },
  ])
const churnChart = ref<any>({
    type: 'area',
    height: 60,
    sparkline: { enabled: true },
    animations: { enabled: true, speed: 800 },
    toolbar: { show: false },
  })
const churnColors = ref(['#ef4444'])
const churnStroke = ref<any>({ curve: 'smooth', width: 2 })
const churnFill = ref<any>({
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.6, opacityTo: 0.1, stops: [0, 100] },
  })
const churnTooltip = ref<any>({
    fixed: { enabled: false },
    x: { show: false },
    y: { formatter: (value: number) => `${value.toFixed(2)}%` },
    marker: { show: false },
  })
const growthSeries = ref<any>([
    { name: 'Revenue', data: [12500, 14000, 15500, 14800, 16200, 17500, 18200] },
  ])
const growthChart = ref<any>({
    type: 'area',
    height: 60,
    sparkline: { enabled: true },
    animations: { enabled: true, speed: 800 },
    toolbar: { show: false },
  })
const growthColors = ref(['#10b981'])
const growthStroke = ref<any>({ curve: 'smooth', width: 2 })
const growthFill = ref<any>({
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.6, opacityTo: 0.1, stops: [0, 100] },
  })
const growthTooltip = ref<any>({
    fixed: { enabled: false },
    x: { show: false },
    y: { formatter: (value: number) => `$${value.toLocaleString()}` },
    marker: { show: false },
  })
const funnelSeries = ref<any>([
    { name: 'Ad Impressions', data: [44, 55, 41, 67, 22, 43, 55, 41] },
    { name: 'Website Session', data: [13, 23, 20, 8, 13, 27, 13, 23] },
    { name: 'App Download', data: [11, 17, 15, 15, 21, 14, 18, 20] },
    { name: 'New Users', data: [21, 7, 25, 13, 22, 8, 18, 20] },
  ])
const funnelColors = ref(['#2a31d8', '#465fff', '#7592ff', '#c2d6ff'])
const funnelChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    stacked: true,
    height: 315,
    toolbar: { show: false },
    zoom: { enabled: false },
  })
const funnelPlotOptions = ref<any>({
    bar: {
      horizontal: false,
      columnWidth: '39%',
      borderRadius: 10,
      borderRadiusApplication: 'end',
    },
  })
const funnelDataLabels = ref<any>({ enabled: false })
const funnelXAxis = ref<any>({
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'],
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const funnelLegend = ref<any>({
    show: true,
    position: 'top',
    horizontalAlign: 'left',
    fontFamily: 'Outfit',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 5, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 0 },
  })
const funnelYAxis = ref<any>({ title: { text: '' } })
const funnelGrid = ref<any>({ yaxis: { lines: { show: true } } })
const funnelFill = ref<any>({ opacity: 1 })
const funnelTooltip = ref<any>({
    x: { show: false },
    y: { formatter: (value: number) => `${value}` },
  })
const dailySaleSeries = ref<any>([
    { name: 'Sales', data: [168, 385, 201, 298, 187, 195, 160] },
  ])
const dailySaleChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    height: 200,
    toolbar: { show: false },
  })
const dailySaleColors = ref(['#465fff'])
const dailySalePlotOptions = ref<any>({
    bar: { horizontal: false, columnWidth: '50%', borderRadius: 5, borderRadiusApplication: 'end' },
  })
const dailySaleDataLabels = ref<any>({ enabled: false })
const dailySaleStroke = ref<any>({ show: true, width: 4, colors: ['transparent'] })
const dailySaleFill = ref<any>({ opacity: 1 })
const dailySaleTooltip = ref<any>({
    x: { show: false },
    y: { formatter: (value: number) => `${value}` },
  })
const onlineSaleSeries = ref<any>([
    { name: 'Sales', data: [180, 190, 170, 160, 175, 165, 170] },
    { name: 'Revenue', data: [40, 30, 50, 40, 55, 40, 70] },
  ])
const onlineSaleChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 200,
    type: 'area',
    toolbar: { show: false },
    zoom: { enabled: true, allowMouseWheelZoom: false },
  })
const onlineSaleColors = ref(['#465FFF', '#9CB9FF'])
const onlineSaleStroke = ref<any>({ curve: 'smooth', width: 2 })
const onlineSaleFill = ref<any>({
    type: 'gradient',
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const onlineSaleMarkers = ref<any>({ size: 0 })
const onlineSaleDataLabels = ref<any>({ enabled: false })
const newUserSeries = ref<any>([
    { name: 'Sales', data: [180, 190, 170, 160, 175, 165, 170] },
    { name: 'Revenue', data: [40, 30, 50, 40, 55, 40, 100] },
  ])
const newUserChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 200,
    type: 'area',
    toolbar: { show: false },
    zoom: { enabled: false },
  })
const newUserColors = ref(['#465FFF', '#9CB9FF'])
const newUserStroke = ref<any>({ curve: 'straight', width: 2 })
const newUserFill = ref<any>({
    type: 'gradient',
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const newUserMarkers = ref<any>({ size: 0, strokeColors: '#fff', strokeWidth: 2, hover: { size: 6 } })
const newUserDataLabels = ref<any>({ enabled: false })
const salesXAxis = ref<any>({
    type: 'category',
    categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    axisBorder: { show: false },
    axisTicks: { show: false },
    tooltip: { enabled: false },
  })
const salesYAxis = ref<any>({
    labels: { style: { fontSize: '12px', colors: ['#6B7280'] } },
    title: { text: '', style: { fontSize: '0px' } },
  })
const salesGrid = ref<any>({
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
  })
const salesTooltip = ref<any>({ x: { format: 'dd MMM yyyy' } })
function invoiceColor(status: Invoice['status']): 'success' | 'warning' | 'error' {
    if (status === 'Complete') return 'success';
    if (status === 'Pending') return 'warning';
    return 'error';
  }
function metricClasses(index: number): string[] {
    const classes = ['border-b border-gray-200 px-6 py-5 dark:border-gray-800'];
    if (index === 0) classes.push('sm:border-e', 'xl:border-b-0', 'xl:border-e');
    if (index === 1) classes.push('xl:border-b-0', 'xl:border-e');
    if (index === 2) classes.push('sm:border-b-0', 'sm:border-e');
    return classes;
  }
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppDropdown from '@/shared/components/ui/dropdown/Dropdown.vue'
import { vClickOutside } from '@/core/directives/clickOutside'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="SaaS" />

      <div class="space-y-5 sm:space-y-6">
        <!-- Overview metrics -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
          <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Overview</h3>
          </div>

          <div class="grid rounded-2xl border border-gray-200 bg-white sm:grid-cols-2 xl:grid-cols-4 dark:border-gray-800 dark:bg-gray-900">
            <template v-for="(metric, index) in overviewMetrics" :key="metric.label">
              <div :class="(metricClasses(index))">
                <span class="text-sm text-gray-500 dark:text-gray-400">{{ metric.label }}</span>
                <div class="mt-2 flex items-end gap-3">
                  <h4 class="text-title-xs font-bold text-gray-800 sm:text-title-sm dark:text-white/90">
                    {{ metric.value }}
                  </h4>
                  <span :class="['flex items-center gap-1 rounded-full py-0.5 pe-2.5 ps-2 text-sm font-medium', (metric.positive
                      ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500')]">
                    {{ metric.change }}
                  </span>
                </div>
              </div>
            </template></div>
        </div>

        <div class="gap-6 space-y-5 sm:space-y-6 xl:grid xl:grid-cols-12 xl:space-y-0">
          <div class="xl:col-span-7 2xl:col-span-8">
            <div class="space-y-5 sm:space-y-6">
              <!-- Churn + Growth -->
              <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                  <div class="mb-6 flex justify-between">
                    <div>
                      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Churn Rate</h3>
                      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">Downgrade to Free plan</p>
                    </div>
                  </div>
                  <div class="flex justify-between">
                    <div>
                      <h3 class="text-title-xs font-semibold text-gray-800 dark:text-white/90">4.26%</h3>
                      <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
                        <span class="me-1 inline-block text-error-500">0.31%</span>
                        than last Week
                      </p>
                    </div>
                    <div class="max-w-full">
                      <AppChart class="block h-12 w-24" :series="churnSeries" :chart="churnChart" :colors="churnColors" :stroke="churnStroke" :fill="churnFill" :tooltip="churnTooltip"></AppChart>
                    </div>
                  </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                  <div class="mb-6 flex justify-between">
                    <div>
                      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">User Growth</h3>
                      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">New signups website + mobile</p>
                    </div>
                  </div>
                  <div class="flex justify-between">
                    <div>
                      <h3 class="text-title-xs font-semibold text-gray-800 dark:text-white/90">3,768</h3>
                      <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
                        <span class="me-1 inline-block text-success-600">+3.85%</span>
                        than last Week
                      </p>
                    </div>
                    <div class="max-w-full">
                      <AppChart class="block h-12 w-24" :series="growthSeries" :chart="growthChart" :colors="growthColors" :stroke="growthStroke" :fill="growthFill" :tooltip="growthTooltip"></AppChart>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Funnel -->
              <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-6 flex justify-between">
                  <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Conversion Funnel</h3>
                </div>
                <div class="custom-scrollbar overflow-x-auto ps-2">
                  <div class="-ms-5 min-w-[700px] xl:min-w-full">
                    <AppChart :series="funnelSeries" :chart="funnelChart" :colors="funnelColors" :plotOptions="funnelPlotOptions" :dataLabels="funnelDataLabels" :xaxis="funnelXAxis" :legend="funnelLegend" :yaxis="funnelYAxis" :grid="funnelGrid" :fill="funnelFill" :tooltip="funnelTooltip"></AppChart>
                  </div>
                </div>
              </div>

              <!-- Invoices -->
              <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="px-6 py-4">
                  <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Recent Invoices</h3>
                </div>
                <div class="custom-scrollbar overflow-x-auto">
                  <table class="min-w-full">
                    <thead>
                      <tr class="bg-gray-50 dark:bg-gray-900">
                        <th class="whitespace-nowrap px-6 py-4 text-start text-sm font-medium text-gray-500 dark:text-gray-400">Serial No:</th>
                        <th class="whitespace-nowrap px-6 py-4 text-start text-sm font-medium text-gray-500 dark:text-gray-400">Close Date</th>
                        <th class="whitespace-nowrap px-6 py-4 text-start text-sm font-medium text-gray-500 dark:text-gray-400">User</th>
                        <th class="whitespace-nowrap px-6 py-4 text-start text-sm font-medium text-gray-500 dark:text-gray-400">Amount</th>
                        <th class="whitespace-nowrap px-6 py-4 text-start text-sm font-medium text-gray-500 dark:text-gray-400">Status</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                      <template v-for="invoice in invoices" :key="invoice.id">
                        <tr>
                          <td class="whitespace-nowrap px-6 py-4 text-start text-sm text-gray-700 dark:text-gray-400">{{ invoice.id }}</td>
                          <td class="whitespace-nowrap px-6 py-4 text-start text-sm text-gray-700 dark:text-gray-400">{{ invoice.date }}</td>
                          <td class="whitespace-nowrap px-6 py-4 text-start text-sm text-gray-700 dark:text-gray-400">{{ invoice.user }}</td>
                          <td class="whitespace-nowrap px-6 py-4 text-start text-sm text-gray-700 dark:text-gray-400">{{ invoice.amount }}</td>
                          <td class="px-6 py-4 text-start">
                            <app-badge size="sm" :color="invoiceColor(invoice.status)">
                              {{ invoice.status }}
                            </app-badge>
                          </td>
                        </tr>
                      </template></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <div class="space-y-5 sm:space-y-6 xl:col-span-5 2xl:col-span-4">
            <!-- Product performance -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
              <div class="mb-6 flex justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Product Performance</h3>

                <div class="relative inline-block" v-click-outside="{ active: productMenuOpen, handler: () => { productMenuOpen = false } }">
                  <button class="dropdown-toggle text-gray-400 hover:text-gray-700 dark:hover:text-gray-300" type="button" aria-label="Product performance options" @click="productMenuOpen = !productMenuOpen">
                    <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <circle cx="5" cy="12" r="2" />
                      <circle cx="12" cy="12" r="2" />
                      <circle cx="19" cy="12" r="2" />
                    </svg>
                  </button>

                  <app-dropdown :isOpen="productMenuOpen" className="w-40 p-2" @close="productMenuOpen = false">
                    <button class="flex w-full rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" type="button" @click="productMenuOpen = false">
                      View More
                    </button>
                    <button class="flex w-full rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" type="button" @click="productMenuOpen = false">
                      Delete
                    </button>
                  </app-dropdown>
                </div>
              </div>

              <!-- Tabs -->
              <div class="flex w-full items-center gap-0.5 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
                <template v-for="tab in productTabs" :key="tab.id">
                  <button :class="['w-full rounded-md px-3 py-2 text-sm font-medium hover:text-gray-900 dark:hover:text-white', (selectedTab === tab.id
                      ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white'
                      : 'text-gray-500 dark:text-gray-400')]" type="button" @click="selectedTab = tab.id">
                    {{ tab.label }}
                  </button>
                </template></div>

              <div class="mt-4">
                <template v-if="selectedTab === 'daily'">
                    <div class="space-y-4">
                      <div class="grid grid-cols-2 justify-between gap-10 divide-x divide-gray-100 rounded-xl border border-gray-100 bg-white py-4 dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-800/[0.03]">
                        <div class="px-5">
                          <span class="block text-sm text-gray-500 dark:text-gray-400">Digital Product</span>
                          <div class="mt-1 flex items-center gap-2">
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-success-50 text-success-600 dark:bg-success-500/15">
                              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.56 1.62a.75.75 0 0 1 1.09 0l3 3a.75.75 0 1 1-1.06 1.06L6.87 3.93v6.2a.75.75 0 0 1-1.5 0V3.93L3.66 5.65a.75.75 0 1 1-1.06-1.06l3-2.97Z" fill="currentColor" />
                              </svg>
                            </span>
                            <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">790</h4>
                          </div>
                        </div>
                        <div class="px-5">
                          <span class="block text-sm text-gray-500 dark:text-gray-400">Physical Product</span>
                          <div class="mt-1 flex items-center gap-2">
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-error-50 text-error-600 dark:bg-error-500/15">
                              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.31 10.38a.75.75 0 0 0 1.09 0l3-3a.75.75 0 1 0-1.06-1.06L6.62 8.07V1.88a.75.75 0 0 0-1.5 0v6.19L3.4 6.35a.75.75 0 1 0-1.06 1.06l2.97 2.97Z" fill="currentColor" />
                              </svg>
                            </span>
                            <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">572</h4>
                          </div>
                        </div>
                      </div>

                      <div class="rounded-xl border border-gray-100 px-5 py-4 dark:border-gray-800">
                        <div class="mb-3 flex items-start justify-between">
                          <div>
                            <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Average Daily Sales</span>
                            <h3 class="text-2xl font-semibold text-gray-800 dark:text-white/90">$2,950</h3>
                          </div>
                          <span class="flex items-center gap-1 rounded-full bg-error-50 py-0.5 pe-2.5 ps-2 text-sm font-medium text-error-600 dark:bg-error-500/15 dark:text-error-500">
                            0.52%
                          </span>
                        </div>
                        <div class="overflow-x-auto">
                          <AppChart :series="dailySaleSeries" :chart="dailySaleChart" :colors="dailySaleColors" :plotOptions="dailySalePlotOptions" :dataLabels="dailySaleDataLabels" :stroke="dailySaleStroke" :xaxis="salesXAxis" :grid="salesGrid" :fill="dailySaleFill" :tooltip="dailySaleTooltip"></AppChart>
                        </div>
                      </div>
                    </div>
                  </template><template v-else-if="selectedTab === 'online'">
                    <div class="space-y-4">
                      <div class="grid grid-cols-2 justify-between gap-10 divide-x divide-gray-100 rounded-xl border border-gray-100 py-4 dark:divide-gray-800 dark:border-gray-800">
                        <div class="px-5">
                          <span class="block text-sm text-gray-500 dark:text-gray-400">Digital Product</span>
                          <div class="mt-1 flex items-center gap-2">
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-success-50 text-success-600 dark:bg-success-500/15">
                              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.56 1.62a.75.75 0 0 1 1.09 0l3 3a.75.75 0 1 1-1.06 1.06L6.87 3.93v6.2a.75.75 0 0 1-1.5 0V3.93L3.66 5.65a.75.75 0 1 1-1.06-1.06l3-2.97Z" fill="currentColor" />
                              </svg>
                            </span>
                            <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">8,490</h4>
                          </div>
                        </div>
                        <div class="px-5">
                          <span class="block text-sm text-gray-500 dark:text-gray-400">Physical Product</span>
                          <div class="mt-1 flex items-center gap-2">
                            <span class="inline-flex size-5 items-center justify-center rounded-full bg-error-50 text-error-600 dark:bg-error-500/15">
                              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M5.31 10.38a.75.75 0 0 0 1.09 0l3-3a.75.75 0 1 0-1.06-1.06L6.62 8.07V1.88a.75.75 0 0 0-1.5 0v6.19L3.4 6.35a.75.75 0 1 0-1.06 1.06l2.97 2.97Z" fill="currentColor" />
                              </svg>
                            </span>
                            <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">950</h4>
                          </div>
                        </div>
                      </div>

                      <div class="rounded-xl border border-gray-100 px-5 py-4 dark:border-gray-800">
                        <div class="mb-3 flex items-start justify-between">
                          <div>
                            <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Online Sales</span>
                            <h3 class="text-2xl font-semibold text-gray-800 dark:text-white/90">$59,410</h3>
                          </div>
                          <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 pe-2.5 ps-2 text-sm font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">
                            0.52%
                          </span>
                        </div>
                        <div class="custom-scrollbar max-w-full overflow-x-auto">
                          <AppChart :series="onlineSaleSeries" :chart="onlineSaleChart" :colors="onlineSaleColors" :stroke="onlineSaleStroke" :fill="onlineSaleFill" :markers="onlineSaleMarkers" :grid="salesGrid" :dataLabels="onlineSaleDataLabels" :tooltip="salesTooltip" :xaxis="salesXAxis" :yaxis="salesYAxis"></AppChart>
                        </div>
                      </div>
                    </div>
                  </template><template v-else-if="selectedTab === 'new'">
                    <div class="space-y-4">
                      <div class="grid grid-cols-2 justify-between gap-4 rounded-xl border border-gray-100 py-4 dark:border-gray-800">
                        <div class="px-5">
                          <div class="flex -space-x-3">
                            <img class="size-12 rounded-full ring-2 ring-white dark:ring-gray-800/90" src="/images/user/user-01.jpg" alt="User 1" />
                            <img class="size-12 rounded-full ring-2 ring-white dark:ring-gray-800/90" src="/images/user/user-02.jpg" alt="User 2" />
                            <img class="size-12 rounded-full ring-2 ring-white dark:ring-gray-800/90" src="/images/user/user-03.jpg" alt="User 3" />
                            <div class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-medium text-gray-700 ring-2 ring-white dark:ring-gray-800/90">
                              10+
                            </div>
                          </div>
                        </div>
                        <div class="px-5">
                          <span class="block text-sm text-gray-500 dark:text-gray-400">Added last month</span>
                          <div class="mt-1 flex items-center gap-2">
                            <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">8,490</h4>
                          </div>
                        </div>
                      </div>

                      <div class="rounded-xl border border-gray-100 px-5 py-4 dark:border-gray-800">
                        <div class="mb-3 flex items-start justify-between">
                          <div>
                            <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Total New Users</span>
                            <h3 class="text-2xl font-semibold text-gray-800 dark:text-white/90">5.9K</h3>
                          </div>
                          <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 pe-2.5 ps-2 text-sm font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">
                            0.52%
                          </span>
                        </div>
                        <AppChart :series="newUserSeries" :chart="newUserChart" :colors="newUserColors" :stroke="newUserStroke" :fill="newUserFill" :markers="newUserMarkers" :grid="salesGrid" :dataLabels="newUserDataLabels" :tooltip="salesTooltip" :xaxis="salesXAxis" :yaxis="salesYAxis"></AppChart>
                      </div>
                    </div>
                  </template>
              </div>
            </div>

            <!-- Activities -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
              <div class="mb-6 flex justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Activities</h3>

                <div class="relative inline-block" v-click-outside="{ active: activitiesMenuOpen, handler: () => { activitiesMenuOpen = false } }">
                  <button class="dropdown-toggle text-gray-400 hover:text-gray-700 dark:hover:text-gray-300" type="button" aria-label="Activities options" @click="activitiesMenuOpen = !activitiesMenuOpen">
                    <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <circle cx="5" cy="12" r="2" />
                      <circle cx="12" cy="12" r="2" />
                      <circle cx="19" cy="12" r="2" />
                    </svg>
                  </button>

                  <app-dropdown :isOpen="activitiesMenuOpen" className="w-40 p-2" @close="activitiesMenuOpen = false">
                    <button class="flex w-full rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" type="button" @click="activitiesMenuOpen = false">
                      View More
                    </button>
                    <button class="flex w-full rounded-lg px-3 py-2 text-start font-normal text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300" type="button" @click="activitiesMenuOpen = false">
                      Delete
                    </button>
                  </app-dropdown>
                </div>
              </div>

              <div class="relative">
                <div class="absolute start-5 top-6 bottom-10 w-px bg-gray-200 dark:bg-gray-800"></div>

                <template v-for="(activity, index) in activities" :key="activity.name">
                  <div :class="['relative flex', { 'mb-6': !(index === activities.length - 1) }]">
                    <div class="z-10 shrink-0">
                      <img class="size-10 rounded-full object-cover ring-4 ring-white dark:ring-gray-800" :src="activity.image" :alt="activity.name" />
                    </div>
                    <div class="ms-4">
                      <template v-if="activity.invoice">
                        <div class="mb-1 flex items-center gap-1">
                          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                            <path d="M9 5.06h5.06l-1.48 3.29a.9.9 0 0 0 0 .92l1.48 3.29H10.13a1.13 1.13 0 0 1-1.13-1.13v-.56M3.94 10.88H9M3.94 3.38h3.94c.62 0 1.12.5 1.12 1.12v6.38M3.94 15.94V2.06" stroke="#12B76A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                          </svg>
                          <p class="text-theme-xs font-medium text-success-500">New invoice</p>
                        </div>
                      </template>
                      <div class="flex items-baseline">
                        <h3 class="text-theme-sm font-medium text-gray-800 dark:text-white/90">{{ activity.name }}</h3>
                        <span class="ms-2 text-theme-sm font-normal text-gray-500 dark:text-gray-400">created invoice</span>
                      </div>
                      <p class="text-theme-sm font-normal text-gray-500 dark:text-gray-400">{{ activity.code }}</p>
                      <p class="mt-1 text-theme-xs text-gray-400">{{ activity.time }}</p>
                    </div>
                  </div>
                </template></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  
</template>
