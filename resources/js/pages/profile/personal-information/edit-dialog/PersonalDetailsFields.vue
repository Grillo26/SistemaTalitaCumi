<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { PersonalInfoErrors, PersonalInfoFormData } from './types';
const props = withDefaults(defineProps<{ formData: PersonalInfoFormData; errors?: PersonalInfoErrors }>(), {errors: () => ({})})
const emit = defineEmits<{ (e: 'fieldChange', value: keyof PersonalInfoFormData): void }>()
const formData = computed(() => props.formData)
const errors = computed(() => props.errors)
const fieldChange = { emit: (...args: any[]) => (emit as any)('fieldChange', ...args) }
function onFieldChange(field: keyof PersonalInfoFormData) {
    fieldChange.emit(field);
  }
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppTextarea from '@/shared/components/ui/textarea/AppTextarea.vue'
</script>

<template>

    <div class="space-y-4">
      <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
        Personal Information
      </h3>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            First Name <span class="text-red-500">*</span>
          </label>
          <AppInput :class="['h-11 w-full rounded-[10px] border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
              errors.firstName
                ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
            )]" v-model="formData.firstName" unstyled type="text" placeholder="Enter first name" @update:model-value="onFieldChange('firstName')" />
          <template v-if="errors.firstName">
            <p class="text-xs text-red-500 mt-1">{{ errors.firstName }}</p>
          </template>
        </div>

        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Last Name <span class="text-red-500">*</span>
          </label>
          <AppInput :class="['h-11 w-full rounded-[10px] border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
              errors.lastName
                ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
            )]" v-model="formData.lastName" unstyled type="text" placeholder="Enter last name" @update:model-value="onFieldChange('lastName')" />
          <template v-if="errors.lastName">
            <p class="text-xs text-red-500 mt-1">{{ errors.lastName }}</p>
          </template>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Email Address <span class="text-red-500">*</span>
          </label>
          <AppInput :class="['h-11 w-full rounded-[10px] border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
              errors.email
                ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
            )]" v-model="formData.email" unstyled type="email" placeholder="info@example.com" @update:model-value="onFieldChange('email')" />
          <template v-if="errors.email">
            <p class="text-xs text-red-500 mt-1">{{ errors.email }}</p>
          </template>
        </div>

        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Phone <span class="text-red-500">*</span>
          </label>
          <AppInput :class="['h-11 w-full rounded-[10px] border appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', (
              errors.phone
                ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/40 dark:text-red-400'
                : 'border-gray-300 text-gray-800 focus:border-brand-300 focus:ring-brand-500/20 dark:border-gray-700 dark:focus:border-brand-800'
            )]" v-model="formData.phone" unstyled type="text" placeholder="+09 363 398 46" @update:model-value="onFieldChange('phone')" />
          <template v-if="errors.phone">
            <p class="text-xs text-red-500 mt-1">{{ errors.phone }}</p>
          </template>
        </div>
      </div>

      <div class="group/field flex w-full flex-col gap-2">
        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
          Bio
        </label>
        <AppTextarea class="w-full rounded-[10px] border border-gray-300 appearance-none px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" v-model="formData.bio" unstyled rows="3" placeholder="Write a brief bio..." @update:model-value="onFieldChange('bio')"></AppTextarea>
      </div>
    </div>
  
</template>
