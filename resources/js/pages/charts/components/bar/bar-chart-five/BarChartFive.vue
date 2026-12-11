<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const timeLabels = ref([
    '01:00 PM',
    '12:00 PM',
    '11:00 AM',
    '10:00 AM',
    '09:00 AM',
    '08:00 AM',
  ])
const dayLabels = ref(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
const gridSlots = ref([
    // Row 1 (01:00 PM)
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-gray-50 dark:bg-gray-800/60',
    'bg-gray-50 dark:bg-gray-800/60',
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-gray-50 dark:bg-gray-800/60',
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-brand-100 dark:bg-brand-500/20',
    // Row 2 (12:00 PM)
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-brand-200 dark:bg-brand-500/35',
    // Row 3 (11:00 AM)
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-100 dark:bg-brand-500/20',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-300 dark:bg-brand-500/50',
    // Row 4 (10:00 AM)
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-gray-50 dark:bg-gray-800/60',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-500 dark:bg-brand-500',
    // Row 5 (09:00 AM)
    'bg-brand-500 dark:bg-brand-500',
    'bg-brand-500 dark:bg-brand-500',
    'bg-brand-500 dark:bg-brand-500',
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-500 dark:bg-brand-500',
    'bg-brand-500 dark:bg-brand-500',
    // Row 6 (08:00 AM)
    'bg-brand-300 dark:bg-brand-500/50',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-gray-50 dark:bg-gray-800/60',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-200 dark:bg-brand-500/35',
    'bg-brand-400 dark:bg-brand-500/70',
    'bg-brand-500 dark:bg-brand-500',
  ])

</script>

<template>
<div class="max-w-full overflow-x-auto custom-scrollbar">
  <div class="min-w-[560px] xl:min-w-full">
    <div class="flex items-center gap-4">
      <!-- Time axis column -->
      <div class="flex h-[261px] shrink-0 flex-col items-start pb-[30px]">
        <template v-for="(time, index) in timeLabels" :key="index">
          <div class="flex min-h-px w-[55px] flex-1 items-center justify-start text-start">
            <span class="font-outfit text-xs font-normal text-gray-700 dark:text-gray-400">
              {{ time }}
            </span>
          </div>
        </template></div>

      <!-- Tracker grid & Day labels column -->
      <div class="flex flex-1 flex-col gap-7">
        <!-- Heatmap / tracker grid -->
        <div class="grid h-[231.2px] w-full grid-cols-7 grid-rows-6 gap-x-2 gap-y-1">
          <template v-for="(bgClass, index) in gridSlots" :key="index">
            <div :class="('rounded-lg ' + bgClass)"></div>
          </template></div>

        <!-- Day labels row -->
        <div class="flex items-center justify-between text-center font-outfit text-xs font-normal text-gray-700 dark:text-gray-400">
          <template v-for="(day, index) in dayLabels" :key="index">
            <span class="flex-1">
              {{ day }}
            </span>
          </template></div>
      </div>
    </div>
  </div>
</div>

</template>
