<script setup lang="ts">
import { computed, inject, onMounted, ref } from 'vue'

const props = withDefaults(
  defineProps<{ src: string; alt?: string; className?: string }>(),
  { alt: 'avatar image', className: '' },
)

const avatarState = inject<{ loaded: { value: boolean }; errored: { value: boolean } } | null>(
  'avatarState',
  null,
)
const hasError = ref(false)
const imgRef = ref<HTMLImageElement | null>(null)

const classes = computed(
  () => `aspect-square size-full rounded-full object-cover ${props.className}`.trim(),
)

function onLoad() {
  if (avatarState) avatarState.loaded.value = true
}
function onError() {
  hasError.value = true
  if (avatarState) avatarState.errored.value = true
}

onMounted(() => {
  const img = imgRef.value
  if (!img || !img.complete) return
  if (img.naturalWidth > 0) onLoad()
  else if (props.src) onError()
})
</script>

<template>
  <img
    ref="imgRef"
    data-slot="avatar-image"
    :class="[classes, { hidden: hasError }]"
    :src="src"
    :alt="alt"
    @load="onLoad"
    @error="onError"
  />
</template>
