<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <div class="group/field flex w-full gap-2 data-[invalid=true]:text-red-500 dark:data-[invalid=true]:text-red-400 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-400 select-none group-data-[disabled=true]/field:opacity-50 dark:text-gray-500" data-slot="field-label">
        Email
      </label>
      <AppInput class="h-11 w-full min-w-0 rounded-[10px] border border-gray-200 bg-gray-100/50 py-2.5 ps-4 pe-4 text-sm font-normal text-gray-400 shadow-none outline-hidden cursor-not-allowed dark:border-gray-800 dark:bg-gray-800/50 dark:text-gray-500" unstyled type="email" value="info@tailadmin.com" disabled />
    </div>
  
</template>
