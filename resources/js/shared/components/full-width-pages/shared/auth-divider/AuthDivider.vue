<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ label?: string; className?: string }>(), { label: 'Or', className: '' })
const emit = defineEmits<{}>()
const label = computed(() => props.label)
const className = computed(() => props.className)

</script>

<template>
<div :class="('relative py-3 sm:py-5 ' + className)">
  <div class="absolute inset-0 flex items-center">
    <div class="w-full border-t border-gray-200 dark:border-gray-800"></div>
  </div>
  <div class="relative flex justify-center text-sm">
    <span class="bg-white p-2 text-gray-400 sm:px-5 sm:py-2 dark:bg-gray-900">
      {{ label }}
    </span>
  </div>
</div>

</template>
