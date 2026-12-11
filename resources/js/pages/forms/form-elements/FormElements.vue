<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppDefaultInputs from '@/shared/components/form/form-elements/default-inputs/DefaultInputs.vue'
import AppSelectInputs from '@/shared/components/form/form-elements/select-inputs/SelectInputs.vue'
import AppTextareaInput from '@/shared/components/form/form-elements/textarea-input/TextareaInput.vue'
import AppInputStates from '@/shared/components/form/form-elements/input-states/InputStates.vue'
import AppInputGroup from '@/shared/components/form/form-elements/input-group/InputGroup.vue'
import AppFileInput from '@/shared/components/form/form-elements/file-input/FileInput.vue'
import AppCheckboxInputs from '@/shared/components/form/form-elements/checkbox-inputs/CheckboxInputs.vue'
import AppRadioButtons from '@/shared/components/form/form-elements/radio-buttons/RadioButtons.vue'
import AppToggleSwitch from '@/shared/components/form/form-elements/toggle-switch/ToggleSwitch.vue'
import AppDropzone from '@/shared/components/form/form-elements/dropzone/Dropzone.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Form Elements" />
  <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="space-y-6">
      <app-default-inputs />
      <app-select-inputs />
      <app-textarea-input />
      <app-input-states />
    </div>
    <div class="space-y-6">
      <app-input-group />
      <app-file-input />
      <app-checkbox-inputs />
      <app-radio-buttons />
      <app-toggle-switch />
      <app-dropzone />
    </div>
  </div>
</div>
</template>
