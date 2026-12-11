<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface AnalyticsMetric {
  id: number;
  title: string;
  value: string;
  change: string;
  color: 'success' | 'error' | 'warning';
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const metrics = ref<AnalyticsMetric[]>([
    { id: 1, title: 'Unique Visitors', value: '24.7K', change: '+20%', color: 'success' },
    { id: 2, title: 'Total Pageviews', value: '55.9K', change: '+4%', color: 'success' },
    { id: 3, title: 'Bounce Rate', value: '54%', change: '-1.59%', color: 'error' },
    { id: 4, title: 'Visit Duration', value: '2m 56s', change: '+7%', color: 'success' },
  ])
const topChannels = ref([
    { name: 'Google', value: '4.7K' },
    { name: 'Facebook', value: '3.4K' },
    { name: 'Threads', value: '2.9K' },
    { name: 'Google', value: '1.5K' },
  ])
const topPages = ref([
    { name: 'tailadmin.com', value: '4.7K' },
    { name: 'preview.tailadmin.com', value: '3.4K' },
    { name: 'docs.tailadmin.com', value: '2.9K' },
    { name: 'tailadmin.com/components', value: '1.5K' },
  ])
const recentOrders = ref([
    { name: 'TailGrids', category: 'UI Kits', country: '/images/country/country-01.svg', cr: 'Dashboard', value: '12,499' },
    { name: 'GrayGrids', category: 'Templates', country: '/images/country/country-02.svg', cr: 'Dashboard', value: '5,498' },
    { name: 'Uideck', category: 'Templates', country: '/images/country/country-03.svg', cr: 'Dashboard', value: '4,621' },
    { name: 'FormBold', category: 'SaaS', country: '/images/country/country-04.svg', cr: 'Dashboard', value: '13,843' },
    { name: 'NextAdmin', category: 'Templates', country: '/images/country/country-05.svg', cr: 'Dashboard', value: '7,523' },
    { name: 'Form Builder', category: 'Templates', country: '/images/country/country-06.svg', cr: 'Dashboard', value: '1,377' },
    { name: 'AyroUI', category: 'Templates', country: '/images/country/country-07.svg', cr: 'Dashboard', value: '599' },
  ])
const analyticsBarSeries = ref<any>([
    {
      name: 'Sales',
      data: [
        168, 385, 201, 298, 187, 195, 291, 110, 215, 390, 280, 112, 123, 212,
        270, 190, 310, 115, 90, 380, 112, 223, 292, 170, 290, 110, 115, 290,
        380, 312,
      ],
    },
  ])
const analyticsBarChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    height: 350,
    toolbar: { show: false },
  })
const analyticsBarColors = ref(['#465fff'])
const analyticsBarPlotOptions = ref<any>({
    bar: {
      horizontal: false,
      columnWidth: '45%',
      borderRadius: 5,
      borderRadiusApplication: 'end',
    },
  })
const analyticsBarDataLabels = ref<any>({ enabled: false })
const analyticsBarStroke = ref<any>({ show: true, width: 4, colors: ['transparent'] })
const analyticsBarXAxis = ref<any>({
    categories: Array.from({ length: 30 }, (_, index) => String(index + 1)),
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const analyticsBarLegend = ref<any>({
    show: true,
    position: 'top',
    horizontalAlign: 'left',
    fontFamily: 'Outfit',
  })
const analyticsBarGrid = ref<any>({ yaxis: { lines: { show: true } } })
const analyticsBarFill = ref<any>({ opacity: 1 })
const analyticsBarTooltip = ref<any>({
    x: { show: false },
    y: { formatter: (value: number) => `${value}` },
  })
const activeUsersSeries = ref<any>([
    {
      name: 'Sales',
      data: [180, 181, 182, 184, 183, 182, 181, 182, 183, 185, 186, 183],
    },
  ])
const activeUsersChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 140,
    type: 'area',
    toolbar: { show: false },
  })
