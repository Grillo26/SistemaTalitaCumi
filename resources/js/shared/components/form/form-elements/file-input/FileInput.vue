<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultFileInput from '@/shared/components/form/form-elements/file-input/DefaultFileInput.vue'
</script>

<template>

    <app-component-card title="File Input">
      <div class="space-y-6">
        <app-default-file-input />
      </div>
    </app-component-card>
  
</template>
