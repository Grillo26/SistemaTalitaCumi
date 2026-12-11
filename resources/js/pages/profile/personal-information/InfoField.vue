<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ label?: string; value?: string }>(), { label: '', value: '' })
const emit = defineEmits<{}>()
const label = computed(() => props.label)
const value = computed(() => props.value)

</script>

<template>

    <div class="flex flex-col gap-1 sm:gap-2">
      <p class="text-xs sm:text-sm font-normal text-gray-500 dark:text-gray-400">
        {{ label }}
      </p>
      <p class="text-sm sm:text-base font-medium text-gray-800 dark:text-white/90">
        {{ value || '—' }}
      </p>
    </div>
  
</template>
