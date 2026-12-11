<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Cards" />

      <div class="space-y-5 sm:space-y-6">
        <!-- Card with image -->
        <app-component-card title="Card with Image">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
              <div class="mb-5 overflow-hidden rounded-lg">
                <img class="w-full rounded-lg" src="/images/cards/card-01.png" alt="Card" />
              </div>
              <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Card title</h3>
              <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Lorem ipsum dolor sit amet, consectetur adipisicing elit. Animi
                architecto aspernatur cum et ipsum.
              </p>
              <Link class="mt-4 inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" href="/">
                Read more
              </Link>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
              <div class="mb-5 overflow-hidden rounded-lg">
                <img class="w-full rounded-lg" src="/images/cards/card-02.png" alt="Card" />
              </div>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                Lorem ipsum dolor sit amet, consectetur adipisicing elit. Animi
                architecto aspernatur cum et ipsum.
              </p>
              <Link class="mt-4 inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" href="/">
                Read more
              </Link>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
              <div class="mb-5 overflow-hidden rounded-lg">
                <img class="w-full rounded-lg" src="/images/cards/card-03.png" alt="Card" />
              </div>
              <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Card title</h3>
              <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Lorem ipsum dolor sit amet, consectetur adipisicing elit. Animi
                architecto aspernatur cum et ipsum.
              </p>
              <Link class="mt-4 inline-flex items-center gap-1 text-sm text-brand-500 hover:text-brand-600" href="/">
                Card link
              </Link>
            </div>
          </div>
        </app-component-card>

        <!-- Horizontal card -->
        <app-component-card title="Horizontal Card">
          <div class="space-y-5">
            <template v-for="image in ['/images/cards/card-01.png', '/images/cards/card-03.png']" :key="image">
              <div class="flex flex-col gap-5 rounded-xl border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:gap-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="overflow-hidden rounded-lg">
                  <img class="w-full max-w-[180px] rounded-lg" :src="image" alt="Card" />
                </div>
                <div>
                  <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Card title</h3>
                  <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Lorem ipsum dolor sit amet, consectetur adipisicing elit.
                    Animi architecto aspernatur cum et ipsum.
                  </p>
                  <Link class="mt-4 inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" href="/">
                    Read more
                  </Link>
                </div>
              </div>
            </template></div>
        </app-component-card>

        <!-- Card with link -->
        <app-component-card title="Card with Link">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <template v-for="link in ['Read more', 'Card link']" :key="link">
              <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Card title</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                  Lorem ipsum dolor sit amet, consectetur adipisicing elit.
                  Animi architecto aspernatur cum et ipsum.
                </p>
                <Link class="mt-4 inline-flex items-center gap-1 text-sm text-brand-500 hover:text-brand-600" href="/">
                  {{ link }}
                </Link>
              </div>
            </template></div>
        </app-component-card>

        <!-- Card with icon -->
        <app-component-card title="Card with Icon">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <template v-for="withLink in [false, true]" :key="String(withLink)">
              <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
                <div class="mb-5 flex size-14 items-center justify-center rounded-[10.5px] bg-brand-50 text-brand-500 dark:bg-brand-500/10">
                  <svg class="size-7 fill-current" viewBox="0 0 28 28" aria-hidden="true">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M13.6147 4.39464C13.8572 4.2734 14.1426 4.2734 14.385 4.39464L21.8797 8.14188L14.3973 11.883C14.1471 12.0081 13.8526 12.0081 13.6024 11.883L6.11997 8.14188L13.6147 4.39464ZM5.02148 9.57978V18.7772C5.02148 19.1035 5.20581 19.4017 5.49762 19.5476L13.1109 23.3542V13.6016C13.0079 13.5652 12.9066 13.5222 12.8076 13.4727L5.02148 9.57978ZM14.8883 23.3544L22.5021 19.5476C22.7939 19.4017 22.9782 19.1035 22.9782 18.7772V9.57978L15.1921 13.4727C15.0929 13.5223 14.9915 13.5653 14.8883 13.6018L14.8883 23.3544ZM14.7825 3.59978L15.1799 2.80493C14.437 2.43351 13.5627 2.43351 12.8198 2.80493L4.70279 6.86333C3.80884 7.3103 3.24414 8.22398 3.24414 9.22344V18.7772C3.24414 19.7767 3.80883 20.6904 4.70279 21.1373L12.8198 25.1958L13.2172 24.4009L12.8198 25.1958C13.5627 25.5672 14.437 25.5672 15.1799 25.1958L23.2969 21.1373C24.1909 20.6904 24.7556 19.7767 24.7556 18.7772V9.22344C24.7556 8.22398 24.1909 7.3103 23.2969 6.86333L15.1799 2.80493L14.7825 3.59978Z" />
                  </svg>
                </div>
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Card title</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                  Lorem ipsum dolor sit amet, consectetur adipisicing elit.
                  Animi architecto aspernatur cum et ipsum.
                </p>
                <template v-if="withLink">
                  <Link class="mt-4 inline-flex items-center gap-1 text-sm text-brand-500 hover:text-brand-600" href="/">
                    Read more
                  </Link>
                </template>
              </div>
            </template></div>
        </app-component-card>
      </div>
    </div>
  
</template>
