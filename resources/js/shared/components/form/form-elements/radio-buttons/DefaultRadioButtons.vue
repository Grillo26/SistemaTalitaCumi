<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const selectedValue = ref<string>('option1')
import AppRadio from '@/shared/components/ui/radio/Radio.vue'
</script>

<template>

    <div class="flex flex-row items-center gap-6">
      <!-- Option 1 (Selected) -->
      <AppRadio :checked="selectedValue === 'option1'" value="option1" ariaLabel="Option 1" @change="selectedValue = $event as string"></AppRadio>

      <!-- Option 2 -->
      <AppRadio :checked="selectedValue === 'option2'" value="option2" ariaLabel="Option 2" @change="selectedValue = $event as string"></AppRadio>

      <!-- Option 3 (Disabled) -->
      <AppRadio :checked="selectedValue === 'option3'" value="option3" ariaLabel="Option 3 (disabled)" :disabled="true" @change="selectedValue = $event as string"></AppRadio>
    </div>
  
</template>
