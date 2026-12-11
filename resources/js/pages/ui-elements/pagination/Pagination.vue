<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const textPage = ref(1)
const textIconPage = ref(1)
const iconPage = ref(1)
const defaultPage = ref(1)
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPagination from '@/shared/components/ui/pagination/Pagination.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Pagination" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Pagination with Text">
          <app-pagination :currentPage="textPage" :totalPages="10" variant="text" @pageChange="textPage = $event" />
        </app-component-card>

        <app-component-card title="Pagination with Text and Icon">
          <app-pagination :currentPage="textIconPage" :totalPages="10" variant="text-icon" @pageChange="textIconPage = $event" />
        </app-component-card>

        <app-component-card title="Pagination with Icon">
          <app-pagination :currentPage="iconPage" :totalPages="10" variant="icon" @pageChange="iconPage = $event" />
        </app-component-card>

        <app-component-card title="Default Pagination">
          <app-pagination :currentPage="defaultPage" :totalPages="10" variant="default" @pageChange="defaultPage = $event" />
        </app-component-card>
      </div>
    </div>
  
</template>
