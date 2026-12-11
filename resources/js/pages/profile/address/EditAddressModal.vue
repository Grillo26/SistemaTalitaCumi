<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { validateAddress } from './schema';
import type { AddressData } from './types';
const props = withDefaults(defineProps<{ isOpen?: boolean; initialData?: AddressData }>(), {isOpen: false, initialData: () => ({
    country: '',
    cityState: '',
    postalCode: '',
    taxId: '',
  })})
const emit = defineEmits<{ (e: 'openChange', value: boolean): void; (e: 'save', value: AddressData): void }>()
const isOpen = computed(() => props.isOpen)
const initialData = computed(() => props.initialData)
const openChange = { emit: (...args: any[]) => (emit as any)('openChange', ...args) }
const save = { emit: (...args: any[]) => (emit as any)('save', ...args) }
const formData = ref<AddressData>({
    country: '',
    cityState: '',
    postalCode: '',
    taxId: '',
  })
const errors = ref<Partial<Record<keyof AddressData, string>>>({})
function onClose() {
    openChange.emit(false);
  }
function onSubmit(event?: Event) {
    if (event) {
      event.preventDefault();
    }
    errors.value = validateAddress(formData.value);
    if (Object.keys(errors.value).length === 0) {
      save.emit({ ...formData.value });
      openChange.emit(false);
    }
  }
watch(() => [props.isOpen, props.initialData], () => {
    if (true && isOpen.value) {
      formData.value = { ...initialData.value };
      errors.value = {};
    }
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <template v-if="isOpen">
      <div class="fixed inset-0 z-99999 flex items-center justify-center p-4 overflow-y-auto">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity" @click="onClose()"></div>

        <!-- Modal Content / Card -->
        <div class="relative w-full max-w-[calc(100%-2rem)] sm:max-w-146 rounded-3xl border border-gray-200 bg-white p-6 sm:p-10 shadow-theme-lg dark:border-gray-800 dark:bg-[#1E2635] z-10 my-auto" @click="$event.stopPropagation()">
          <!-- Top-end circular close button -->
          <AppButton class="absolute end-3 top-3 z-10 flex size-9 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700 cursor-pointer dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white" variant="unstyled" type="button" aria-label="Close" @click="onClose()" tag="button">
            <svg class="size-5" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="sr-only">Close</span>
          </AppButton>

          <!-- Header -->
          <div class="pe-14 text-start">
            <h3 class="text-xl sm:text-2xl font-semibold text-gray-800 dark:text-white/90">
              Edit Address
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
              Update your details to keep your profile up-to-date.
            </p>
          </div>

          <!-- Form fields -->
          <form class="mt-6 space-y-6" noValidate @ngSubmit="onSubmit($event)">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 sm:gap-6">
              <!-- Country -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300" for="address-country">
                  Country
                </label>
                <AppInput :class="['h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', ({
                    'border-red-500 focus:border-red-500 focus:ring-red-500/20':
                      errors.country
                  })]" v-model="formData.country" unstyled id="address-country" type="text" name="country" placeholder="Country" />
                <template v-if="errors.country">
                  <span class="text-xs text-red-500">{{ errors.country }}</span>
                </template>
              </div>

              <!-- City/State -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300" for="address-city-state">
                  City/State
                </label>
                <AppInput :class="['h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', ({
                    'border-red-500 focus:border-red-500 focus:ring-red-500/20':
                      errors.cityState
                  })]" v-model="formData.cityState" unstyled id="address-city-state" type="text" name="cityState" placeholder="City/State" />
                <template v-if="errors.cityState">
                  <span class="text-xs text-red-500">{{
                    errors.cityState
                  }}</span>
                </template>
              </div>

              <!-- Postal Code -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300" for="address-postal-code">
                  Postal Code
                </label>
                <AppInput :class="['h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', ({
                    'border-red-500 focus:border-red-500 focus:ring-red-500/20':
                      errors.postalCode
                  })]" v-model="formData.postalCode" unstyled id="address-postal-code" type="text" name="postalCode" placeholder="Postal Code" />
                <template v-if="errors.postalCode">
                  <span class="text-xs text-red-500">{{
                    errors.postalCode
                  }}</span>
                </template>
              </div>

              <!-- TAX ID -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300" for="address-tax-id">
                  TAX ID
                </label>
                <AppInput :class="['h-11 w-full rounded-[10px] border border-gray-300 bg-white px-4 py-2.5 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', ({
                    'border-red-500 focus:border-red-500 focus:ring-red-500/20':
                      errors.taxId
                  })]" v-model="formData.taxId" unstyled id="address-tax-id" type="text" name="taxId" placeholder="TAX ID" />
                <template v-if="errors.taxId">
                  <span class="text-xs text-red-500">{{ errors.taxId }}</span>
                </template>
              </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex justify-end gap-3 pt-2">
              <AppButton class="h-11 rounded-[10px] border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 dark:hover:text-white cursor-pointer" variant="unstyled" type="button" @click="onClose()" tag="button">
                Close
              </AppButton>
              <AppButton class="h-11 rounded-[10px] bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 cursor-pointer" variant="unstyled" type="submit" tag="button">
                Save Changes
              </AppButton>
            </div>
          </form>
        </div>
      </div>
    </template>
  
</template>
