<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultTextarea from '@/shared/components/form/form-elements/textarea-input/DefaultTextarea.vue'
import AppDisabledTextarea from '@/shared/components/form/form-elements/textarea-input/DisabledTextarea.vue'
import AppErrorTextarea from '@/shared/components/form/form-elements/textarea-input/ErrorTextarea.vue'
import AppInputGroupTextarea from '@/shared/components/form/form-elements/textarea-input/InputGroupTextarea.vue'
</script>

<template>

    <app-component-card title="Textarea input field">
      <div class="space-y-6">
        <app-default-textarea />
        <app-disabled-textarea />
        <app-error-textarea />
        <app-input-group-textarea />
      </div>
    </app-component-card>
  
</template>
