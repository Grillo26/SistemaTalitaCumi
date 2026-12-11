<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppEmailInput from '@/shared/components/form/form-elements/input-group/EmailInput.vue'
import AppPhoneInputStart from '@/shared/components/form/form-elements/input-group/PhoneInputStart.vue'
import AppPhoneInputEnd from '@/shared/components/form/form-elements/input-group/PhoneInputEnd.vue'
import AppUrlInput from '@/shared/components/form/form-elements/input-group/UrlInput.vue'
import AppCopyInput from '@/shared/components/form/form-elements/input-group/CopyInput.vue'
</script>

<template>
<app-component-card title="Input Group">
  <div class="space-y-6">
    <app-email-input />
    <app-phone-input-start />
    <app-phone-input-end />
    <app-url-input />
    <app-copy-input />
  </div>
</app-component-card>
</template>
