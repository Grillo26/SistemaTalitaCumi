<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import flatpickr from 'flatpickr';
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const dateInputRefEl = useTemplateRef<HTMLElement>('dateInputRefEl')
const dateInputRef = { get nativeElement() { return dateInputRefEl.value } } as any
const fp = ref<flatpickr.Instance>()
onMounted(async () => { await nextTick(); 
    if (dateInputRef.nativeElement) {
      fp.value = flatpickr(dateInputRef.nativeElement, {
        mode: 'single',
        dateFormat: 'm/d/Y',
      });
    }
  })
onUnmounted(() => {
    fp.value?.destroy();
  })
</script>

<template>

    <div class="group/field flex w-full gap-2 data-[invalid=true]:text-red-500 dark:data-[invalid=true]:text-red-400 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none group-data-[disabled=true]/field:opacity-50 dark:text-gray-400" data-slot="field-label">
        Date Picker Input
      </label>
      <div class="relative">
        <input class="h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-10 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-100/50 disabled:text-gray-400 disabled:shadow-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40 dark:disabled:border-gray-800 dark:disabled:bg-gray-800/50" ref="dateInputRefEl" type="text" placeholder="mm/dd/yyy" />
        <span class="pointer-events-none absolute end-3.5 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
          <svg class="size-5" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M8 2a.75.75 0 01.75.75v1h6.5v-1a.75.75 0 011.5 0v1h1.75A2.25 2.25 0 0120.75 6v13a2.25 2.25 0 01-2.25 2.25h-13A2.25 2.25 0 013.25 19V6A2.25 2.25 0 015.5 3.75h1.75v-1A.75.75 0 018 2zm0 3.25H5.5a.75.75 0 00-.75.75v2.25h14.5V6a.75.75 0 00-.75-.75H8zm11.25 4.5H4.75V19c0 .414.336.75.75.75h13a.75.75 0 00.75-.75V9.75z" fill="currentColor" />
          </svg>
        </span>
      </div>
    </div>
  
</template>
