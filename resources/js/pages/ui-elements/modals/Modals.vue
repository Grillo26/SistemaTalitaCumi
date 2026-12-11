<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const defaultOpen = ref(false)
const centeredOpen = ref(false)
const formOpen = ref(false)
const fullscreenOpen = ref(false)
const successOpen = ref(false)
const infoOpen = ref(false)
const warningOpen = ref(false)
const errorOpen = ref(false)
const alerts = ref([
    {
      key: 'success',
      title: 'Well Done!',
      bgClass: 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400',
      buttonClass: 'bg-success-500 hover:bg-success-600',
    },
    {
      key: 'info',
      title: 'Information Alert!',
      bgClass: 'bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-400',
      buttonClass: 'bg-blue-light-500 hover:bg-blue-light-600',
    },
    {
      key: 'warning',
      title: 'Warning Alert!',
      bgClass: 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400',
      buttonClass: 'bg-warning-500 hover:bg-warning-600',
    },
    {
      key: 'error',
      title: 'Danger Alert!',
      bgClass: 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400',
      buttonClass: 'bg-error-500 hover:bg-error-600',
    },
  ])
function isAlertOpen(key: string): boolean {
    return {
      success: successOpen.value,
      info: infoOpen.value,
      warning: warningOpen.value,
      error: errorOpen.value,
    }[key] ?? false;
  }
