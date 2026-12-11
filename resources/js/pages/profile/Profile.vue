<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppPersonalInformation from '@/pages/profile/personal-information/PersonalInformation.vue'
import AppAddress from '@/pages/profile/address/Address.vue'
import AppSecurity from '@/pages/profile/security/Security.vue'
import AppDanger from '@/pages/profile/danger/Danger.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Profile" />
  <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
    <h3 class="mb-5 text-lg font-semibold text-gray-800 lg:mb-7 dark:text-white/90">
      Profile
    </h3>
    <div class="space-y-6">
      <app-personal-information class="block" />
      <app-address class="block" />
      <app-security class="block" />
      <app-danger class="block" />
    </div>
  </div>
</div>

</template>
