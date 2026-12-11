<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppAuthPageLayout from '@/layout/shell/auth-page-layout/AuthPageLayout.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <app-auth-page-layout>
      <div class="flex w-full flex-1 flex-col lg:w-1/2">
        <div class="mx-auto w-full max-w-md pt-10">
          <Link class="inline-flex items-center text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300" href="/">
            <svg class="size-5 stroke-current rtl:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M12.7083 5L7.5 10.2083L12.7083 15.4167" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Back to dashboard
          </Link>
        </div>

        <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
          <div class="mb-5 sm:mb-8">
            <h1 class="mb-2 text-title-sm font-semibold text-gray-800 sm:text-title-md dark:text-white/90">
              Forgot Your Password?
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Enter the email address linked to your account, and we’ll send you
              a link to reset your password.
            </p>
          </div>

          <div>
            <form @submit="$event.preventDefault()">
              <div class="space-y-5">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="email">
                    Email <span class="text-error-500">*</span>
                  </label>
                  <AppInput class="w-full" type="email" id="email" name="email" placeholder="Enter your email" />
                </div>

                <div>
                  <app-button variant="primary" type="submit" className="w-full">
                    Send Reset Link
                  </app-button>
                </div>
              </div>
            </form>

            <div class="mt-5">
              <p class="text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
                Wait, I remember my password...
                <Link class="text-brand-500 hover:text-brand-600 dark:text-brand-400" href="/signin">
                  Click here
                </Link>
              </p>
            </div>
          </div>
        </div>
      </div>
    </app-auth-page-layout>
  
</template>
