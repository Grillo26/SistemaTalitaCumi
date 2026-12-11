<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const images = ref([
    '/images/carousel/carousel-01.png',
    '/images/carousel/carousel-02.png',
    '/images/carousel/carousel-03.png',
    '/images/carousel/carousel-04.png',
  ])
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppCarousel from '@/shared/components/ui/carousel/Carousel.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Carousel" />

      <div class="grid grid-cols-1 gap-5 xl:grid-cols-2 xl:gap-6">
        <app-component-card title="Slides Only">
          <app-carousel :images="images" :showNavigation="false" :showPagination="false" />
        </app-component-card>

        <app-component-card title="With controls">
          <app-carousel :images="images" :showNavigation="true" :showPagination="false" />
        </app-component-card>

        <app-component-card title="With indicators">
          <app-carousel :images="images" :showNavigation="false" :showPagination="true" />
        </app-component-card>

        <app-component-card title="With controls and indicators">
          <app-carousel :images="images" :showNavigation="true" :showPagination="true" />
        </app-component-card>
      </div>
    </div>
  
</template>
