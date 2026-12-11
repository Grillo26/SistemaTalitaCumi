<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppErrorInput from '@/shared/components/form/form-elements/input-states/ErrorInput.vue'
import AppSuccessInput from '@/shared/components/form/form-elements/input-states/SuccessInput.vue'
import AppDisabledInput from '@/shared/components/form/form-elements/input-states/DisabledInput.vue'
</script>

<template>
<app-component-card title="Input States" desc="Validation styles for error, success and disabled states on form controls.">
  <div class="space-y-6">
    <app-error-input />
    <app-success-input />
    <app-disabled-input />
  </div>
</app-component-card>
</template>
