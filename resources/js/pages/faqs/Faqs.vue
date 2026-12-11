<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppFaqsOne from '@/pages/faqs/components/faqs-one/FaqsOne.vue'
import AppFaqsTwo from '@/pages/faqs/components/faqs-two/FaqsTwo.vue'
import AppFaqsThree from '@/pages/faqs/components/faqs-three/FaqsThree.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="FAQs" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Faq’s 1">
          <app-faqs-one />
        </app-component-card>

        <app-component-card title="Faq’s 2">
          <app-faqs-two />
        </app-component-card>

        <app-component-card title="Faq’s 3">
          <app-faqs-three />
        </app-component-card>
      </div>
    </div>
  
</template>
