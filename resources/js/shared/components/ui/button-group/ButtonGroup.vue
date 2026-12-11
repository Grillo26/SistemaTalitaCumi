<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ButtonGroupOrientation = 'horizontal' | 'vertical';
const props = withDefaults(defineProps<{ orientation?: ButtonGroupOrientation; ariaLabel?: string; className?: string }>(), { orientation: 'horizontal', ariaLabel: '', className: '' })
const emit = defineEmits<{}>()
const orientation = computed(() => props.orientation)
const ariaLabel = computed(() => props.ariaLabel)
const className = computed(() => props.className)
const groupClasses = computed(() => {
    const baseClasses =
      "flex w-fit items-stretch *:focus-visible:relative *:focus-visible:z-10 has-[>[data-slot=button-group]]:gap-2 has-[select[aria-hidden=true]:last-child]:[&>[data-slot=select-trigger]:last-of-type]:rounded-e-lg [&>[data-slot=select-trigger]:not([class*='w-'])]:w-fit [&>input]:flex-1";

    const orientationClasses: Record<ButtonGroupOrientation, string> = {
      horizontal:
        '[&>[data-slot]:has(~[data-slot])]:rounded-e-none [&>[data-slot]~[data-slot]]:rounded-s-none [&>[data-slot]~[data-slot]]:border-s-0',
      vertical:
        'flex-col [&>[data-slot]:has(~[data-slot])]:rounded-b-none [&>[data-slot]~[data-slot]]:rounded-t-none [&>[data-slot]~[data-slot]]:border-t-0',
    };

    return `${baseClasses} ${orientationClasses[orientation.value]} ${className.value}`.trim();
  })

</script>

<template>

    <slot></slot>
  
</template>
