<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface MediaItem {
  icon: string;
  title: string;
  usage: string;
  fileCount: number;
  storageUsed: string;
  iconStyle: string;
}
interface RecentFile {
  name: string;
  iconLight: string;
  iconDark: string;
  category: string;
  size: string;
  date: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const mediaItems = ref<MediaItem[]>([
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/><circle cx="9" cy="10" r="2" stroke="currentColor" stroke-width="1.5"/><path d="M4 17l5-4 4 3 3-2 4 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      title: 'Image',
      usage: '17% Used',
      fileCount: 245,
      storageUsed: '26.40 GB',
      iconStyle: 'bg-success-500/[0.08] text-success-500',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><rect x="4" y="6" width="16" height="12" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M10 10l5 2-5 2v-4Z" fill="currentColor"/></svg>',
      title: 'Videos',
      usage: '22% Used',
      fileCount: 245,
      storageUsed: '26.40 GB',
      iconStyle: 'bg-warning-500/[0.08] text-warning-500',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><path d="M4 14v-2a3 3 0 013-3h10a3 3 0 013 3v2" stroke="currentColor" stroke-width="1.5"/><rect x="7" y="14" width="10" height="6" rx="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M7 14V8a5 5 0 0110 0v6" stroke="currentColor" stroke-width="1.5"/></svg>',
      title: 'Audios',
      usage: '23% Used',
      fileCount: 830,
      storageUsed: '18.90 GB',
      iconStyle: 'bg-blue-light-500/[0.08] text-blue-light-500',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><rect x="4" y="4" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="4" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="4" y="14" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="14" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/></svg>',
      title: 'Apps',
      usage: '65% Used',
      fileCount: 1200,
      storageUsed: '85.30 GB',
      iconStyle: 'bg-orange-500/[0.08] text-orange-500',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><path d="M7 3h7l5 5v13H7V3Z" stroke="currentColor" stroke-width="1.5"/><path d="M14 3v5h5M10 12h6M10 16h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
      title: 'Documents',
      usage: '10% Used',
      fileCount: 78,
      storageUsed: '5.40 GB',
      iconStyle: 'bg-warning-500/[0.08] text-warning-500',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      title: 'Downloads',
      usage: '16% Used',
      fileCount: 245,
      storageUsed: '26.40 GB',
      iconStyle: 'bg-brand-500/[0.08] text-brand-500',
    },
  ])
const folders = ref([
    { title: 'Images', fileCount: '345 Files', size: '26.40 GB' },
    { title: 'Documents', fileCount: '130 Files', size: '26.40 GB' },
    { title: 'Apps', fileCount: '130 Files', size: '26.40 GB' },
    { title: 'Downloads', fileCount: '345 Files', size: '26.40 GB' },
  ])
const recentFiles = ref<RecentFile[]>([
    { name: 'Video_947954.mp4', iconLight: '/images/icons/file-video.svg', iconDark: '/images/icons/file-video-dark.svg', category: 'Video', size: '89 MB', date: '12 Jan, 2027' },
    { name: 'Travel.jpg', iconLight: '/images/icons/file-image.svg', iconDark: '/images/icons/file-image-dark.svg', category: 'Image', size: '5.4 MB', date: '10 Feb, 2027' },
    { name: 'Document.pdf', iconLight: '/images/icons/file-pdf.svg', iconDark: '/images/icons/file-pdf-dark.svg', category: 'Document', size: '1.2 MB', date: '8 Mar, 2027' },
    { name: 'Video_947954_028.mp4', iconLight: '/images/icons/file-video.svg', iconDark: '/images/icons/file-video-dark.svg', category: 'Video', size: '489 MB', date: '29 Apr, 2027' },
    { name: 'Mountain.png', iconLight: '/images/icons/file-image.svg', iconDark: '/images/icons/file-image-dark.svg', category: 'Image', size: '5.4 MB', date: '10 Feb, 2027' },
    { name: 'CV.pdf', iconLight: '/images/icons/file-pdf.svg', iconDark: '/images/icons/file-pdf-dark.svg', category: 'Document', size: '12 MB', date: '17 Jun, 2027' },
    { name: 'Video_09783_882943.mp4', iconLight: '/images/icons/file-video.svg', iconDark: '/images/icons/file-video-dark.svg', category: 'Video', size: '309 MB', date: '27 Jul, 2027' },
  ])
