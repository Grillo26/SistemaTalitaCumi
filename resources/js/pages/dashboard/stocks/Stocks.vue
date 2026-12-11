<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const stocks = ref([
    { symbol: 'APPL', company: 'Apple, Inc', image: '/images/brand/brand-07.svg', price: '$1,232.00', change: '11.01%', up: true },
    { symbol: 'PYPL', company: 'Paypal, Inc', image: '/images/brand/brand-08.svg', price: '$965.00', change: '9.05%', up: false },
    { symbol: 'TSLA', company: 'Tesla, Inc', image: '/images/brand/brand-09.svg', price: '$1,232.00', change: '11.01%', up: true },
    { symbol: 'AMZN', company: 'Amazon.com, Inc', image: '/images/brand/brand-10.svg', price: '$2,567.00', change: '11.01%', up: true },
  ])
const trending = ref([
    { symbol: 'TSLA', company: 'Tesla, Inc', image: '/images/brand/brand-09.svg', price: '$192.53', change: '+1.01%', up: true },
    { symbol: 'AAPL', company: 'Apple, Inc', image: '/images/brand/brand-07.svg', price: '$192.53', change: '+3.59%', up: true },
    { symbol: 'SPOT', company: 'Spotify, Inc', image: '/images/brand/brand-11.svg', price: '$192.53', change: '+2.48%', up: true },
  ])
const watchlist = ref([
    { symbol: 'AAPL', company: 'Apple, Inc', image: '/images/brand/brand-07.svg', price: '$4,008.65', change: '11.01%', up: true },
    { symbol: 'SPOT', company: 'Spotify.com', image: '/images/brand/brand-11.svg', price: '$11,689.00', change: '9.48%', up: true },
    { symbol: 'ABNB', company: 'Airbnb, Inc', image: '/images/brand/brand-12.svg', price: '$32,227.00', change: '0.29%', up: false },
    { symbol: 'ENVT', company: 'Envato, Inc', image: '/images/brand/brand-13.svg', price: '$13,895.00', change: '3.79%', up: true },
    { symbol: 'QIWI', company: 'qiwi.com, Inc', image: '/images/brand/brand-14.svg', price: '$4,008.65', change: '4.52%', up: false },
    { symbol: 'APPL', company: 'Apple, Inc', image: '/images/brand/brand-07.svg', price: '$4,523.00', change: '3.12%', up: true },
    { symbol: 'SPOT', company: 'Spotify.com', image: '/images/brand/brand-11.svg', price: '$11,689.00', change: '9.48%', up: true },
    { symbol: 'ABNB', company: 'Airbnb, Inc', image: '/images/brand/brand-12.svg', price: '$32,227.00', change: '0.29%', up: false },
  ])
const transactions = ref([
    { image: '/images/brand/brand-08.svg', action: 'Bought PYPL', date: 'Nov 23, 01:00 PM', amount: '$2,567.88', category: 'Finance', status: 'Success', color: 'success' as const },
    { image: '/images/brand/brand-07.svg', action: 'Bought AAPL', date: 'Nov 23, 01:00 PM', amount: '$2,567.88', category: 'Finance', status: 'Pending', color: 'warning' as const },
    { image: '/images/brand/brand-15.svg', action: 'Sell KKST', date: 'Nov 23, 01:00 PM', amount: '$2,567.88', category: 'Finance', status: 'Success', color: 'success' as const },
    { image: '/images/brand/brand-02.svg', action: 'Bought FB', date: 'Nov 23, 01:00 PM', amount: '$2,567.88', category: 'Finance', status: 'Success', color: 'success' as const },
    { image: '/images/brand/brand-10.svg', action: 'Sell AMZN', date: 'Nov 23, 01:00 PM', amount: '$2,567.88', category: 'Finance', status: 'Failed', color: 'error' as const },
  ])
const portfolioSeries = ref<any>([
    {
      name: 'Portfolio',
      data: [30.95, 31.34, 31.18, 31.05, 31.0, 30.95, 31.24, 31.29, 31.85, 31.86, 32.28, 32.1],
    },
  ])
const portfolioChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 310,
    type: 'area',
    toolbar: { show: false },
  })
