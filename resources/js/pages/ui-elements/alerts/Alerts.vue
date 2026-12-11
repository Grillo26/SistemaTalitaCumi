<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultAlert from '@/shared/components/ui/alert/default-alert/DefaultAlert.vue'
import AppSuccessAlert from '@/shared/components/ui/alert/success-alert/SuccessAlert.vue'
import AppWarningAlert from '@/shared/components/ui/alert/warning-alert/WarningAlert.vue'
import AppErrorAlert from '@/shared/components/ui/alert/error-alert/ErrorAlert.vue'
import AppInfoAlert from '@/shared/components/ui/alert/info-alert/InfoAlert.vue'
</script>

<template>
<app-page-breadcrumb pageTitle="Alerts" />
<div class="space-y-5 sm:space-y-6">
  <div>
    <app-component-card title="Default Alert">
      <app-default-alert />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Success Alert">
      <app-success-alert />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Warning Alert">
      <app-warning-alert />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Error Alert">
      <app-error-alert />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Info Alert">
      <app-info-alert />
    </app-component-card>
  </div>
</div>

</template>
