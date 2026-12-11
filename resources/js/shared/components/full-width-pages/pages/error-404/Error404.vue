<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { Error404Props } from './types';
const props = withDefaults(defineProps<{ title?: string; description?: string; homeLinkText?: string; homeHref?: string; className?: string }>(), { title: 'ERROR', description: 'We can’t seem to find the page you are looking for!', homeLinkText: 'Back to Home Page', homeHref: '/', className: '' })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const description = computed(() => props.description)
const homeLinkText = computed(() => props.homeLinkText)
const homeHref = computed(() => props.homeHref)
const className = computed(() => props.className)
const currentYear = ref<number>(new Date().getFullYear())
import AppGridShape from '@/shared/components/common/grid-shape/GridShape.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <div :class="'relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6 ' + (className)">
      <app-grid-shape />

      <div class="mx-auto w-full max-w-60.5 text-center sm:max-w-118">
        <h1 class="text-title-md xl:text-title-2xl mb-8 font-bold text-gray-800 dark:text-white/90">
          {{ title }}
        </h1>

        <img class="dark:hidden mx-auto" src="/images/error/404.svg" alt="404" width="472" height="152" />
        <img class="hidden dark:block mx-auto" src="/images/error/404-dark.svg" alt="404" width="472" height="152" />

        <p class="mt-10 mb-6 text-base text-gray-700 sm:text-lg dark:text-gray-400">
          {{ description }}
        </p>

        <Link class="inline-flex h-12.5 items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 dark:hover:text-gray-200" href="homeHref">
          {{ homeLinkText }}
        </Link>
      </div>

      <p class="absolute start-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
        &copy; {{ currentYear }} - TailAdmin
      </p>
    </div>
  
</template>
