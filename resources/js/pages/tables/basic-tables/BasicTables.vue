<script setup lang="ts">
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppTableOne from '@/pages/tables/components/basic-tables/table-one/TableOne.vue'
import AppTableTwo from '@/pages/tables/components/basic-tables/table-two/TableTwo.vue'
import AppTableThree from '@/pages/tables/components/basic-tables/table-three/TableThree.vue'
import AppTableFour from '@/pages/tables/components/basic-tables/table-four/TableFour.vue'
import AppTableFive from '@/pages/tables/components/basic-tables/table-five/TableFive.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Basic Tables" />
      <div class="space-y-6">
        <app-component-card title="Basic Table 1">
          <app-table-one />
        </app-component-card>
        <app-component-card title="Basic Table 2">
          <app-table-two />
        </app-component-card>
        <app-component-card title="Basic Table 3">
          <app-table-three />
        </app-component-card>
        <app-component-card title="Basic Table 4">
          <app-table-four />
        </app-component-card>
        <app-component-card title="Basic Table 5">
          <app-table-five />
        </app-component-card>
      </div>
    </div>
  
</template>
