<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ className?: string }>(), { className: '' })
const emit = defineEmits<{}>()
const className = computed(() => props.className)
import AppSignUpHeader from '@/shared/components/full-width-pages/auth/sign-up/Header.vue'
import AppSignUpFormFields from '@/shared/components/full-width-pages/auth/sign-up/Form.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>
<div :class="('no-scrollbar flex w-full flex-1 flex-col overflow-y-auto lg:w-1/2 ' + className)">
  <div class="mx-auto mb-5 w-full max-w-md sm:pt-10">
    <Link class="inline-flex items-center text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300" href="/">
      <svg class="rtl:rotate-180" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M15 18l-6-6 6-6" />
      </svg>
      Volver al panel
    </Link>
  </div>

  <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
    <div>
      <app-sign-up-header />

      <div>
        <app-sign-up-form-fields />

        <div class="mt-5">
          <p class="text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
            ¿Ya tienes una cuenta?{{' '}}
            <Link class="text-brand-500 hover:text-brand-600 dark:text-brand-400" href="/login">
              Inicia sesión
            </Link>
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

</template>
