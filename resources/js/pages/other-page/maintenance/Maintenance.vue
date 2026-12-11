<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppErrorPageLayout from '@/shared/components/common/error-page-layout/ErrorPageLayout.vue'
</script>

<template>

    <app-error-page-layout title="MAINTENANCE" message="Our Site is Currently under maintenance. We will be back shortly. Thank you for your patience." imageLight="/images/error/maintenance.svg" imageDark="/images/error/maintenance-dark.svg" imageAlt="maintenance" imageWrapperClass="mx-auto mb-10 w-full max-w-[155px] sm:max-w-[204px]" :titleAbove="false" />
  
</template>
