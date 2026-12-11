<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPriceTableOne from '@/pages/pricing-tables/components/price-table-one/PriceTableOne.vue'
import AppPriceTableTwo from '@/pages/pricing-tables/components/price-table-two/PriceTableTwo.vue'
import AppPriceTableThree from '@/pages/pricing-tables/components/price-table-three/PriceTableThree.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Pricing Tables" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Pricing Table 1">
          <app-price-table-one />
        </app-component-card>

        <app-component-card title="Pricing Table 2">
          <app-price-table-two />
        </app-component-card>

        <app-component-card title="Pricing Table 3">
          <app-price-table-three />
        </app-component-card>
      </div>
    </div>
  
</template>
