<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()

</script>

<template>
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
  <div>
    <img class="w-full rounded-xl border border-gray-200 dark:border-gray-800" src="/images/grid-image/image-02.png" alt=" grid" />
  </div>

  <div>
    <img class="w-full rounded-xl border border-gray-200 dark:border-gray-800" src="/images/grid-image/image-03.png" alt=" grid" />
  </div>
</div>

</template>
