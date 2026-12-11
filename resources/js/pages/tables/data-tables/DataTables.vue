<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDataTableOne from '@/pages/tables/components/data-tables/data-table-one/DataTableOne.vue'
import AppDataTableTwo from '@/pages/tables/components/data-tables/data-table-two/DataTableTwo.vue'
import AppDataTableThree from '@/pages/tables/components/data-tables/data-table-three/DataTableThree.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Data Tables" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Data Table 1">
          <app-data-table-one />
        </app-component-card>

        <app-component-card title="Data Table 2">
          <app-data-table-two />
        </app-component-card>

        <app-component-card title="Data Table 3">
          <app-data-table-three />
        </app-component-card>
      </div>
    </div>
  
</template>
