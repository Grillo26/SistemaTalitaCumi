<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ProgressBarSize = 'sm' | 'md' | 'lg' | 'xl';
type ProgressBarLabel = 'none' | 'outside' | 'inside';
const props = withDefaults(defineProps<{ progress?: number; size?: ProgressBarSize; label?: ProgressBarLabel; className?: string }>(), { progress: 0, size: 'sm', label: 'none', className: '' })
const emit = defineEmits<{}>()
const progress = computed(() => props.progress)
const size = computed(() => props.size)
const label = computed(() => props.label)
const className = computed(() => props.className)
const sizeClass = computed(() => {
    return {
      sm: 'h-2',
      md: 'h-3',
      lg: 'h-4',
      xl: 'h-5',
    }[size.value];
  })

</script>

<template>

    <div :class="['flex items-center', (className)]">
      <div :class="['relative w-full rounded-full bg-gray-200 dark:bg-gray-800', (sizeClass)]">
        <div :class="['absolute start-0 h-full rounded-full bg-brand-500', { 'flex': label === 'inside', 'items-center': label === 'inside', 'justify-center': label === 'inside' }]" :style="{ width: progress + '%' }">
          <template v-if="label === 'inside'">
            <span class="text-[10px] font-medium leading-tight text-white">
              {{ progress }}%
            </span>
          </template>
        </div>
      </div>

      <template v-if="label === 'outside'">
        <span class="ms-3 text-sm font-medium text-gray-700 dark:text-gray-400">
          {{ progress }}%
        </span>
      </template>
    </div>
  
</template>
