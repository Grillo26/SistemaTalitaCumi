<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { validateChangePassword } from './schema';
import { ChangePasswordErrors, ChangePasswordFormData } from './types';
const props = withDefaults(defineProps<{ isOpen?: boolean }>(), { isOpen: false })
const emit = defineEmits<{ (e: 'openChange', value: boolean): void; (e: 'submitSuccess', value: ChangePasswordFormData): void }>()
const isOpen = computed(() => props.isOpen)
const openChange = { emit: (...args: any[]) => (emit as any)('openChange', ...args) }
const submitSuccess = { emit: (...args: any[]) => (emit as any)('submitSuccess', ...args) }
const formData = ref<ChangePasswordFormData>({
    currentPassword: '',
    newPassword: '',
    confirmPassword: '',
  })
const errors = ref<ChangePasswordErrors>({})
function clearError(field: keyof ChangePasswordFormData) {
    if (errors.value[field]) {
      delete errors.value[field];
    }
  }
function closeModal() {
    openChange.emit(false);
  }
function onSubmit() {
    errors.value = validateChangePassword(formData.value);
    if (Object.keys(errors.value).length > 0) {
      return;
    }

    submitSuccess.emit({ ...formData.value });
    closeModal();
  }
watch(() => [props.isOpen], () => {
    if (true) {
      formData.value = {
        currentPassword: '',
        newPassword: '',
        confirmPassword: '',
      };
      errors.value = {};
    }
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <template v-if="isOpen">
      <div class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity" @click="closeModal()"></div>

        <!-- Dialog Box -->
        <div class="relative w-full max-w-[calc(100%-2rem)] sm:max-w-146 rounded-3xl border border-gray-200 bg-white p-6 sm:p-10 shadow-xl dark:border-gray-800 dark:bg-[#1E2635]" @click="$event.stopPropagation()">
          <!-- Close Button -->
          <AppButton class="absolute end-3 top-3 z-10 flex size-9 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 cursor-pointer dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white" variant="unstyled" type="button" aria-label="Close" @click="closeModal()" tag="button">
            <svg class="size-5" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="sr-only">Close</span>
          </AppButton>

          <!-- Header -->
          <div class="mb-5 flex flex-col gap-2 pe-10 text-start">
            <h3 class="text-xl sm:text-2xl font-semibold text-gray-800 dark:text-white/90">
              Change Password
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Use a strong password to protect your account
            </p>
          </div>

          <form class="space-y-5" noValidate @ngSubmit="onSubmit()">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Current Password
              </label>
              <AppInput :class="['h-11 w-full rounded-lg border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
                  errors.currentPassword
                    ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                    : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
                )]" v-model="formData.currentPassword" unstyled type="password" name="currentPassword" placeholder="Enter current password" @update:model-value="clearError('currentPassword')" />
              <template v-if="errors.currentPassword">
                <p class="text-xs text-red-500 mt-1">{{ errors.currentPassword }}</p>
              </template>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                New Password
              </label>
              <AppInput :class="['h-11 w-full rounded-lg border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
                  errors.newPassword
                    ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                    : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
                )]" v-model="formData.newPassword" unstyled type="password" name="newPassword" placeholder="Enter new password" @update:model-value="clearError('newPassword')" />
              <template v-if="errors.newPassword">
                <p class="text-xs text-red-500 mt-1">{{ errors.newPassword }}</p>
              </template>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Confirm Password
              </label>
              <AppInput :class="['h-11 w-full rounded-lg border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
                  errors.confirmPassword
                    ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                    : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
                )]" v-model="formData.confirmPassword" unstyled type="password" name="confirmPassword" placeholder="Confirm new password" @update:model-value="clearError('confirmPassword')" />
              <template v-if="errors.confirmPassword">
                <p class="text-xs text-red-500 mt-1">{{ errors.confirmPassword }}</p>
              </template>
            </div>

            <!-- Footer -->
            <div class="flex flex-col-reverse justify-end gap-3 pt-2 sm:flex-row">
              <AppButton class="shadow-theme-xs flex h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-800 cursor-pointer dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 dark:hover:text-gray-200" variant="unstyled" type="button" @click="closeModal()" tag="button">
                Close
              </AppButton>
              <AppButton class="shadow-theme-xs flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 cursor-pointer dark:bg-brand-500 dark:hover:bg-brand-600" variant="unstyled" type="submit" tag="button">
                Save Changes
              </AppButton>
            </div>
          </form>
        </div>
      </div>
    </template>
  
</template>
