<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const personalPack = ref([
    'Unlimited Projects',
    'Share with 5 team members',
    'Sync across devices',
  ])
const professionalPack = ref([
    'Unlimited Projects',
    'Share with 5 team members',
    'Sync across devices',
    '30 days version history',
  ])
const teamPack = ref([
    'Unlimited Projects',
    'Share with 5 team members',
    'Sync across devices',
    'Sharing permissions',
    'Admin tools',
  ])
const enterprisePack = ref([
    'Unlimited Projects',
    'Share with 5 team members',
    'Sync across devices',
    'Sharing permissions',
    'User provisioning (SCIM)',
    'Advanced security',
  ])

</script>

<template>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 xl:gap-3 2xl:grid-cols-4">
      <!-- Personal -->
      <div class="rounded-2xl bg-white p-6 dark:bg-white/[0.03]">
        <span class="block text-theme-xl font-semibold text-gray-800 dark:text-white/90">Personal</span>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Perfect plan for Starters</p>
        <h2 class="mb-0.5 mt-4 text-title-sm font-bold text-gray-800 dark:text-white/90">Free</h2>
        <span class="mb-6 inline-block text-sm text-gray-500 dark:text-gray-400">For a Lifetime</span>
        <button class="pointer-events-none flex h-11 w-full items-center justify-center rounded-lg border border-gray-300 bg-white p-3.5 text-sm font-medium text-gray-400 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800" type="button" disabled>
          Current Plan
        </button>
        <ul class="mt-6 space-y-3">
          <template v-for="(item, index) in personalPack" :key="index">
            <li class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
              <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              {{ item }}
            </li>
          </template></ul>
      </div>

      <!-- Professional -->
      <div class="rounded-2xl bg-white p-6 dark:bg-white/[0.03]">
        <span class="block text-theme-xl font-semibold text-gray-800 dark:text-white/90">Professional</span>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">For users who want to do more</p>
        <h2 class="mb-0.5 mt-4 text-title-sm font-bold text-gray-800 dark:text-white/90">$99.00</h2>
        <span class="mb-6 inline-block text-sm text-gray-500 dark:text-gray-400">/year</span>
        <button class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 p-3.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" type="button">
          Try for Free
        </button>
        <ul class="mt-6 space-y-3">
          <template v-for="(item, index) in professionalPack" :key="index">
            <li class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
              <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              {{ item }}
            </li>
          </template></ul>
      </div>

      <!-- Team -->
      <div class="relative z-1 rounded-2xl bg-brand-500 p-6">
        <div class="absolute end-4 top-4 rounded-lg bg-white/10 px-3 py-1 text-theme-xs font-medium text-white">
          Recommended
        </div>
        <span class="block text-theme-xl font-semibold text-white">Team</span>
        <p class="mt-1 text-sm text-white/90">Your entire team in one place</p>
        <h2 class="mb-0.5 mt-4 text-title-sm font-bold text-white">$299</h2>
        <span class="mb-6 inline-block text-sm text-white/90">/year</span>
        <button class="flex h-11 w-full items-center justify-center rounded-lg bg-white p-3.5 text-sm font-medium text-gray-800 shadow-theme-xs hover:bg-gray-50" type="button">
          Try for Free
        </button>
        <ul class="mt-6 space-y-3">
          <template v-for="(item, index) in teamPack" :key="index">
            <li class="flex items-center gap-3 text-sm text-white">
              <svg class="size-4 shrink-0 text-white" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              {{ item }}
            </li>
          </template></ul>
      </div>

      <!-- Enterprise -->
      <div class="rounded-2xl bg-white p-6 dark:bg-white/[0.03]">
        <span class="block text-theme-xl font-semibold text-gray-800 dark:text-white/90">Enterprise</span>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Run your company on your terms</p>
        <h2 class="mb-0.5 mt-4 text-title-sm font-bold text-gray-800 dark:text-white/90">Custom</h2>
        <span class="mb-6 inline-block text-sm text-gray-500 dark:text-gray-400">Reach out for a quote</span>
        <button class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 p-3.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600" type="button">
          Try for Free
        </button>
        <ul class="mt-6 space-y-3">
          <template v-for="(item, index) in enterprisePack" :key="index">
            <li class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
              <svg class="size-4 shrink-0 text-success-500" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M13.4017 4.35986L6.12166 11.6399L2.59833 8.11657" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              {{ item }}
            </li>
          </template></ul>
      </div>
    </div>
  
</template>
