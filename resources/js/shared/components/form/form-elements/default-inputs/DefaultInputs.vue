<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppBasicInput from '@/shared/components/form/form-elements/default-inputs/BasicInput.vue'
import AppInputWithPlaceholder from '@/shared/components/form/form-elements/default-inputs/InputWithPlaceholder.vue'
import AppDefaultSelectInput from '@/shared/components/form/form-elements/default-inputs/SelectInput.vue'
import AppPasswordInput from '@/shared/components/form/form-elements/default-inputs/PasswordInput.vue'
import AppDatePickerInput from '@/shared/components/form/form-elements/default-inputs/DatePickerInput.vue'
import AppTimeSelectInput from '@/shared/components/form/form-elements/default-inputs/TimeSelectInput.vue'
import AppPaymentInput from '@/shared/components/form/form-elements/default-inputs/PaymentInput.vue'
</script>

<template>
<app-component-card title="Default Inputs">
  <div class="space-y-6">
    <app-basic-input />
    <app-input-with-placeholder />
    <app-default-select-input />
    <app-password-input />
    <app-date-picker-input />
    <app-time-select-input />
    <app-payment-input />
  </div>
</app-component-card>

</template>
