<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { PersonalInfoFormData } from './types';
const props = defineProps<{ formData: PersonalInfoFormData }>()
const emit = defineEmits<{}>()
const formData = computed(() => props.formData)
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <div class="space-y-4">
      <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
        Social Links
      </h3>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Facebook
          </label>
          <AppInput class="h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40" v-model="formData.facebook" unstyled type="url" placeholder="https://facebook.com/username" />
        </div>

        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            X.com
          </label>
          <AppInput class="h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40" v-model="formData.x" unstyled type="url" placeholder="https://x.com/username" />
        </div>

        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Linkedin
          </label>
          <AppInput class="h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40" v-model="formData.linkedin" unstyled type="url" placeholder="https://linkedin.com/in/username" />
        </div>

        <div class="group/field flex w-full flex-col gap-2">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Instagram
          </label>
          <AppInput class="h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40" v-model="formData.instagram" unstyled type="url" placeholder="https://instagram.com/username" />
        </div>
      </div>
    </div>
  
</template>
