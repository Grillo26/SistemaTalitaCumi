<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultRadioButtons from '@/shared/components/form/form-elements/radio-buttons/DefaultRadioButtons.vue'
import AppLabeledRadioButtons from '@/shared/components/form/form-elements/radio-buttons/LabeledRadioButtons.vue'
</script>

<template>
<app-component-card title="Radio Buttons">
  <div class="space-y-6">
    <app-default-radio-buttons />
    <app-labeled-radio-buttons />
  </div>
</app-component-card>
</template>
