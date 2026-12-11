<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface DemographicCountry {
  name: string;
  customers: string;
  percentage: string;
  img: string;
  alt: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const isOpen = ref(false)
const countries = ref<DemographicCountry[]>([
    {
      img: '/images/flag/usa.png',
      alt: 'USA',
      name: 'USA',
      customers: '2,379 Customers',
      percentage: '40.99%',
    },
    {
      img: '/images/flag/france.png',
      alt: 'France',
      name: 'France',
      customers: '589 Customers',
      percentage: '59.01%',
    },
    {
      img: '/images/flag/yemen.png',
      alt: 'Yemen',
      name: 'Yemen',
      customers: '412 Customers',
      percentage: '32.40%',
    },
  ])
function toggleDropdown() {
    isOpen.value = !isOpen.value;
  }
function closeDropdown() {
    isOpen.value = false;
  }
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppDropdown from '@/shared/components/ui/dropdown/Dropdown.vue'
import AppDropdownItem from '@/shared/components/ui/dropdown/dropdown-item/DropdownItem.vue'
import AppCountryMap from '@/pages/dashboard/components/ecommerce/country-map/CountryMap.vue'
</script>

<template>
<div class="h-full rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 dark:border-gray-800 dark:bg-white/3">
  <div class="flex justify-between">
    <div>
      <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
        Customers Demographic
      </h3>
      <p class="mt-1 text-sm font-normal text-gray-500 dark:text-gray-400">
        Number of customer based on country
      </p>
    </div>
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

  <div class="my-6 overflow-hidden rounded-2xl border border-gray-200 bg-gray-50 px-4 py-6 sm:px-6 dark:border-gray-800 dark:bg-gray-900">
    <div class="mapOne map-btn -mx-4 -my-6 h-53 w-63 2xsm:w-76.75 xsm:w-89.5 sm:-mx-6 md:w-167 lg:w-158.5 xl:w-98.25 2xl:w-138.5" id="mapOne">
      <app-country-map />
    </div>
  </div>

  <div class="flex flex-col gap-5">
    <template v-for="country in countries" :key="country.name">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="relative size-8 shrink-0 overflow-hidden rounded-lg">
            <img class="size-full object-cover" :src="country.img" :alt="country.alt" />
          </div>
          <div>
            <p class="text-sm font-semibold text-gray-800 dark:text-white/90">
              {{ country.name }}
            </p>
            <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">
              {{ country.customers }}
            </span>
          </div>
        </div>

        <div class="flex items-center justify-center">
          <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ country.percentage }}
          </p>
        </div>
      </div>
    </template></div>
</div>
</template>
