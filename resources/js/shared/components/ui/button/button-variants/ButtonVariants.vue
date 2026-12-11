<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>
<div class="flex flex-wrap items-center gap-4">
  <app-button variant="default">Default</app-button>
  <app-button variant="destructive">Destructive</app-button>
  <app-button variant="outline">Outline</app-button>
  <app-button variant="ghost">Ghost</app-button>
  <app-button variant="link">Link</app-button>
</div>

</template>
