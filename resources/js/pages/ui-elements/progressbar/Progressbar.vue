<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppProgressBar from '@/shared/components/ui/progress-bar/ProgressBar.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Progressbar" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Default Progress Bar">
          <div class="w-full space-y-5 sm:max-w-[320px]">
            <app-progress-bar :progress="55" />
            <app-progress-bar :progress="85" />
            <app-progress-bar :progress="35" />
          </div>
        </app-component-card>

        <app-component-card title="Progress Bar In Multiple Sizes">
          <div class="w-full space-y-4 sm:max-w-[320px]">
            <app-progress-bar :progress="55" size="sm" />
            <app-progress-bar :progress="55" size="md" />
            <app-progress-bar :progress="55" size="lg" />
            <app-progress-bar :progress="55" size="xl" />
          </div>
        </app-component-card>

        <app-component-card title="Progress Bar with Outside Label">
          <div class="w-full space-y-5 sm:max-w-[320px]">
            <app-progress-bar :progress="40" label="outside" />
            <app-progress-bar :progress="70" label="outside" />
            <app-progress-bar :progress="30" label="outside" />
          </div>
        </app-component-card>

        <app-component-card title="Progress Bar with Inside Label">
          <div class="w-full space-y-5 sm:max-w-[320px]">
            <app-progress-bar :progress="40" size="lg" label="inside" />
            <app-progress-bar :progress="70" size="lg" label="inside" />
            <app-progress-bar :progress="30" size="lg" label="inside" />
          </div>
        </app-component-card>
      </div>
    </div>
  
</template>
