<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDefaultAvatar from '@/shared/components/ui/avatar/default-avatar/DefaultAvatar.vue'
import AppAvatarGroupPreview from '@/shared/components/ui/avatar/avatar-group/AvatarGroup.vue'
import AppOnlineIndicator from '@/shared/components/ui/avatar/online-indicator/OnlineIndicator.vue'
import AppOfflineIndicator from '@/shared/components/ui/avatar/offline-indicator/OfflineIndicator.vue'
import AppBusyIndicator from '@/shared/components/ui/avatar/busy-indicator/BusyIndicator.vue'
</script>

<template>
<app-page-breadcrumb pageTitle="Avatar" />
<div class="space-y-5 sm:space-y-6">
  <div>
    <app-component-card title="Default Avatar">
      <app-default-avatar />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Avatar Group">
      <app-avatar-group-preview />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Avatar with Online Indicator">
      <app-online-indicator />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Avatar with Offline Indicator">
      <app-offline-indicator />
    </app-component-card>
  </div>

  <div>
    <app-component-card title="Avatar with Busy Indicator">
      <app-busy-indicator />
    </app-component-card>
  </div>
</div>

</template>
