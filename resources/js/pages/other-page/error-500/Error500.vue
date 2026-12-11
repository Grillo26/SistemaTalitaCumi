<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppErrorPageLayout from '@/shared/components/common/error-page-layout/ErrorPageLayout.vue'
</script>

<template>

    <app-error-page-layout title="ERROR" message="We can’t seem to find the page you are looking for!" imageLight="/images/error/500.svg" imageDark="/images/error/500-dark.svg" imageAlt="500" />
  
</template>
