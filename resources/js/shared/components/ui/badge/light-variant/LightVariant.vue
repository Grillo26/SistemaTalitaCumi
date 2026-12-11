<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
</script>

<template>
<div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6">
  <app-badge variant="light" color="primary">Primary</app-badge>
  <app-badge variant="light" color="success">Success</app-badge>
  <app-badge variant="light" color="error">Error</app-badge>
  <app-badge variant="light" color="warning">Warning</app-badge>
  <app-badge variant="light" color="info">Info</app-badge>
  <app-badge variant="light" color="gray">Gray</app-badge>
</div>

</template>
