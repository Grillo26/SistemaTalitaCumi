<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppErrorPageLayout from '@/shared/components/common/error-page-layout/ErrorPageLayout.vue'
</script>

<template>

    <app-error-page-layout title="SUCCESS !" message="Awesome! Your message has been sent successfully. Our support team will get back to you as soon as possible." imageLight="/images/error/success.svg" imageDark="/images/error/success-dark.svg" imageAlt="success" imageWrapperClass="mx-auto mb-10 w-full max-w-[100px] sm:max-w-[160px]" :titleAbove="false" />
  
</template>
