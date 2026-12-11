<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const isMonthly = ref(true)
const starterPack = ref([
    '5 website',
    '500 MB Storage',
    'Unlimited Sub-Domain',
    '3 Custom Domain',
    'Free SSL Certificate',
    'Unlimited Traffic',
  ])
const mediumPack = ref([
    '10 website',
    '1 GB Storage',
    'Unlimited Sub-Domain',
    '5 Custom Domain',
    'Free SSL Certificate',
    'Unlimited Traffic',
  ])
const largePack = ref([
    '15 website',
    '10 GB Storage',
    'Unlimited Sub-Domain',
    '10 Custom Domain',
    'Free SSL Certificate',
    'Unlimited Traffic',
  ])

</script>

<template>

    <div>
      <div class="mx-auto w-full max-w-[385px]">
        <h2 class="mb-7 text-center text-title-sm font-bold text-gray-800 dark:text-white/90">
          Flexible Plans Tailored to Fit Your Unique Needs!
        </h2>
      </div>

      <div class="mb-10 text-center">
        <div class="relative z-1 mx-auto inline-flex rounded-full bg-gray-200 p-1 dark:bg-gray-800">
          <span :class="['absolute top-1/2 -z-1 h-11 w-[120px] -translate-y-1/2 rounded-full bg-white shadow-theme-xs transition-transform duration-200 ease-linear dark:bg-white/10', (!isMonthly ? 'translate-x-full rtl:-translate-x-full' : '')]"></span>
          <button :class="['flex h-11 w-[120px] items-center justify-center text-base font-medium', (isMonthly ? 'text-gray-800 dark:text-white/90' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white/70')]" type="button" @click="isMonthly = true">
            Monthly
          </button>
          <button :class="['flex h-11 w-[120px] items-center justify-center text-base font-medium', (!isMonthly ? 'text-gray-800 dark:text-white/90' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white/80')]" type="button" @click="isMonthly = false">
            Annually
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 xl:gap-6">
        <!-- Starter -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
          <span class="mb-3 block text-theme-xl font-semibold text-gray-800 dark:text-white/90">
            Starter
          </span>

          <div class="mb-1 flex items-center justify-between">
            <div class="flex items-end">
              <h2 class="text-title-md font-bold text-gray-800 dark:text-white/90">
                ${{ isMonthly ? '5.00' : '40.00' }}
              </h2>
              <span class="mb-1 inline-block text-sm text-gray-500 dark:text-gray-400">/month</span>
            </div>
            <span class="text-theme-xl font-semibold text-gray-400 line-through">
              ${{ isMonthly ? '12.00' : '150.00' }}
            </span>
          </div>

          <p class="text-sm text-gray-500 dark:text-gray-400">
            For solo designers & freelancers
          </p>

          <div class="my-6 h-px w-full bg-gray-200 dark:bg-gray-800"></div>

          <ul class="mb-8 space-y-3">
            <template v-for="(item, index) in starterPack" :key="index">
              <li class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                  <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                {{ item }}
              </li>
            </template></ul>

          <button class="flex w-full items-center justify-center rounded-lg bg-gray-800 p-3.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-500 dark:bg-white/10 dark:hover:bg-brand-600" type="button">
            Choose Starter
          </button>
        </div>

        <!-- Medium -->
        <div class="rounded-2xl border border-gray-800 bg-gray-800 p-6 dark:border-white/10 dark:bg-white/10">
          <span class="mb-3 block text-theme-xl font-semibold text-white">Medium</span>

          <div class="mb-1 flex items-center justify-between">
            <div class="flex items-end">
              <h2 class="text-title-md font-bold text-white">
                ${{ isMonthly ? '10.99' : '100.00' }}
              </h2>
              <span class="mb-1 inline-block text-sm text-white/70">/month</span>
            </div>
            <span class="text-theme-xl font-semibold text-gray-300 line-through">
              ${{ isMonthly ? '30.00' : '250.00' }}
            </span>
          </div>

          <p class="text-sm text-white/70">For working on commercial projects</p>

          <div class="my-6 h-px w-full bg-white/20"></div>

          <ul class="mb-8 space-y-3">
            <template v-for="(item, index) in mediumPack" :key="index">
              <li class="flex items-center gap-3 text-sm text-white/80">
                <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                  <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                {{ item }}
              </li>
            </template></ul>

          <button class="flex w-full items-center justify-center rounded-lg bg-brand-500 p-3.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600" type="button">
            Choose Starter
          </button>
        </div>

        <!-- Large -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
          <span class="mb-3 block text-theme-xl font-semibold text-gray-800 dark:text-white/90">
            Large
          </span>

          <div class="mb-1 flex items-center justify-between">
            <div class="flex items-end">
              <h2 class="text-title-md font-bold text-gray-800 dark:text-white/90">
                ${{ isMonthly ? '15.00' : '190.00' }}
              </h2>
              <span class="mb-1 inline-block text-sm text-gray-500 dark:text-gray-400">/month</span>
            </div>
            <span class="text-theme-xl font-semibold text-gray-400 line-through">
              ${{ isMonthly ? '59.00' : '350.00' }}
            </span>
          </div>

          <p class="text-sm text-gray-500 dark:text-gray-400">
            For teams larger than 5 members
          </p>

          <div class="my-6 h-px w-full bg-gray-200 dark:bg-gray-800"></div>

          <ul class="mb-8 space-y-3">
            <template v-for="(item, index) in largePack" :key="index">
              <li class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                  <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                {{ item }}
              </li>
            </template></ul>

          <button class="flex w-full items-center justify-center rounded-lg bg-gray-800 p-3.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-500 dark:bg-white/10 dark:hover:bg-brand-600" type="button">
            Choose Starter
          </button>
        </div>
      </div>
    </div>
  
</template>
