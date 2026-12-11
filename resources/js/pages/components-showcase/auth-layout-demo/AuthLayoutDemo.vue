<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const email = ref('')
const password = ref('')
function onSubmit(event: Event): void {
    event.preventDefault();
  }
import AppAuthLoginLayout from '@/shared/components/full-width-pages/auth/auth-login-layout/AuthLoginLayout.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <app-auth-login-layout>
      <div class="section-wave flex w-full items-center justify-center p-6 lg:w-1/2">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg sm:p-8 dark:border-gray-800 dark:bg-gray-900">
          <Link class="mb-6 inline-flex items-center gap-2 text-sm text-gray-500 transition-colors hover:text-gray-800 dark:text-gray-400 dark:hover:text-white" href="/components">
            <svg class="size-4 rtl:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M12.5 15L7.5 10L12.5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Back to components
          </Link>

          <h1 class="text-2xl font-semibold text-gray-800 dark:text-white/90">
            Sign in
          </h1>
          <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Demo of the auth layout with slideshow and speed lines.
          </p>

          <form class="mt-6 space-y-4" @submit="onSubmit($event)">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="auth-email">
                Email
              </label>
              <AppInput class="w-full" v-model="email" id="auth-email" name="email" type="email" placeholder="you@example.com" />
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="auth-password">
                Password
              </label>
              <AppInput class="w-full" v-model="password" id="auth-password" name="password" type="password" placeholder="••••••••" />
            </div>

            <app-button variant="primary" type="submit" className="w-full">
              Sign in
            </app-button>
          </form>

          <p class="mt-6 text-center text-xs text-gray-400">
            Layout demo · TailAdmin Angular
          </p>
        </div>
      </div>
    </app-auth-login-layout>
  
</template>