function closeAlert(key: string): void {
    if (key === 'success') successOpen.value = false;
    if (key === 'info') infoOpen.value = false;
    if (key === 'warning') warningOpen.value = false;
    if (key === 'error') errorOpen.value = false;
  }
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppModal from '@/shared/components/ui/modal/Modal.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Modals" />

      <div class="grid grid-cols-1 gap-5 xl:grid-cols-2 xl:gap-6">
        <!-- Default modal -->
        <app-component-card title="Default Modal">
          <app-button size="sm" @btnClick="defaultOpen = true">Open Modal</app-button>

          <app-modal :isOpen="defaultOpen" className="max-w-[600px] p-5 lg:p-10" @close="defaultOpen = false">
            <h4 class="mb-7 text-title-sm font-semibold text-gray-800 dark:text-white/90">
              Modal Heading
            </h4>
            <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
              Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque
              euismod est quis mauris lacinia pharetra. Sed a ligula ac odio
              condimentum aliquet a nec nulla.
            </p>
            <p class="mt-5 text-sm leading-6 text-gray-500 dark:text-gray-400">
              Lorem ipsum dolor sit amet, consectetur adipiscing elit. Pellentesque
              euismod est quis mauris lacinia pharetra.
            </p>
            <div class="mt-8 flex w-full items-center justify-end gap-3">
              <app-button size="sm" variant="outline" @btnClick="defaultOpen = false">
                Close
              </app-button>
              <app-button size="sm" @btnClick="defaultOpen = false">Save Changes</app-button>
            </div>
          </app-modal>
        </app-component-card>

        <!-- Vertically centered -->
        <app-component-card title="Vertically Centered Modal">
          <app-button size="sm" @btnClick="centeredOpen = true">Open Modal</app-button>

          <app-modal :isOpen="centeredOpen" :showCloseButton="false" className="max-w-[507px] p-6 lg:p-10" @close="centeredOpen = false">
            <div class="text-center">
              <h4 class="mb-2 text-2xl font-semibold text-gray-800 sm:text-title-sm dark:text-white/90">
                All Done! Success Confirmed
              </h4>
              <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                Lorem ipsum dolor sit amet, consectetur adipiscing elit.
                Pellentesque euismod est quis mauris lacinia pharetra.
              </p>
              <div class="mt-8 flex w-full items-center justify-center gap-3">
                <app-button size="sm" variant="outline" @btnClick="centeredOpen = false">
                  Close
                </app-button>
                <app-button size="sm" @btnClick="centeredOpen = false">Save Changes</app-button>
              </div>
            </div>
          </app-modal>
        </app-component-card>

        <!-- Form in modal -->
        <app-component-card title="Form In Modal">
          <app-button size="sm" @btnClick="formOpen = true">Open Modal</app-button>

          <app-modal :isOpen="formOpen" className="max-w-[584px] p-5 lg:p-10" @close="formOpen = false">
            <form @submit="$event.preventDefault()">
              <h4 class="mb-6 text-lg font-medium text-gray-800 dark:text-white/90">
                Personal Information
              </h4>

              <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">First Name</label>
                  <AppInput class="w-full" type="text" placeholder="Emirhan" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Last Name</label>
                  <AppInput class="w-full" type="text" placeholder="Boruch" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email</label>
                  <AppInput class="w-full" type="email" placeholder="emirhan@example.com" />
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Phone</label>
                  <AppInput class="w-full" type="text" placeholder="+09 363 398 46" />
                </div>
                <div class="sm:col-span-2">
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bio</label>
                  <AppInput class="w-full" type="text" placeholder="Team Manager" />
                </div>
              </div>

              <div class="mt-6 flex w-full items-center justify-end gap-3">
                <app-button size="sm" variant="outline" @btnClick="formOpen = false">
                  Close
                </app-button>
                <app-button size="sm" @btnClick="formOpen = false">Save Changes</app-button>
              </div>
            </form>
          </app-modal>
        </app-component-card>

        <!-- Fullscreen modal -->
        <app-component-card title="Full Screen Modal">
          <app-button size="sm" @btnClick="fullscreenOpen = true">Open Modal</app-button>

          <app-modal :isOpen="fullscreenOpen" :isFullscreen="true" className="overflow-y-auto p-6 lg:p-10" @close="fullscreenOpen = false">
            <div class="flex min-h-full flex-col justify-between">
              <div>
                <h4 class="mb-7 text-title-sm font-semibold text-gray-800 dark:text-white/90">
                  Modal Heading
                </h4>
                <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                  Lorem ipsum dolor sit amet, consectetur adipiscing elit.
                  Pellentesque euismod est quis mauris lacinia pharetra. Sed a
                  ligula ac odio condimentum aliquet a nec nulla.
                </p>
                <p class="mt-5 text-sm leading-6 text-gray-500 dark:text-gray-400">
                  Lorem ipsum dolor sit amet, consectetur adipiscing elit.
                  Pellentesque euismod est quis mauris lacinia pharetra. Sed a
                  ligula ac odio condimentum aliquet a nec nulla.
                </p>
              </div>
              <div class="mt-8 flex w-full items-center justify-end gap-3">
                <app-button size="sm" variant="outline" @btnClick="fullscreenOpen = false">
                  Close
                </app-button>
                <app-button size="sm" @btnClick="fullscreenOpen = false">Save Changes</app-button>
              </div>
            </div>
          </app-modal>
        </app-component-card>

        <!-- Modal based alerts -->
        <app-component-card title="Modal Based Alerts" className="xl:col-span-2">
          <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-lg bg-success-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-success-600" type="button" @click="successOpen = true">
              Success Alert
            </button>
            <button class="rounded-lg bg-blue-light-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-blue-light-600" type="button" @click="infoOpen = true">
              Info Alert
            </button>
            <button class="rounded-lg bg-warning-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-warning-600" type="button" @click="warningOpen = true">
              Warning Alert
            </button>
            <button class="rounded-lg bg-error-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-error-600" type="button" @click="errorOpen = true">
              Danger Alert
            </button>
          </div>

          <template v-for="alert in alerts" :key="alert.key">
            <app-modal :isOpen="isAlertOpen(alert.key)" className="max-w-[600px] p-5 lg:p-10" @close="closeAlert(alert.key)">
              <div class="text-center">
                <div :class="['mx-auto mb-7 flex size-20 items-center justify-center rounded-full', (alert.bgClass)]">
                  <svg class="size-9" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <template v-if="alert.key === 'success'">
                        <path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5" />
                      </template><template v-else-if="alert.key === 'info'">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5" />
                        <path d="M12 11v5M12 8h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                      </template><template v-else-if="alert.key === 'warning'">
                        <path d="M12 3l9 16H3L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M12 9v4M12 16h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                      </template><template v-else>
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5" />
                        <path d="M9 9l6 6M15 9l-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                      </template>
                  </svg>
                </div>

                <h4 class="mb-2 text-2xl font-semibold text-gray-800 sm:text-title-sm dark:text-white/90">
                  {{ alert.title }}
                </h4>
                <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                  Lorem ipsum dolor sit amet consectetur. Feugiat ipsum libero
                  tempor felis risus nisi non. Quisque eu ut tempor curabitur.
                </p>

                <button :class="['mt-7 flex w-full justify-center rounded-lg px-4 py-3 text-sm font-medium text-white shadow-theme-xs sm:w-auto', (alert.buttonClass)]" type="button" @click="closeAlert(alert.key)">
                  Okay, Got It
                </button>
              </div>
            </app-modal>
          </template></app-component-card>
      </div>
    </div>
  
</template>
