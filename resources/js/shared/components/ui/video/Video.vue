<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type AspectRatio = '16:9' | '4:3' | '21:9' | '1:1';
const props = withDefaults(defineProps<{ videoId?: string; aspectRatio?: AspectRatio; title?: string; className?: string }>(), { videoId: '', aspectRatio: '16:9', title: 'YouTube video', className: '' })
const emit = defineEmits<{}>()
const videoId = computed(() => props.videoId)
const aspectRatio = computed(() => props.aspectRatio)
const title = computed(() => props.title)
const className = computed(() => props.className)
const aspectRatioClass = computed(() => {
    const map: Record<AspectRatio, string> = {
      '16:9': 'aspect-video',
      '4:3': 'aspect-4/3',
      '21:9': 'aspect-21/9',
      '1:1': 'aspect-square',
    };
    return map[aspectRatio.value] || 'aspect-video';
  })
const containerClasses = computed(() => {
    return `overflow-hidden rounded-lg ${aspectRatioClass.value} ${className.value}`.trim();
  })
const safeEmbedUrl = computed(() => `https://www.youtube.com/embed/${videoId.value}`)

</script>

<template>
<div :class="(containerClasses)">
  <iframe class="h-full w-full" :src="safeEmbedUrl" :title="title" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
</div>

</template>
