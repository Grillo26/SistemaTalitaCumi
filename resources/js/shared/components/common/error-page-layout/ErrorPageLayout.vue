<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; message?: string; imageLight?: string; imageDark?: string; imageAlt?: string; imageWrapperClass?: string; titleAbove?: boolean }>(), { title: 'ERROR', message: '', imageLight: '/images/error/500.svg', imageDark: '/images/error/500-dark.svg', imageAlt: '', imageWrapperClass: 'mx-auto w-full', titleAbove: true })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const message = computed(() => props.message)
const imageLight = computed(() => props.imageLight)
const imageDark = computed(() => props.imageDark)
const imageAlt = computed(() => props.imageAlt)
const imageWrapperClass = computed(() => props.imageWrapperClass)
const titleAbove = computed(() => props.titleAbove)
const year = ref(new Date().getFullYear())
import AppGridShape from '@/shared/components/common/grid-shape/GridShape.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6">
      <app-grid-shape />

      <div class="mx-auto w-full max-w-[242px] text-center sm:max-w-[492px]">
        <template v-if="titleAbove">
          <h1 class="mb-8 text-title-md font-bold text-gray-800 xl:text-title-2xl dark:text-white/90">
            {{ title }}
          </h1>
        </template>

        <div :class="(imageWrapperClass)">
          <img class="w-full dark:hidden" :src="imageLight" :alt="imageAlt" />
          <img class="hidden w-full dark:block" :src="imageDark" :alt="imageAlt" />
        </div>

        <template v-if="!titleAbove">
          <h1 class="mb-2 mt-10 text-title-md font-bold text-gray-800 xl:text-title-2xl dark:text-white/90">
            {{ title }}
          </h1>
        </template>

        <p class="mb-6 mt-6 text-base text-gray-700 sm:text-lg dark:text-gray-400">
          {{ message }}
        </p>

        <Link class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200" href="/">
          Back to Home Page
        </Link>
      </div>

      <p class="absolute inset-x-0 bottom-6 text-center text-sm text-gray-500 dark:text-gray-400">
        &copy; {{ year }} - TailAdmin
      </p>
    </div>
  
</template>
