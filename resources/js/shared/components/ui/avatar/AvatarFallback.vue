<script setup lang="ts">
import { computed, inject } from 'vue'

const props = withDefaults(defineProps<{ className?: string }>(), { className: '' })

const avatarState = inject<{ loaded: { value: boolean }; errored: { value: boolean } } | null>(
  'avatarState',
  null,
)

const visible = computed(() => !avatarState || avatarState.errored.value || !avatarState.loaded.value)
const classes = computed(
  () =>
    `absolute inset-0 flex size-full items-center justify-center rounded-full bg-[#F3F4F6] text-sm text-gray-700 group-data-[size=sm]/avatar:text-xs group-data-[size=xs]/avatar:text-xs dark:bg-[rgba(255,255,255,0.05)] dark:text-gray-400 ${props.className}`.trim(),
)
</script>

<template>
  <span v-if="visible" data-slot="avatar-fallback" :class="classes">
    <slot />
  </span>
</template>
