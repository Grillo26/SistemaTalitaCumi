<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppButtonVariants from '@/shared/components/ui/button/button-variants/ButtonVariants.vue'
import AppButtonSizes from '@/shared/components/ui/button/button-sizes/ButtonSizes.vue'
import AppButtonWithIcon from '@/shared/components/ui/button/button-with-icon/ButtonWithIcon.vue'
import AppButtonGroupDemo from '@/shared/components/ui/button/button-group-demo/ButtonGroupDemo.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Buttons" />
  <div class="space-y-5 sm:space-y-6">
    <div>
      <app-component-card title="Button Variants">
        <app-button-variants />
      </app-component-card>
    </div>
    <div>
      <app-component-card title="Button Sizes">
        <app-button-sizes />
      </app-component-card>
    </div>
    <div>
      <app-component-card title="Button with Icon">
        <app-button-with-icon />
      </app-component-card>
    </div>
    <div>
      <app-component-card title="Button Group">
        <app-button-group-demo />
      </app-component-card>
    </div>
  </div>
</div>

</template>
