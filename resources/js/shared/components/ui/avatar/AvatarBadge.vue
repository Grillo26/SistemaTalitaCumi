<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ variant?: 'online' | 'offline' | 'busy'; className?: string }>(), { variant: 'online', className: '' })
const emit = defineEmits<{}>()
const variant = computed(() => props.variant)
const className = computed(() => props.className)
const variantClasses = ref<Record<'online' | 'offline' | 'busy', string>>({
    online: 'bg-green-500',
    offline: 'bg-red-500',
    busy: 'bg-amber-500',
  })

</script>

<template>

    <span :class="'text-primary-foreground absolute top-0 end-0 z-10 inline-flex items-center justify-center rounded-full bg-blend-color ring-2 ring-white select-none dark:ring-black\n        group-data-[size=xs]/avatar:size-1.5\n        group-data-[size=sm]/avatar:size-2\n        group-data-[size=default]/avatar:size-2.5\n        group-data-[size=lg]/avatar:size-3\n        group-data-[size=xl]/avatar:size-3.5\n        ' + (variantClasses[variant]) + '\n        ' + (className)" data-slot="avatar-badge" :data-variant="variant"></span>
  
</template>
