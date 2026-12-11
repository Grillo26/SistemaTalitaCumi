<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const metrics = ref([
    {
      label: 'Avg. Client Rating',
      value: '7.8/10',
      change: '+20%',
      positive: true,
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 3l2.4 5.2 5.6.7-4.1 3.9 1 5.6L12 15.6 7.1 18.4l1-5.6L4 8.9l5.6-.7L12 3Z"/></svg>',
    },
    {
      label: 'Instagram Followers',
      value: '5,934',
      change: '-3.59%',
      positive: false,
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="4"/><path d="M4 8V6a2 2 0 012-2h2M16 4h2a2 2 0 012 2v2M20 16v2a2 2 0 01-2 2h-2M8 20H6a2 2 0 01-2-2v-2"/></svg>',
    },
    {
      label: 'Total Revenue',
      value: '$9,758',
      change: '+15%',
      positive: true,
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 3v18M17 6.5H9.5a3.5 3.5 0 000 7H14a3.5 3.5 0 010 7H6"/></svg>',
    },
  ])
const campaigns = ref([
    { id: 1, creator: 'Wilson Gouse', creatorImage: '/images/user/user-01.jpg', brandImage: '/images/brand/brand-01.svg', name: 'Grow your brand by...', type: 'Ads campaign', status: 'Success', color: 'success' as const },
    { id: 2, creator: 'Wilson Gouse', creatorImage: '/images/user/user-02.jpg', brandImage: '/images/brand/brand-02.svg', name: 'Make Better Ideas...', type: 'Ads campaign', status: 'Pending', color: 'warning' as const },
    { id: 3, creator: 'Wilson Gouse', creatorImage: '/images/user/user-03.jpg', brandImage: '/images/brand/brand-03.svg', name: 'Increase your website tra...', type: 'Ads campaign', status: 'Success', color: 'success' as const },
    { id: 4, creator: 'Wilson Gouse', creatorImage: '/images/user/user-04.jpg', brandImage: '/images/brand/brand-04.svg', name: 'Grow your brand by...', type: 'Ads campaign', status: 'Failed', color: 'error' as const },
    { id: 5, creator: 'Wilson Gouse', creatorImage: '/images/user/user-05.jpg', brandImage: '/images/brand/brand-05.svg', name: 'Grow your brand by...', type: 'Ads campaign', status: 'Success', color: 'success' as const },
    { id: 6, creator: 'Wilson Gouse', creatorImage: '/images/user/user-06.jpg', brandImage: '/images/brand/brand-06.svg', name: 'Grow your brand by...', type: 'Ads campaign', status: 'Success', color: 'success' as const },
  ])
const trafficStats = ref([
    { label: 'New Subscribers', value: '567K', change: '+3.85%', positive: true },
    { label: 'Conversion Rate', value: '276K', change: '-5.39%', positive: false },
    { label: 'Page Bounce Rate', value: '285', change: '+12.74%', positive: true },
  ])
const trafficSources = ref([
    { name: 'Google', image: '/images/brand/brand-05.svg', value: 79 },
    { name: 'Youtube', image: '/images/brand/brand-06.svg', value: 55 },
    { name: 'Facebook', image: '/images/brand/brand-02.svg', value: 48 },
    { name: 'Instagram', image: '/images/brand/brand-04.svg', value: 48 },
  ])
const impressionSeries = ref<any>([
    { name: 'Sales', data: [180, 190, 170, 160, 175, 165, 170, 205, 230, 210, 240, 235] },
    { name: 'Revenue', data: [40, 30, 50, 40, 55, 40, 70, 100, 110, 120, 150, 140] },
  ])
const impressionChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 310,
    type: 'area',
    toolbar: { show: false },
  })
