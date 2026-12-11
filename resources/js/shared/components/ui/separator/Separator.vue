<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const BASE =
  'block shrink-0 bg-gray-200 data-[orientation=horizontal]:h-px data-[orientation=horizontal]:w-full data-[orientation=vertical]:w-px data-[orientation=vertical]:self-stretch dark:bg-gray-700';
const props = withDefaults(defineProps<{ className?: string }>(), { className: '' })
const emit = defineEmits<{}>()
const className = computed(() => props.className)
const hostClass = computed(() => {
    return `${BASE} ${className.value}`.trim();
  })

</script>

<template>

</template>
