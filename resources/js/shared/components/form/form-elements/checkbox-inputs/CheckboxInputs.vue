<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultCheckbox from '@/shared/components/form/form-elements/checkbox-inputs/DefaultCheckbox.vue'
import AppLabeledCheckbox from '@/shared/components/form/form-elements/checkbox-inputs/LabeledCheckbox.vue'
</script>

<template>

    <app-component-card title="Checkboxes">
      <div class="space-y-6">
        <app-default-checkbox />
        <app-labeled-checkbox />
      </div>
    </app-component-card>
  
</template>