const storageSeries = ref<number[]>([45, 65, 25, 25])
const storageChart = ref<any>({ fontFamily: 'Outfit, sans-serif', type: 'donut', width: '100%', height: 290, animations: { enabled: false } })
const storageColors = ref(['#9b8afb', '#fd853a', '#fdb022', '#32d583'])
const storageLabels = ref(['Downloads', 'Apps', 'Documents', 'Media'])
const storagePlotOptions = ref<any>({
    pie: { donut: { size: '65%', background: 'transparent' }, expandOnClick: false },
  })
const storageDataLabels = ref<any>({ enabled: false })
const storageLegend = ref<any>({
    show: true,
    position: 'bottom',
    horizontalAlign: 'left',
    fontFamily: 'Outfit, sans-serif',
    fontSize: '14px',
    fontWeight: 400,
    markers: { size: 6, shape: 'circle', strokeWidth: 0 },
    itemMargin: { horizontal: 10, vertical: 6 },
  })
const storageStroke = ref<any>({ show: false, width: 4, colors: ['transparent'] })
const storageTooltip = ref<any>({ enabled: false })
import AppChart from '@/shared/components/ui/chart/ApexChart.vue'
import { Link } from '@inertiajs/vue3'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="File Manager" />

      <div class="grid grid-cols-12 gap-6">
        <!-- All media -->
        <div class="col-span-12">
          <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="px-4 py-4 sm:ps-6 sm:pe-4">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">All Media</h3>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                  <div class="relative">
                    <span class="pointer-events-none absolute start-4 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                      <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="9" cy="9" r="6" stroke="currentColor" stroke-width="1.5" />
                        <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                      </svg>
                    </span>
                    <input class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 ps-[42px] pe-3.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 xl:w-[300px] dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" type="text" placeholder="Search..." />
                  </div>

                  <button class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 sm:w-auto" type="button">
                    <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                      <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                    Upload File
                  </button>
                </div>
              </div>
            </div>

            <div class="border-t border-gray-100 p-4 dark:border-gray-800 sm:p-6">
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6 xl:grid-cols-3">
                <template v-for="item in mediaItems" :key="item.title">
                  <div class="flex items-center justify-between rounded-2xl border border-gray-100 bg-white py-4 ps-4 pe-4 dark:border-gray-800 dark:bg-white/[0.03] xl:pe-5">
                    <div class="flex items-center gap-4">
                      <div :class="['flex size-[52px] items-center justify-center rounded-xl', (item.iconStyle)]">
                        <span class="inline-flex size-6 items-center justify-center [&>svg]:size-6" v-html="item.icon"></span>
                      </div>
                      <div>
                        <h4 class="mb-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ item.title }}</h4>
                        <span class="block text-sm text-gray-500 dark:text-gray-400">{{ item.usage }}</span>
                      </div>
                    </div>
                    <div>
                      <span class="mb-1 block text-end text-sm text-gray-500 dark:text-gray-400">{{ item.fileCount }} files</span>
                      <span class="block text-end text-sm text-gray-500 dark:text-gray-400">{{ item.storageUsed }}</span>
                    </div>
                  </div>
                </template></div>
            </div>
          </div>
        </div>

        <!-- Folders -->
        <div class="col-span-12 xl:col-span-8">
          <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="px-4 py-4 sm:ps-6 sm:pe-4">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">All Folders</h3>
                <Link class="inline-flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-500" href="/">
                  View All
                  <svg class="size-5 fill-current rtl:rotate-180" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M17.4175 9.9986C17.4178 10.1909 17.3446 10.3832 17.198 10.53L12.2013 15.5301C11.9085 15.8231 11.4337 15.8233 11.1407 15.5305C10.8477 15.2377 10.8475 14.7629 11.1403 14.4699L14.8604 10.7472L3.33301 10.7472C2.91879 10.7472 2.58301 10.4114 2.58301 9.99715C2.58301 9.58294 2.91879 9.24715 3.33301 9.24715L14.8549 9.24715L11.1403 5.53016C10.8475 5.23717 10.8477 4.7623 11.1407 4.4695C11.4336 4.1767 11.9085 4.17685 12.2013 4.46984L17.1588 9.43049C17.3173 9.568 17.4175 9.77087 17.4175 9.99715C17.4175 9.99763 17.4175 9.99812 17.4175 9.9986Z" />
                  </svg>
                </Link>
              </div>
            </div>

            <div class="border-t border-gray-100 p-5 dark:border-gray-800 sm:p-6">
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 sm:gap-6">
                <template v-for="folder in folders" :key="folder.title">
                  <div class="rounded-2xl border border-gray-100 bg-gray-50 px-6 py-6 dark:border-gray-800 dark:bg-white/[0.03] xl:py-[27px]">
                    <div class="mb-6 flex justify-between">
                      <svg class="size-9" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M13.3986 4.40674C12.9265 3.77722 12.1855 3.40674 11.3986 3.40674H2.5C1.11929 3.40674 0 4.52602 0 5.90674V30.0959C0 31.4766 1.11929 32.5959 2.5 32.5959H33.5C34.8807 32.5959 36 31.4766 36 30.0959V11.7446C36 10.3639 34.8807 9.24458 33.5 9.24458H18.277C17.4901 9.24458 16.7492 8.87409 16.277 8.24458L13.3986 4.40674Z" fill="#FBBF24" />
                      </svg>
                    </div>
                    <h4 class="mb-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ folder.title }}</h4>
                    <div class="flex items-center justify-between">
                      <span class="block text-sm text-gray-500 dark:text-gray-400">{{ folder.fileCount }}</span>
                      <span class="block text-end text-sm text-gray-500 dark:text-gray-400">{{ folder.size }}</span>
                    </div>
                  </div>
                </template></div>
            </div>
          </div>
        </div>

        <!-- Storage details -->
        <div class="col-span-12 xl:col-span-4">
          <div class="rounded-2xl border border-gray-200 bg-white px-4 pb-6 pt-6 dark:border-gray-800 dark:bg-gray-900 sm:px-6">
            <div class="mb-4 flex items-start justify-between">
              <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Storage Details</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">585 GB Free space left</p>
              </div>
            </div>
            <div class="mx-auto flex justify-center">
              <AppChart :series="storageSeries" :chart="storageChart" :colors="storageColors" :labels="storageLabels" :plotOptions="storagePlotOptions" :dataLabels="storageDataLabels" :legend="storageLegend" :stroke="storageStroke" :tooltip="storageTooltip"></AppChart>
            </div>
          </div>
        </div>

        <!-- Recent files -->
        <div class="col-span-12">
          <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white pt-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between px-6">
              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Recent Files</h3>
              <Link class="inline-flex items-center gap-2 text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-500" href="/">
                View All
                <svg class="size-5 fill-current rtl:rotate-180" viewBox="0 0 20 20" aria-hidden="true">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M17.4175 9.9986C17.4178 10.1909 17.3446 10.3832 17.198 10.53L12.2013 15.5301C11.9085 15.8231 11.4337 15.8233 11.1407 15.5305C10.8477 15.2377 10.8475 14.7629 11.1403 14.4699L14.8604 10.7472L3.33301 10.7472C2.91879 10.7472 2.58301 10.4114 2.58301 9.99715C2.58301 9.58294 2.91879 9.24715 3.33301 9.24715L14.8549 9.24715L11.1403 5.53016C10.8475 5.23717 10.8477 4.7623 11.1407 4.4695C11.4336 4.1767 11.9085 4.17685 12.2013 4.46984L17.1588 9.43049C17.3173 9.568 17.4175 9.77087 17.4175 9.99715C17.4175 9.99763 17.4175 9.99812 17.4175 9.9986Z" />
                </svg>
              </Link>
            </div>

            <div class="max-w-full overflow-x-auto">
              <table class="w-full table-auto border-collapse">
                <thead>
                  <tr class="border-t border-gray-200 dark:border-gray-800">
                    <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">File Name</th>
                    <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Category</th>
                    <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Size</th>
                    <th class="px-6 py-3 text-start text-theme-sm font-medium text-gray-500 dark:text-gray-400">Date Modified</th>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="file in recentFiles" :key="file.name">
                    <tr class="border-t border-gray-100 dark:border-gray-800">
                      <td class="px-6 py-[18px] text-sm text-gray-700 dark:text-gray-400">
                        <div class="flex items-center gap-2">
                          <img class="size-5 dark:hidden" :src="file.iconLight" alt="File" />
                          <img class="hidden size-5 dark:block" :src="file.iconDark" alt="File" />
                          {{ file.name }}
                        </div>
                      </td>
                      <td class="px-6 py-[18px] text-sm text-gray-700 dark:text-gray-400">{{ file.category }}</td>
                      <td class="px-6 py-[18px] text-sm text-gray-700 dark:text-gray-400">{{ file.size }}</td>
                      <td class="px-6 py-[18px] text-sm text-gray-700 dark:text-gray-400">{{ file.date }}</td>
                    </tr>
                  </template></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  
</template>
