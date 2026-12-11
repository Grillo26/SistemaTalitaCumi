<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppBlankCard from '@/pages/blank/components/BlankCard.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Blank Page" />
      <app-blank-card />
    </div>
  
</template>
