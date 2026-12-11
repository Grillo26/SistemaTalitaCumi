<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const isCheckedDefault = ref(false)
const isChecked = ref(true)
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>

    <div class="flex flex-wrap items-center gap-6 sm:gap-8">
      <!-- Default -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppButton :class="['peer relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-md border shadow-theme-xs outline-hidden transition-colors', (
            isCheckedDefault
              ? 'border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
              : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400'
          )]" variant="unstyled" type="button" id="checkbox-default" @click="isCheckedDefault = !isCheckedDefault" tag="button">
          <template v-if="isCheckedDefault">
            <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 6L9 17l-5-5" />
            </svg>
          </template>
        </AppButton>
        <label class="cursor-pointer text-sm font-medium text-gray-700 select-none dark:text-gray-300" data-slot="field-label" for="checkbox-default" @click="$event.preventDefault(); isCheckedDefault = !isCheckedDefault">
          Default
        </label>
      </div>

      <!-- Checked -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppButton :class="['peer relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-md border shadow-theme-xs outline-hidden transition-colors', (
            isChecked
              ? 'border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
              : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400'
          )]" variant="unstyled" type="button" id="checkbox-checked" @click="isChecked = !isChecked" tag="button">
          <template v-if="isChecked">
            <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 6L9 17l-5-5" />
            </svg>
          </template>
        </AppButton>
        <label class="cursor-pointer text-sm font-medium text-gray-700 select-none dark:text-gray-300" data-slot="field-label" for="checkbox-checked" @click="$event.preventDefault(); isChecked = !isChecked">
          Checked
        </label>
      </div>

      <!-- Disabled -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppButton class="peer relative flex size-4 shrink-0 cursor-not-allowed items-center justify-center rounded-md border border-gray-200 bg-transparent text-gray-300 shadow-none outline-hidden dark:border-gray-800 dark:text-gray-600" variant="unstyled" type="button" id="checkbox-disabled" disabled tag="button">
          <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5" />
          </svg>
        </AppButton>
        <label class="cursor-not-allowed text-sm font-medium text-gray-400 dark:text-gray-600" data-slot="field-label" for="checkbox-disabled">
          Disabled
        </label>
      </div>
    </div>
  
</template>
