<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppBadge from '@/shared/components/ui/badge/Badge.vue'
</script>

<template>
<div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6">
  <app-badge variant="ghost" color="primary">Primary</app-badge>
  <app-badge variant="ghost" color="success">Success</app-badge>
  <app-badge variant="ghost" color="error">Error</app-badge>
  <app-badge variant="ghost" color="warning">Warning</app-badge>
  <app-badge variant="ghost" color="info">Info</app-badge>
  <app-badge variant="ghost" color="gray">Gray</app-badge>
</div>

</template>
