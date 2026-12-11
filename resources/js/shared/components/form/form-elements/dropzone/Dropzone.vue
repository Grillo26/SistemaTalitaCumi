<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDropzoneInput from '@/shared/components/form/form-elements/dropzone/DropzoneInput.vue'
</script>

<template>
<app-component-card title="Dropzone">
  <app-dropzone-input />
</app-component-card>
</template>
