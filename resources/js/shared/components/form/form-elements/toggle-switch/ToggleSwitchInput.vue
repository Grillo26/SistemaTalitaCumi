<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const activeSwitch = ref(true)
const inactiveSwitch = ref(false)
import AppSwitch from '@/shared/components/ui/switch/Switch.vue'
</script>

<template>

    <div class="flex items-center gap-7">
      <app-switch :checked="activeSwitch" size="sm" ariaLabel="Active switch" @checkedChange="activeSwitch = $event"></app-switch>

      <app-switch :checked="inactiveSwitch" size="sm" ariaLabel="Inactive switch" @checkedChange="inactiveSwitch = $event"></app-switch>
    </div>
  
</template>