const activeUsersColors = ref(['#465FFF'])
const activeUsersFill = ref<any>({
    type: 'gradient',
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const activeUsersStroke = ref<any>({ curve: 'smooth', width: 2 })
const activeUsersMarkers = ref({ size: 0 })
const activeUsersGrid = ref<any>({
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: false } },
  })
const activeUsersDataLabels = ref<any>({ enabled: false })
const activeUsersTooltip = ref<any>({ x: { format: 'dd MMM yyyy' } })
const activeUsersXAxis = ref<any>({
    type: 'category',
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: { show: false },
  })
const activeUsersYAxis = ref<any>({ labels: { show: false } })
const activeUsersLegend = ref<any>({ show: false })
const acquisitionSeries = ref<any>([
    { name: 'Direct', data: [44, 55, 41, 67, 22, 43, 55, 41] },
    { name: 'Referral', data: [13, 23, 20, 8, 13, 27, 13, 23] },
    { name: 'Organic Search', data: [11, 17, 15, 15, 21, 14, 18, 20] },
    { name: 'Social', data: [21, 7, 25, 13, 22, 8, 18, 20] },
  ])
const acquisitionChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    stacked: true,
    height: 315,
    toolbar: { show: false },
    zoom: { enabled: false },
  })
const acquisitionColors = ref(['#2a31d8', '#465fff', '#7592ff', '#c2d6ff'])
const acquisitionPlotOptions = ref<any>({
    bar: {
      horizontal: false,
      columnWidth: '39%',
      borderRadius: 10,
      borderRadiusApplication: 'end',
    },
  })
const acquisitionDataLabels = ref<any>({ enabled: false })
const acquisitionXAxis = ref<any>({
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'],
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const acquisitionLegend = ref<any>({
    show: true,
    position: 'top',
    horizontalAlign: 'left',
    fontFamily: 'Outfit',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 5, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 0 },
  })
const acquisitionGrid = ref<any>({ yaxis: { lines: { show: true } } })
const acquisitionFill = ref<any>({ opacity: 1 })
const acquisitionTooltip = ref<any>({
    x: { show: false },
    y: { formatter: (value: number) => `${value}` },
  })
const sessionSeries = ref<number[]>([45, 65, 25])
const sessionChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'donut',
    width: '100%',
    height: 290,
    animations: { enabled: false },
  })
const sessionColors = ref(['#3641f5', '#7592ff', '#dde9ff'])
const sessionLabels = ref(['Desktop', 'Mobile', 'Tablet'])
const sessionPlotOptions = ref<any>({
    pie: { donut: { size: '65%', background: 'transparent' } },
  })
const sessionDataLabels = ref<any>({ enabled: false })
const sessionLegend = ref<any>({
    show: true,
    position: 'bottom',
    horizontalAlign: 'center',
    fontFamily: 'Outfit',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 4, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 0 },
  })
