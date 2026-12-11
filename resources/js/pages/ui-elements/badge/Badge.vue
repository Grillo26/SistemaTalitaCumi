<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppSolidVariant from '@/shared/components/ui/badge/solid-variant/SolidVariant.vue'
import AppLightVariant from '@/shared/components/ui/badge/light-variant/LightVariant.vue'
import AppGhostVariant from '@/shared/components/ui/badge/ghost-variant/GhostVariant.vue'
import AppSolidVariantWithLeadingIcon from '@/shared/components/ui/badge/solid-variant-with-leading-icon/SolidVariantWithLeadingIcon.vue'
import AppLightVariantWithLeadingIcon from '@/shared/components/ui/badge/light-variant-with-leading-icon/LightVariantWithLeadingIcon.vue'
import AppGhostVariantWithLeadingIcon from '@/shared/components/ui/badge/ghost-variant-with-leading-icon/GhostVariantWithLeadingIcon.vue'
import AppSolidVariantWithTrailingIcon from '@/shared/components/ui/badge/solid-variant-with-trailing-icon/SolidVariantWithTrailingIcon.vue'
import AppLightVariantWithTrailingIcon from '@/shared/components/ui/badge/light-variant-with-trailing-icon/LightVariantWithTrailingIcon.vue'
import AppGhostVariantWithTrailingIcon from '@/shared/components/ui/badge/ghost-variant-with-trailing-icon/GhostVariantWithTrailingIcon.vue'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Badges" />
  <div class="space-y-5 sm:space-y-6">
    <app-component-card title="With Solid Background">
      <app-solid-variant />
    </app-component-card>

    <app-component-card title="With Light Background">
      <app-light-variant />
    </app-component-card>

    <app-component-card title="Ghost Variant">
      <app-ghost-variant />
    </app-component-card>

    <app-component-card title="Solid Background with Leading Icon">
      <app-solid-variant-with-leading-icon />
    </app-component-card>

    <app-component-card title="Light Background with Leading Icon">
      <app-light-variant-with-leading-icon />
    </app-component-card>

    <app-component-card title="Ghost Variant with Leading Icon">
      <app-ghost-variant-with-leading-icon />
    </app-component-card>

    <app-component-card title="Solid Background with Trailing Icon">
      <app-solid-variant-with-trailing-icon />
    </app-component-card>

    <app-component-card title="Light Background with Trailing Icon">
      <app-light-variant-with-trailing-icon />
    </app-component-card>

    <app-component-card title="Ghost Variant with Trailing Icon">
      <app-ghost-variant-with-trailing-icon />
    </app-component-card>
  </div>
</div>
</template>
