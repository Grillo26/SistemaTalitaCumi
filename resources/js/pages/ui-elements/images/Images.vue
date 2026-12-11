<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppResponsiveImage from '@/pages/ui-elements/images/components/responsive/Responsive.vue'
import AppTwoColumnImageGrid from '@/pages/ui-elements/images/components/two-column-grid/TwoColumnGrid.vue'
import AppThreeColumnImageGrid from '@/pages/ui-elements/images/components/three-column-grid/ThreeColumnGrid.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Images" />
  <div class="space-y-5 sm:space-y-6">
    <app-component-card title="Responsive image">
      <app-responsive-image />
    </app-component-card>
    <app-component-card title="Image in 2 Grid">
      <app-two-column-image-grid />
    </app-component-card>
    <app-component-card title="Image in 3 Grid">
      <app-three-column-image-grid />
    </app-component-card>
  </div>
</div>
</template>
