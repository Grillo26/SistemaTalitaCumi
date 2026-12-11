<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const selectedValue = ref<string>('selected')
import AppRadio from '@/shared/components/ui/radio/Radio.vue'
</script>

<template>

    <div class="flex flex-wrap items-center gap-6 sm:gap-8">
      <!-- Default -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppRadio value="default" radioId="radio-default" :checked="selectedValue === 'default'" @change="selectedValue = $event as string"></AppRadio>
        <label class="cursor-pointer text-sm font-medium text-gray-700 select-none dark:text-gray-300" data-slot="field-label" for="radio-default">
          Default
        </label>
      </div>

      <!-- Selected -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppRadio value="selected" radioId="radio-selected" :checked="selectedValue === 'selected'" @change="selectedValue = $event as string"></AppRadio>
        <label class="cursor-pointer text-sm font-medium text-gray-700 select-none dark:text-gray-300" data-slot="field-label" for="radio-selected">
          Selected
        </label>
      </div>

      <!-- Disabled -->
      <div class="group/field flex w-auto items-center gap-2.5" role="group" data-slot="field" data-orientation="horizontal">
        <AppRadio value="disabled" radioId="radio-disabled" :disabled="true" :checked="selectedValue === 'disabled'" @change="selectedValue = $event as string"></AppRadio>
        <label class="cursor-not-allowed text-sm font-medium text-gray-400 dark:text-gray-600" data-slot="field-label" for="radio-disabled">
          Disabled
        </label>
      </div>
    </div>
  
</template>
