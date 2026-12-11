<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppVideoAspectRatioPreviews from '@/pages/ui-elements/videos/components/aspect-ratio/AspectRatio.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Videos" />

  <app-video-aspect-ratio-previews />
</div>
</template>