const sessionStroke = ref<any>({ show: false, width: 4 })
const sessionTooltip = ref<any>({ enabled: false })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppChartTab from '@/shared/components/common/chart-tab/ChartTab.vue'
import AppDemographicCard from '@/pages/dashboard/components/ecommerce/demographic-card/DemographicCard.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Analytics" />

      <div class="grid grid-cols-12 gap-4 md:gap-6">
        <!-- Metrics -->
        <div class="col-span-12">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
            <template v-for="metric in metrics" :key="metric.id">
              <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                <p class="text-theme-sm text-gray-500 dark:text-gray-400">{{ metric.title }}</p>
                <div class="mt-3 flex items-end justify-between">
                  <h4 class="text-2xl font-bold text-gray-800 dark:text-white/90">{{ metric.value }}</h4>
                  <div class="flex items-center gap-1">
                    <app-badge :color="metric.color">
                      <span class="text-xs">{{ metric.change }}</span>
                    </app-badge>
                    <span class="text-theme-xs text-gray-500 dark:text-gray-400">Vs last month</span>
                  </div>
                </div>
              </div>
            </template></div>
        </div>

        <!-- Analytics bar chart -->
        <div class="col-span-12">
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-start justify-between gap-5">
              <div>
                <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">Analytics</h3>
                <span class="block text-theme-sm text-gray-500 dark:text-gray-400">
                  Visitor analytics of last 30 days
                </span>
              </div>
              <app-chart-tab />
            </div>

            <div class="custom-scrollbar max-w-full overflow-x-auto">
              <div class="-ms-5 min-w-[1300px] ps-2 xl:min-w-full">
                <AppChart :series="analyticsBarSeries" :chart="analyticsBarChart" :colors="analyticsBarColors" :plotOptions="analyticsBarPlotOptions" :dataLabels="analyticsBarDataLabels" :stroke="analyticsBarStroke" :xaxis="analyticsBarXAxis" :legend="analyticsBarLegend" :grid="analyticsBarGrid" :fill="analyticsBarFill" :tooltip="analyticsBarTooltip"></AppChart>
              </div>
            </div>
          </div>
        </div>

        <!-- Top channel + pages -->
        <div class="col-span-12 xl:col-span-7">
          <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Top Channels</h3>
              <div class="my-6">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                  <span class="text-theme-xs text-gray-400">Source</span>
                  <span class="text-theme-xs text-gray-400">Visitors</span>
                </div>
                <template v-for="row in topChannels" :key="row.name">
                  <div class="flex items-center justify-between border-b border-gray-100 py-3 dark:border-gray-800">
                    <span class="text-theme-sm text-gray-500 dark:text-gray-400">{{ row.name }}</span>
                    <span class="text-theme-sm text-gray-500 dark:text-gray-400">{{ row.value }}</span>
                  </div>
                </template></div>
              <a class="flex justify-center gap-2 rounded-lg border border-gray-300 bg-white p-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" href="/">
                Channels Report
              </a>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Top Pages</h3>
              <div class="my-6">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                  <span class="text-theme-xs text-gray-400">Source</span>
                  <span class="text-theme-xs text-gray-400">Pageview</span>
                </div>
                <template v-for="row in topPages" :key="row.name">
                  <div class="flex items-center justify-between border-b border-gray-100 py-3 dark:border-gray-800">
                    <span class="truncate text-theme-sm text-gray-500 dark:text-gray-400">{{ row.name }}</span>
                    <span class="text-theme-sm text-gray-500 dark:text-gray-400">{{ row.value }}</span>
                  </div>
                </template></div>
              <a class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white p-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" href="/">
                Channels Report
              </a>
            </div>
          </div>
        </div>

        <!-- Active users -->
        <div class="col-span-12 xl:col-span-5">
          <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Active Users</h3>
            <div class="mt-6 flex items-end gap-1.5">
              <div class="flex items-center gap-2.5">
                <div class="flex size-5 items-center justify-center rounded-full bg-error-500/10">
                  <div class="size-1.5 rounded-full bg-error-500"></div>
                </div>
                <span class="text-title-sm font-semibold text-gray-800 dark:text-white/90">364</span>
              </div>
              <span class="mb-1 block text-theme-sm text-gray-500 dark:text-gray-400">Live visitors</span>
            </div>

            <div class="my-5 min-h-[155px] rounded-xl bg-gray-50 dark:bg-gray-900">
              <AppChart :series="activeUsersSeries" :chart="activeUsersChart" :colors="activeUsersColors" :fill="activeUsersFill" :stroke="activeUsersStroke" :markers="activeUsersMarkers" :grid="activeUsersGrid" :dataLabels="activeUsersDataLabels" :tooltip="activeUsersTooltip" :xaxis="activeUsersXAxis" :yaxis="activeUsersYAxis" :legend="activeUsersLegend"></AppChart>
            </div>

            <div class="flex items-center justify-center gap-6">
              <div class="text-center">
                <p class="text-lg font-semibold text-gray-800 dark:text-white/90">224</p>
                <p class="mt-0.5 text-theme-xs text-gray-500 dark:text-gray-400">Avg. Daily</p>
              </div>
              <div class="h-11 w-px bg-gray-200 dark:bg-gray-800"></div>
              <div class="text-center">
                <p class="text-lg font-semibold text-gray-800 dark:text-white/90">1.4K</p>
                <p class="mt-0.5 text-theme-xs text-gray-500 dark:text-gray-400">Avg. Weekly</p>
              </div>
              <div class="h-11 w-px bg-gray-200 dark:bg-gray-800"></div>
              <div class="text-center">
                <p class="text-lg font-semibold text-gray-800 dark:text-white/90">22.1K</p>
                <p class="mt-0.5 text-theme-xs text-gray-500 dark:text-gray-400">Avg. Monthly</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Acquisition -->
        <div class="col-span-12 xl:col-span-7">
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">Acquisition Channels</h3>
            <div class="custom-scrollbar max-w-full overflow-x-auto">
              <div class="-ms-5 min-w-[700px] ps-2 xl:min-w-full">
                <AppChart :series="acquisitionSeries" :chart="acquisitionChart" :colors="acquisitionColors" :plotOptions="acquisitionPlotOptions" :dataLabels="acquisitionDataLabels" :xaxis="acquisitionXAxis" :legend="acquisitionLegend" :grid="acquisitionGrid" :fill="acquisitionFill" :tooltip="acquisitionTooltip"></AppChart>
              </div>
            </div>
          </div>
        </div>

        <!-- Sessions -->
        <div class="col-span-12 xl:col-span-5">
          <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-9 text-lg font-semibold text-gray-800 dark:text-white/90">Sessions By Device</h3>
            <div class="mx-auto flex justify-center">
              <AppChart :series="sessionSeries" :chart="sessionChart" :colors="sessionColors" :labels="sessionLabels" :plotOptions="sessionPlotOptions" :dataLabels="sessionDataLabels" :legend="sessionLegend" :stroke="sessionStroke" :tooltip="sessionTooltip"></AppChart>
            </div>
          </div>
        </div>

        <!-- Demographic -->
        <div class="col-span-12 xl:col-span-5">
          <app-demographic-card />
        </div>

        <!-- Recent orders -->
        <div class="col-span-12 xl:col-span-7">
          <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-white/[0.05] dark:bg-white/[0.03]">
            <div class="px-4 pt-4 sm:px-6">
              <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Recent Orders</h3>
                <div class="flex items-center gap-3">
                  <button class="rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" type="button">
                    Filter
                  </button>
                  <button class="rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" type="button">
                    See all
                  </button>
                </div>
              </div>
            </div>

            <div class="max-w-full overflow-x-auto">
              <table class="w-full">
                <thead>
                  <tr class="border-y border-gray-100 dark:border-white/[0.05]">
                    <th class="px-4 py-3 text-start text-theme-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">Products</th>
                    <th class="px-4 py-3 text-start text-theme-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">Category</th>
                    <th class="px-4 py-3 text-start text-theme-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">Country</th>
                    <th class="px-4 py-3 text-start text-theme-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">CR</th>
                    <th class="px-4 py-3 text-start text-theme-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400">Value</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/[0.05]">
                  <template v-for="order in recentOrders" :key="order.name">
                    <tr>
                      <td class="px-4 py-3 text-start text-theme-sm font-medium text-gray-800 sm:px-6 dark:text-white/90">{{ order.name }}</td>
                      <td class="px-4 py-3 text-start text-theme-sm text-gray-500 sm:px-6 dark:text-gray-400">{{ order.category }}</td>
                      <td class="px-4 py-3 text-start sm:px-6">
                        <img class="size-5 rounded-full" :src="order.country" alt="Country" />
                      </td>
                      <td class="px-4 py-3 text-start text-theme-sm text-gray-500 sm:px-6 dark:text-gray-400">{{ order.cr }}</td>
                      <td class="px-4 py-3 text-start text-theme-sm text-success-600 sm:px-6">${{ order.value }}</td>
                    </tr>
                  </template></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  
</template>
