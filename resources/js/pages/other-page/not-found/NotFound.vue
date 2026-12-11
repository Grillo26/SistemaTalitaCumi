<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppError404 from '@/shared/components/full-width-pages/pages/error-404/Error404.vue'
</script>

<template>
<app-error-404 />
</template>
