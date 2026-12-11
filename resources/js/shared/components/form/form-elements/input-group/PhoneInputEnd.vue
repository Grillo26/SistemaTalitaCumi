<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <div class="group/field flex w-full gap-2 data-[invalid=true]:text-red-500 dark:data-[invalid=true]:text-red-400 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none group-data-[disabled=true]/field:opacity-50 dark:text-gray-400" data-slot="field-label">
        Phone
      </label>
      <div class="group/input-group relative flex h-11 w-full min-w-0 items-center overflow-hidden rounded-[10px] border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:focus-within:border-brand-500/40">
        <AppInput class="h-full flex-1 rounded-none border-0 bg-transparent py-2.5 ps-4 pe-3.5 text-sm font-normal text-gray-800 shadow-none outline-hidden placeholder:text-gray-400 focus:outline-hidden focus:ring-0 dark:bg-transparent dark:text-white/90 dark:placeholder:text-gray-500" unstyled type="tel" placeholder="+1 (555) 000-0000" />
        <div class="relative flex h-full items-center self-stretch border-s border-gray-200 p-0 dark:border-gray-800">
          <select class="h-full cursor-pointer appearance-none border-0 border-none bg-transparent py-0 ps-3.5 pe-8 text-sm font-medium text-gray-700 shadow-none outline-hidden focus:border-0 focus:border-none focus:outline-hidden focus:ring-0 dark:text-gray-300 dark:hover:text-white dark:focus:text-white" defaultValue="US">
            <option class="text-gray-700 dark:bg-gray-900 dark:text-gray-300" value="US">US</option>
            <option class="text-gray-700 dark:bg-gray-900 dark:text-gray-300" value="GB">GB</option>
            <option class="text-gray-700 dark:bg-gray-900 dark:text-gray-300" value="CA">CA</option>
            <option class="text-gray-700 dark:bg-gray-900 dark:text-gray-300" value="AU">AU</option>
          </select>
          <svg class="pointer-events-none absolute end-2.5 size-4 text-gray-500 dark:text-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>
      </div>
    </div>
  
</template>
