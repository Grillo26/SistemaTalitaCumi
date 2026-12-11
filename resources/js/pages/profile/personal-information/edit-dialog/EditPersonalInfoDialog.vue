<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { PersonalInfo } from '../types';
import { validatePersonalInfo } from './schema';
import { PersonalInfoErrors, PersonalInfoFormData } from './types';
const props = withDefaults(defineProps<{ isOpen?: boolean; initialData: PersonalInfo }>(), { isOpen: false })
const emit = defineEmits<{ (e: 'openChange', value: boolean): void; (e: 'save', value: PersonalInfo): void }>()
const isOpen = computed(() => props.isOpen)
const initialData = computed(() => props.initialData)
const openChange = { emit: (...args: any[]) => (emit as any)('openChange', ...args) }
const save = { emit: (...args: any[]) => (emit as any)('save', ...args) }
const avatarFileUrl = ref<string | null>(null)
const formData = ref<PersonalInfoFormData>({
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    bio: '',
    facebook: '',
    x: '',
    linkedin: '',
    instagram: '',
    avatarUrl: '',
  })
const errors = ref<PersonalInfoErrors>({})
const previewAvatarUrl = computed(() => {
    return avatarFileUrl.value || formData.value.avatarUrl || initialData.value?.avatarUrl || '/images/user/user-01.jpg';
  })
const initialLetter = computed(() => {
    const name = formData.value.firstName?.trim() || initialData.value?.firstName?.trim() || 'M';
    return name[0].toUpperCase();
  })
function clearError(field: keyof PersonalInfoFormData) {
    if (errors.value[field]) {
      delete errors.value[field];
    }
  }
function closeModal() {
    avatarFileUrl.value = null;
    openChange.emit(false);
  }
function onSubmit() {
    errors.value = validatePersonalInfo(formData.value);
    if (Object.keys(errors.value).length > 0) {
      return;
    }

    const updatedFullName = `${formData.value.firstName.trim()} ${formData.value.lastName.trim()}`.trim();
    const updated: PersonalInfo = {
      ...initialData.value,
      avatarUrl: previewAvatarUrl.value,
      fullName: updatedFullName || initialData.value.fullName,
      firstName: formData.value.firstName.trim(),
      lastName: formData.value.lastName.trim(),
      email: formData.value.email.trim(),
      phone: formData.value.phone.trim(),
      bio: formData.value.bio?.trim() ?? '',
      socialLinks: {
        facebook: formData.value.facebook?.trim() ?? '',
        x: formData.value.x?.trim() ?? '',
        linkedin: formData.value.linkedin?.trim() ?? '',
        instagram: formData.value.instagram?.trim() ?? '',
      },
    };

    save.emit(updated);
    closeModal();
  }
watch(() => [props.isOpen, props.initialData], () => {
    if (true) {
      if (initialData.value) {
        avatarFileUrl.value = null;
        errors.value = {};
        formData.value = {
          firstName: initialData.value.firstName || '',
          lastName: initialData.value.lastName || '',
          email: initialData.value.email || '',
          phone: initialData.value.phone || '',
          bio: initialData.value.bio || '',
          facebook: initialData.value.socialLinks?.facebook || '',
          x: initialData.value.socialLinks?.x || '',
          linkedin: initialData.value.socialLinks?.linkedin || '',
          instagram: initialData.value.socialLinks?.instagram || '',
          avatarUrl: initialData.value.avatarUrl || '',
        };
      }
    }
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppAvatarUploadSection from '@/pages/profile/personal-information/edit-dialog/AvatarUploadSection.vue'
import AppPersonalDetailsFields from '@/pages/profile/personal-information/edit-dialog/PersonalDetailsFields.vue'
import AppSocialLinksFields from '@/pages/profile/personal-information/edit-dialog/SocialLinksFields.vue'
</script>

<template>

    <template v-if="isOpen">
      <div class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity" @click="closeModal()"></div>

        <!-- Dialog Box -->
        <div class="relative w-full max-w-2xl max-h-[90vh] overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-xl dark:border-gray-800 dark:bg-[#1E2635]" @click="$event.stopPropagation()">
          <!-- Close Button -->
          <AppButton class="absolute end-3 top-3 z-10 flex size-9 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 cursor-pointer dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white" variant="unstyled" type="button" aria-label="Close" @click="closeModal()" tag="button">
            <svg class="size-5" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="sr-only">Close</span>
          </AppButton>

          <div class="max-h-[90vh] overflow-y-auto p-6 sm:p-8 custom-scrollbar">
            <!-- Header -->
            <div class="flex flex-col gap-1 pe-10 sm:gap-2">
              <h3 class="text-xl font-semibold text-gray-800 sm:text-2xl dark:text-white/90">
                Edit Personal Information
              </h3>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                Update your details to keep your profile up-to-date.
              </p>
            </div>

            <form class="mt-4 flex flex-col gap-6" noValidate @ngSubmit="onSubmit()">
              <app-avatar-upload-section class="block" :previewAvatarUrl="previewAvatarUrl" :fullName="initialData.fullName" :fallbackLetter="initialLetter" @avatarChange="avatarFileUrl = $event" />

              <app-personal-details-fields class="block" :formData="formData" :errors="errors" @fieldChange="clearError($event)" />

              <app-social-links-fields class="block" :formData="formData" />

              <!-- Footer Actions -->
              <div class="flex flex-col-reverse justify-end gap-3 pt-3 sm:flex-row">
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
      </div>
    </template>
  
</template>
