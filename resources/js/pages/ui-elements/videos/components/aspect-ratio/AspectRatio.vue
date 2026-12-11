<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppVideo from '@/shared/components/ui/video/Video.vue'
</script>

<template>
<div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-2">
  <div class="space-y-5 sm:space-y-6">
    <app-component-card title="Video Ratio 16:9">
      <app-video videoId="dQw4w9WgXcQ" />
    </app-component-card>
    <app-component-card title="Video Ratio 4:3">
      <app-video videoId="dQw4w9WgXcQ" aspectRatio="4:3" />
    </app-component-card>
  </div>
  <div class="space-y-5 sm:space-y-6">
    <app-component-card title="Video Ratio 21:9">
      <app-video videoId="dQw4w9WgXcQ" aspectRatio="21:9" />
    </app-component-card>
    <app-component-card title="Video Ratio 1:1">
      <app-video videoId="dQw4w9WgXcQ" aspectRatio="1:1" />
    </app-component-card>
  </div>
</div>

</template>
