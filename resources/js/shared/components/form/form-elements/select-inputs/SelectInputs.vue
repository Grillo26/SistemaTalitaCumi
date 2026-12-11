<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppSelectInput from '@/shared/components/form/form-elements/select-inputs/SelectInput.vue'
import AppMultipleSelectInput from '@/shared/components/form/form-elements/select-inputs/MultipleSelectInput.vue'
import AppComboboxSelectInput from '@/shared/components/form/form-elements/select-inputs/ComboboxSelectInput.vue'
</script>

<template>
<app-component-card title="Select Inputs">
  <div class="space-y-6">
    <app-select-input />
    <app-multiple-select-input />
    <app-combobox-select-input />
  </div>
</app-component-card>
</template>
