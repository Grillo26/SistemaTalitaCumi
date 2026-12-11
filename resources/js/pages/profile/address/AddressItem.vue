<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ label?: string; value?: string; className?: string }>(), { label: '', value: '', className: '' })
const emit = defineEmits<{}>()
const label = computed(() => props.label)
const value = computed(() => props.value)
const className = computed(() => props.className)

</script>

<template>

    <div :class="(className)">
      <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">
        {{ label }}
      </p>
      <p class="text-sm font-medium text-gray-800 dark:text-white/90">
        {{ value }}
      </p>
    </div>
  
</template>