const impressionColors = ref(['#465FFF', '#9CB9FF'])
const impressionLegend = ref<any>({ show: false })
const impressionFill = ref<any>({
    type: 'gradient',
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const impressionStroke = ref<any>({ curve: 'smooth', width: 2 })
const impressionMarkers = ref({ size: 0 })
const impressionGrid = ref<any>({
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
  })
const impressionDataLabels = ref<any>({ enabled: false })
const impressionTooltip = ref<any>({ x: { format: 'dd MMM yyyy' } })
const impressionXAxis = ref<any>({
    type: 'category',
    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const impressionYAxis = ref<any>({ title: { text: '' } })
const sparkSeries = ref<any>([
    { name: 'New Sales', data: [300, 350, 310, 370, 248, 187, 295, 191, 269, 201, 185, 252, 151] },
  ])
const sparkChart = ref<any>({
    fontFamily: 'Outfit, sans-serif',
    height: 70,
    type: 'area',
    parentHeightOffset: 0,
    toolbar: { show: false },
  })
const sparkFill = ref<any>({
    gradient: { opacityFrom: 0.55, opacityTo: 0 },
  })
const sparkLegend = ref<any>({ show: false })
const sparkTooltip = ref<any>({ enabled: false })
const sparkDataLabels = ref<any>({ enabled: false })
const sparkStroke = ref<any>({ curve: 'smooth', width: 1 })
const sparkXAxis = ref<any>({
    type: 'datetime',
    categories: [
      '2026-09-19T00:00:00.000Z', '2026-09-19T01:30:00.000Z', '2026-09-19T02:30:00.000Z',
      '2026-09-19T03:30:00.000Z', '2026-09-19T04:30:00.000Z', '2026-09-19T05:30:00.000Z',
      '2026-09-19T06:30:00.000Z', '2026-09-19T07:30:00.000Z', '2026-09-19T08:30:00.000Z',
      '2026-09-19T09:30:00.000Z', '2026-09-19T10:30:00.000Z', '2026-09-19T11:30:00.000Z',
      '2026-09-19T12:30:00.000Z',
    ],
    labels: { show: false },
    axisBorder: { show: false },
    axisTicks: { show: false },
  })
const sparkYAxis = ref<any>({ labels: { show: false } })
const sparkGrid = ref<any>({ show: false })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppChartTab from '@/shared/components/common/chart-tab/ChartTab.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Marketing" />

      <div class="grid grid-cols-12 gap-4 md:gap-6">
        <!-- Metrics -->
        <div class="col-span-12">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-3">
            <template v-for="metric in metrics" :key="metric.label">
              <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-6 flex size-[52px] items-center justify-center rounded-xl bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-white/[0.90]">
                  <span class="inline-flex size-6 items-center justify-center [&>svg]:size-6" v-html="metric.icon"></span>
                </div>
                <p class="text-theme-sm text-gray-500 dark:text-gray-400">{{ metric.label }}</p>
                <div class="mt-3 flex items-end justify-between">
                  <h4 class="text-title-sm font-bold text-gray-800 dark:text-white/90">{{ metric.value }}</h4>
                  <div class="flex items-center gap-1">
                    <span :class="['rounded-full px-2 py-0.5 text-theme-xs font-medium', (metric.positive ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500' : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500')]">
                      {{ metric.change }}
                    </span>
                    <span class="text-theme-xs text-gray-500 dark:text-gray-400">Vs last month</span>
                  </div>
                </div>
              </div>
            </template></div>
        </div>

        <!-- Main column -->
        <div class="col-span-12 space-y-6 xl:col-span-8">
          <!-- Impression chart -->
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-5 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Impression & Data Traffic</h3>
                <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">Jun 1, 2026 - Dec 1, 2026</p>
              </div>
              <div class="flex flex-row-reverse items-center justify-end gap-0.5 sm:flex-col sm:items-start">
                <div class="flex flex-row-reverse items-center gap-3 sm:flex-row sm:gap-2">
                  <h4 class="text-2xl font-bold text-gray-800 dark:text-white/90">$9,758.00</h4>
                  <span class="rounded-full bg-success-50 px-2 py-0.5 text-theme-xs font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500">+7.96%</span>
                </div>
                <span class="text-theme-xs text-gray-500 dark:text-gray-400">Total Revenue</span>
              </div>
            </div>

            <div class="custom-scrollbar max-w-full overflow-x-auto">
              <div class="min-w-[1000px] xl:min-w-full">
                <AppChart :series="impressionSeries" :chart="impressionChart" :colors="impressionColors" :legend="impressionLegend" :fill="impressionFill" :stroke="impressionStroke" :markers="impressionMarkers" :grid="impressionGrid" :dataLabels="impressionDataLabels" :tooltip="impressionTooltip" :xaxis="impressionXAxis" :yaxis="impressionYAxis"></AppChart>
              </div>
            </div>
          </div>

          <!-- Featured campaigns -->
          <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white px-5 pb-3 pt-4 sm:px-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white/90">Featured Campaigns</h3>

            <div class="custom-scrollbar max-w-full overflow-x-auto">
              <table class="w-full min-w-[617px]">
                <thead>
                  <tr class="border-y border-gray-100 dark:border-gray-800">
                    <th class="py-3 text-start text-theme-xs font-medium text-gray-500 dark:text-gray-400">Products</th>
                    <th class="py-3 text-start text-theme-xs font-medium text-gray-500 dark:text-gray-400">Campaign</th>
                    <th class="py-3 text-start text-theme-xs font-medium text-gray-500 dark:text-gray-400">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                  <template v-for="campaign in campaigns" :key="campaign.id">
                    <tr>
                      <td class="py-3">
                        <div class="flex items-center gap-[18px]">
                          <img class="size-10 rounded-full object-cover" :src="campaign.creatorImage" alt="User" />
                          <p class="text-theme-sm text-gray-700 dark:text-gray-400">{{ campaign.creator }}</p>
                        </div>
                      </td>
                      <td class="py-3">
                        <div class="flex w-full items-center gap-5">
                          <img class="w-full max-w-8" :src="campaign.brandImage" alt="Brand" />
                          <div class="truncate">
                            <p class="mb-0.5 truncate text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ campaign.name }}</p>
                            <span class="text-theme-xs text-gray-500 dark:text-gray-400">{{ campaign.type }}</span>
                          </div>
                        </div>
                      </td>
                      <td class="py-3">
                        <app-badge size="sm" :color="campaign.color">{{ campaign.status }}</app-badge>
                      </td>
                    </tr>
                  </template></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Side column -->
        <div class="col-span-12 space-y-6 xl:col-span-4">
          <!-- Traffic stats -->
          <div class="rounded-2xl border border-gray-200 bg-white px-5 pb-1 pt-5 sm:px-6 sm:pt-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">Traffic Stats</h3>
            <app-chart-tab />

            <template v-for="(stat, index) in trafficStats" :key="stat.label">
              <div :class="['flex items-end justify-between py-5', { 'border-y': !(index === trafficStats.length - 1), 'border-gray-100': !(index === trafficStats.length - 1), 'dark:border-gray-800': !(index === trafficStats.length - 1) }]">
                <div>
                  <p class="mb-1 text-theme-sm text-gray-500 dark:text-gray-400">{{ stat.label }}</p>
                  <h4 class="mb-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ stat.value }}</h4>
                  <span class="flex items-center gap-1.5">
                    <span :class="(stat.positive ? 'text-success-600' : 'text-error-600')">{{ stat.change }}</span>
                    <span class="text-theme-xs text-gray-500 dark:text-gray-400">then (index === trafficStats.length - 1) Week</span>
                  </span>
                </div>
                <div class="w-full max-w-[150px]">
                  <AppChart :series="sparkSeries" :chart="sparkChart" :colors="stat.positive ? ['#12B76A'] : ['#F04438']" :fill="sparkFill" :legend="sparkLegend" :tooltip="sparkTooltip" :dataLabels="sparkDataLabels" :stroke="sparkStroke" :xaxis="sparkXAxis" :yaxis="sparkYAxis" :grid="sparkGrid"></AppChart>
                </div>
              </div>
            </template></div>

          <!-- Traffic source -->
          <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-6 text-lg font-semibold text-gray-800 dark:text-white/90">Top Traffic Source</h3>

            <div>
              <template v-for="source in trafficSources" :key="source.name">
                <div class="flex items-center justify-between border-b border-gray-100 py-3 last:border-b-0 dark:border-gray-800">
                  <div class="flex items-center gap-4">
                    <img class="w-full max-w-8" :src="source.image" :alt="source.name" />
                    <p class="text-theme-sm font-medium text-gray-700 dark:text-gray-300">{{ source.name }}</p>
                  </div>
                  <div class="flex w-full max-w-[140px] items-center gap-3">
                    <div class="relative block h-2 w-full max-w-[100px] rounded-sm bg-gray-200 dark:bg-gray-800">
                      <div class="absolute start-0 top-0 h-full rounded-sm bg-brand-500" :style="{ width: source.value + '%' }"></div>
                    </div>
                    <p class="text-theme-sm font-medium text-gray-700 dark:text-gray-400">{{ source.value }}%</p>
                  </div>
                </div>
              </template></div>

            <a class="mt-6 flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white p-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03]" href="/">
              View All
            </a>
          </div>
        </div>
      </div>
    </div>
  
</template>
