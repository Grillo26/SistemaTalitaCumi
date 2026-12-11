<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()

</script>

<template>
<div class="relative">
  <div class="overflow-hidden">
    <img class="w-full rounded-xl border border-gray-200 dark:border-gray-800" src="/images/grid-image/image-01.png" alt="Cover" />
  </div>
</div>

</template>
