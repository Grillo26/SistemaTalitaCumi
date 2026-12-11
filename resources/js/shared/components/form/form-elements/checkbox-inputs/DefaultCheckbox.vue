<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const isCheckedOne = ref(false)
const isCheckedTwo = ref(true)
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>

    <div class="flex flex-row items-center gap-6">
      <!-- Unchecked -->
      <AppButton :class="['peer relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-md border shadow-theme-xs outline-hidden transition-colors', (
          isCheckedOne
            ? 'border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
            : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400'
        )]" variant="unstyled" type="button" aria-label="Default unchecked checkbox" @click="isCheckedOne = !isCheckedOne" tag="button">
        <template v-if="isCheckedOne">
          <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5" />
          </svg>
        </template>
      </AppButton>

      <!-- Checked -->
      <AppButton :class="['peer relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-md border shadow-theme-xs outline-hidden transition-colors', (
          isCheckedTwo
            ? 'border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600 dark:border-brand-500 dark:bg-brand-500'
            : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400'
        )]" variant="unstyled" type="button" aria-label="Checked checkbox" @click="isCheckedTwo = !isCheckedTwo" tag="button">
        <template v-if="isCheckedTwo">
          <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5" />
          </svg>
        </template>
      </AppButton>

      <!-- Disabled Checked -->
      <AppButton class="peer relative flex size-4 shrink-0 cursor-not-allowed items-center justify-center rounded-md border border-gray-200 bg-transparent text-gray-300 shadow-none outline-hidden dark:border-gray-800 dark:text-gray-600" variant="unstyled" type="button" disabled aria-label="Disabled checked checkbox" tag="button">
        <svg class="size-3" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 6L9 17l-5-5" />
        </svg>
      </AppButton>
    </div>
  
</template>
