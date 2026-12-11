<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title: string; desc?: string; className?: string }>(), { desc: '', className: '' })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const desc = computed(() => props.desc)
const className = computed(() => props.className)

</script>

<template>
<div :class="'h-full rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] ' + (className)">
  <!-- Card Header -->
  <div class="px-6 py-5">
    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
      {{ title }}
    </h3>
    <template v-if="desc">
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
      {{ desc }}
    </p>
    </template>
  </div>

  <!-- Card Body -->
  <div class="p-4 border-t border-gray-100 dark:border-gray-800 sm:p-6">
    <div class="space-y-6">
      <slot></slot>
    </div>
  </div>
</div>
</template>
