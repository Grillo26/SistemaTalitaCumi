<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppAlert from '@/shared/components/ui/alert/Alert.vue'
</script>

<template>
<div class="space-y-4">
  <app-alert variant="default" title="Default Message" message="Be cautious when performing this action." :showLink="true" linkHref="/" linkText="Learn more" />

  <app-alert variant="default" title="Default Message" message="Be cautious when performing this action." :showLink="false" />
</div>

</template>
