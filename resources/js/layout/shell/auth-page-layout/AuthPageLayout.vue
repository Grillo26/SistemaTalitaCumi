<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppGridShape from '@/shared/components/common/grid-shape/GridShape.vue'
import AppThemeToggleTwo from '@/shared/components/common/theme-toggle-two/ThemeToggleTwo.vue'
import ToastHost from '@/core/components/ToastHost.vue'
import { Head, Link, usePage } from '@inertiajs/vue3'

const page = usePage()
const title = computed(() => (page.props.title as string | undefined) ?? 'Sistema Talita Cumi')
</script>

<template>
<Head :title="title" />
<ToastHost />
<div class="relative p-6 bg-white z-1 dark:bg-gray-900 sm:p-0">
  <div class="relative flex flex-col justify-center w-full h-screen lg:flex-row dark:bg-gray-900 sm:p-0">
    <slot></slot>
    <div class="items-center hidden w-full h-full lg:w-1/2 bg-brand-950 dark:bg-white/5 lg:grid relative">
      <div class="flex items-center justify-center z-1">
        <!-- ===== Common Grid Shape Start ===== -->
        <app-grid-shape />
        <div class="flex flex-col items-center max-w-xs">
          <Link class="block mb-4" href="/">
            <img width="231" height="48" src="/images/logo/auth-logo.svg" alt="Logo" />
          </Link>
          <p class="text-center text-gray-400 dark:text-white/60">
            Sistema de gestión Talita Cumi
          </p>
        </div>
      </div>
    </div>
    <div class="fixed z-50 hidden bottom-6 ltr:right-6 rtl:left-6 sm:block">
      <app-theme-toggle-two />
    </div>
  </div>
</div>

</template>