const portfolioColors = ref(['#465FFF'])
const portfolioStroke = ref<any>({ curve: 'smooth', width: 2 })
const portfolioFill = ref<any>({
    type: 'gradient',
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const portfolioMarkers = ref({ size: 0 })
const portfolioGrid = ref<any>({
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
  })
const portfolioDataLabels = ref<any>({ enabled: false })
const portfolioXAxis = ref<any>({
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const portfolioYAxis = ref<any>({ labels: { formatter: (value: number) => `$${value.toFixed(0)}` } })
const portfolioLegend = ref<any>({ show: false })
const portfolioTooltip = ref<any>({ x: { format: 'MMM' } })
const dividendSeries = ref<any>([
    { name: 'Sales', data: [168, 385, 201, 298, 187, 195] },
  ])
const dividendChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    type: 'bar',
    height: 200,
    toolbar: { show: false },
  })
const dividendColors = ref(['#465fff'])
const dividendPlotOptions = ref<any>({
    bar: { horizontal: false, columnWidth: '39%', borderRadius: 5, borderRadiusApplication: 'end' },
  })
const dividendDataLabels = ref<any>({ enabled: false })
const dividendStroke = ref<any>({ show: true, width: 4, colors: ['transparent'] })
const dividendXAxis = ref<any>({
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const dividendLegend = ref<any>({
    show: true,
    position: 'top',
    horizontalAlign: 'left',
    fontFamily: 'Outfit',
  })
const dividendYAxis = ref<any>({ title: { text: '' } })
const dividendGrid = ref<any>({ yaxis: { lines: { show: true } } })
const dividendFill = ref<any>({ opacity: 1 })
const dividendTooltip = ref<any>({
    x: { show: false },
    y: { formatter: (value: number) => `${value}` },
  })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppChartTab from '@/shared/components/common/chart-tab/ChartTab.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Stocks" />

      <div class="grid grid-cols-12 gap-4 md:gap-6">
        <!-- Stock metrics -->
        <div class="col-span-12">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
            <template v-for="stock in stocks" :key="stock.symbol">
              <div class="rounded-2xl border border-gray-200 bg-white px-6 pb-5 pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-6 flex items-center gap-3">
                  <img class="size-10" :src="stock.image" :alt="stock.company" />
                  <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ stock.symbol }}</h3>
                    <span class="block text-theme-xs text-gray-500 dark:text-gray-400">{{ stock.company }}</span>
                  </div>
                </div>
                <div class="flex items-end justify-between">
                  <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ stock.price }}</h4>
                  <app-badge variant="light" :color="stock.up ? 'success' : 'error'">
                    {{ stock.change }}
                  </app-badge>
                </div>
              </div>
            </template></div>
        </div>

        <!-- Portfolio + trending -->
        <div class="col-span-12 space-y-6 xl:col-span-8">
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-5">
              <div>
                <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">Portfolio Performance</h3>
                <p class="text-theme-sm text-gray-500 dark:text-gray-400">Track your investments over time</p>
              </div>
              <app-chart-tab />
            </div>
            <div class="max-w-full overflow-x-auto custom-scrollbar">
              <div class="min-w-[700px] xl:min-w-full">
                <AppChart :series="portfolioSeries" :chart="portfolioChart" :colors="portfolioColors" :stroke="portfolioStroke" :fill="portfolioFill" :markers="portfolioMarkers" :grid="portfolioGrid" :dataLabels="portfolioDataLabels" :xaxis="portfolioXAxis" :yaxis="portfolioYAxis" :legend="portfolioLegend" :tooltip="portfolioTooltip"></AppChart>
              </div>
            </div>
          </div>

          <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">Trending Stocks</h3>
            <div class="flex gap-4 overflow-x-auto pb-2">
              <template v-for="trend in trending" :key="trend.symbol">
                <div class="min-w-[280px] flex-1 rounded-2xl bg-gray-100 p-5 dark:bg-white/[0.03]">
                  <div class="mb-5 flex items-center justify-between border-b border-gray-200 pb-5 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                      <img class="size-10" :src="trend.image" :alt="trend.company" />
                      <div>
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ trend.symbol }}</h3>
                        <span class="block text-theme-xs text-gray-500 dark:text-gray-400">{{ trend.company }}</span>
                      </div>
                    </div>
                    <div class="text-end">
                      <h4 class="mb-1 text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ trend.price }}</h4>
                      <span :class="['text-theme-xs font-medium', (trend.up ? 'text-success-600 dark:text-success-500' : 'text-error-600 dark:text-error-500')]">
                        {{ trend.change }}
                      </span>
                    </div>
                  </div>
                  <div class="flex items-center gap-3">
                    <button class="flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white p-3 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" type="button">
                      Short Stock
                    </button>
                    <button class="flex w-full items-center justify-center rounded-lg bg-brand-500 p-3 text-theme-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" type="button">
                      Buy Stock
                    </button>
                  </div>
                </div>
              </template></div>
          </div>
        </div>

        <!-- Dividend + watchlist -->
        <div class="col-span-12 space-y-6 xl:col-span-4">
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Dividend</h3>
            <div class="-ms-5">
              <AppChart :series="dividendSeries" :chart="dividendChart" :colors="dividendColors" :plotOptions="dividendPlotOptions" :dataLabels="dividendDataLabels" :stroke="dividendStroke" :xaxis="dividendXAxis" :legend="dividendLegend" :yaxis="dividendYAxis" :grid="dividendGrid" :fill="dividendFill" :tooltip="dividendTooltip"></AppChart>
            </div>
          </div>

          <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">My Watchlist</h3>
            <div class="flex h-[372px] flex-col overflow-y-auto pe-3 custom-scrollbar">
              <template v-for="(item, index) in watchlist" :key="index">
                <div class="flex items-center justify-between border-b border-gray-200 py-4 first:pt-0 last:border-b-0 last:pb-0 dark:border-gray-800">
                  <div class="flex items-center gap-3">
                    <img class="size-10" :src="item.image" :alt="item.company" />
                    <div>
                      <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">{{ item.symbol }}</h3>
                      <span class="block text-theme-xs text-gray-500 dark:text-gray-400">{{ item.company }}</span>
                    </div>
                  </div>
                  <div class="text-end">
                    <h4 class="mb-1 text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ item.price }}</h4>
                    <span :class="['text-theme-xs font-medium', (item.up ? 'text-success-600 dark:text-success-500' : 'text-error-600 dark:text-error-500')]">
                      {{ item.change }}
                    </span>
                  </div>
                </div>
              </template></div>
          </div>
        </div>

        <!-- Latest transactions -->
        <div class="col-span-12">
          <div class="rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-col gap-2 px-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Latest Transactions</h3>
              <div class="relative">
                <span class="pointer-events-none absolute start-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                  <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <circle cx="9" cy="9" r="6" stroke="currentColor" stroke-width="1.5" />
                    <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                </span>
                <input class="h-[42px] w-full rounded-lg border border-gray-300 bg-transparent py-2.5 ps-[42px] pe-4 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 xl:w-[300px] dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" type="text" placeholder="Search..." />
              </div>
            </div>

            <div class="overflow-x-auto px-5 custom-scrollbar sm:px-6">
              <table class="w-full min-w-[700px]">
                <thead>
                  <tr class="border-y border-gray-200 dark:border-gray-800">
                    <th class="py-3 text-start text-theme-sm font-normal text-gray-500 dark:text-gray-400">Name</th>
                    <th class="px-4 py-3 text-start text-theme-sm font-normal text-gray-500 dark:text-gray-400">Date</th>
                    <th class="px-4 py-3 text-start text-theme-sm font-normal text-gray-500 dark:text-gray-400">Price</th>
                    <th class="px-4 py-3 text-start text-theme-sm font-normal text-gray-500 dark:text-gray-400">Category</th>
                    <th class="px-4 py-3 text-start text-theme-sm font-normal text-gray-500 dark:text-gray-400">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  <template v-for="(transaction, index) in transactions" :key="index">
                    <tr>
                      <td class="py-4">
                        <div class="flex items-center gap-3">
                          <img class="size-8" :src="transaction.image" alt="Brand" />
                          <span class="text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ transaction.action }}</span>
                        </div>
                      </td>
                      <td class="px-4 py-4 text-theme-sm text-gray-700 dark:text-gray-400">{{ transaction.date }}</td>
                      <td class="px-4 py-4 text-theme-sm text-gray-700 dark:text-gray-400">{{ transaction.amount }}</td>
                      <td class="px-4 py-4 text-theme-sm text-gray-700 dark:text-gray-400">{{ transaction.category }}</td>
                      <td class="px-4 py-4">
                        <app-badge size="sm" :color="transaction.color">{{ transaction.status }}</app-badge>
                      </td>
                    </tr>
                  </template></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  
</template>
