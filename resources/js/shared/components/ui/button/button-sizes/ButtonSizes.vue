<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>
<div class="flex flex-wrap items-center gap-4">
  <app-button size="xs">Button Text</app-button>
  <app-button size="sm">Button Text</app-button>
  <app-button size="default">Button Text</app-button>
  <app-button size="lg">Button Text</app-button>
</div>

</template>
