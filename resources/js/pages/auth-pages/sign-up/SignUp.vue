<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppAuthPageLayout from '@/layout/shell/auth-page-layout/AuthPageLayout.vue'
import AppSignUpContent from '@/shared/components/full-width-pages/auth/sign-up/SignUp.vue'
</script>

<template>
<app-auth-page-layout>
  <app-sign-up-content />
</app-auth-page-layout>
</template>
