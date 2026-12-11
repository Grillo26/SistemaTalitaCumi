<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; invoiceId?: string }>(), { title: 'Invoice', invoiceId: '#34834' })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const invoiceId = computed(() => props.invoiceId)

</script>

<template>

    <h3 class="text-title-sm sm:text-title-md font-medium text-gray-800 dark:text-white/90">
      {{ title }}
    </h3>
    <p class="text-sm sm:text-base font-normal text-gray-700 dark:text-gray-300">
      ID : {{ invoiceId }}
    </p>
  
</template>
