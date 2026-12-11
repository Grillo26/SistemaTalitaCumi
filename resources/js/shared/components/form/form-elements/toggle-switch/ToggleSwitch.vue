<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppToggleSwitchInput from '@/shared/components/form/form-elements/toggle-switch/ToggleSwitchInput.vue'
</script>

<template>
<app-component-card title="Toggle switch input">
  <app-toggle-switch-input />
</app-component-card>
</template>
