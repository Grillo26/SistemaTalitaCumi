<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface TabItem { value: string; label: string; badge?: string | number; icon?: string }
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const tabs = ref<TabItem[]>([
    { value: 'overview', label: 'Overview' },
    { value: 'notification', label: 'Notification' },
    { value: 'analytics', label: 'Analytics' },
    { value: 'customers', label: 'Customers' },
  ])
const badgeTabs = ref<TabItem[]>([
    { value: 'overview', label: 'Overview', badge: 8 },
    { value: 'notification', label: 'Notification' },
    { value: 'analytics', label: 'Analytics', badge: 4 },
    { value: 'customers', label: 'Customers', badge: 12 },
  ])
const iconTabs = ref<TabItem[]>([
    {
      value: 'overview',
      label: 'Overview',
      icon: '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 3h5.5v5.5H3V3Zm8.5 0H17v5.5h-5.5V3ZM3 11.5h5.5V17H3v-5.5Zm8.5 0H17V17h-5.5v-5.5Z"/></svg>',
    },
    {
      value: 'notification',
      label: 'Notification',
      icon: '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a5 5 0 00-5 5v3.1L3.6 13a1 1 0 00.9 1.5h11a1 1 0 00.9-1.5L15 10.1V7a5 5 0 00-5-5Zm0 16a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0010 18Z"/></svg>',
    },
    {
      value: 'analytics',
      label: 'Analytics',
      icon: '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 17V9h3v8H3Zm5.5 0V3h3v14h-3Zm5.5 0v-5h3v5h-3Z"/></svg>',
    },
    {
      value: 'customers',
      label: 'Customers',
      icon: '<svg viewBox="0 0 20 20" fill="currentColor"><path d="M7 9a3 3 0 100-6 3 3 0 000 6Zm7 0a2.5 2.5 0 100-5 2.5 2.5 0 000 5ZM2 16.5A4.5 4.5 0 016.5 12h1A4.5 4.5 0 0112 16.5V17H2v-.5Zm12 0V17h4v-.5a4 4 0 00-4-4h-.5a5.5 5.5 0 011.5 3.9Z"/></svg>',
    },
  ])
const labels = ref<Record<string, string>>({
    overview: 'Overview',
    notification: 'Notification',
    analytics: 'Analytics',
    customers: 'Customers',
  })
const contents = ref<Record<string, string>>({
    overview:
      'Overview ipsum dolor sit amet consectetur. Non vitae facilisis urna tortor placerat egestas donec. Faucibus diam gravida enim elit lacus a. Tincidunt fermentum condimentum quis et a et tempus.',
    notification:
      'Notification ipsum dolor sit amet consectetur. Non vitae facilisis urna tortor placerat egestas donec. Faucibus diam gravida enim elit lacus a. Tincidunt fermentum condimentum quis et a et tempus.',
    analytics:
      'Analytics ipsum dolor sit amet consectetur. Non vitae facilisis urna tortor placerat egestas donec. Faucibus diam gravida enim elit lacus a. Tincidunt fermentum condimentum quis et a et tempus.',
    customers:
      'Customers ipsum dolor sit amet consectetur. Non vitae facilisis urna tortor placerat egestas donec. Faucibus diam gravida enim elit lacus a. Tincidunt fermentum condimentum quis et a et tempus.',
  })
const defaultActive = ref('overview')
const underlineActive = ref('overview')
const iconActive = ref('overview')
const badgeActive = ref('overview')
const verticalActive = ref('overview')
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppTabs from '@/shared/components/ui/tabs/Tabs.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Tabs" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Default Tab">
          <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
            <app-tabs :tabs="tabs" :activeValue="defaultActive" variant="default" @tabChange="defaultActive = $event" />
          </div>
          <div class="rounded-b-xl border border-t-0 border-gray-200 p-6 pt-4 dark:border-gray-800">
            <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
              {{ labels[defaultActive] }}
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
              {{ contents[defaultActive] }}
            </p>
          </div>
        </app-component-card>

        <app-component-card title="Tab With Underline">
          <div class="rounded-xl border border-gray-200 p-6 dark:border-gray-800">
            <app-tabs :tabs="tabs" :activeValue="underlineActive" variant="underline" @tabChange="underlineActive = $event" />
            <div class="pt-4">
              <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                {{ labels[underlineActive] }}
              </h3>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ contents[underlineActive] }}
              </p>
            </div>
          </div>
        </app-component-card>

        <app-component-card title="Tab with line and icon">
          <div class="rounded-xl border border-gray-200 p-6 dark:border-gray-800">
            <app-tabs :tabs="iconTabs" :activeValue="iconActive" variant="underline" @tabChange="iconActive = $event" />
            <div class="pt-4">
              <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ contents[iconActive] }}
              </p>
            </div>
          </div>
        </app-component-card>

        <app-component-card title="Tab with badge">
          <div class="rounded-xl border border-gray-200 p-6 dark:border-gray-800">
            <app-tabs :tabs="badgeTabs" :activeValue="badgeActive" variant="underline" @tabChange="badgeActive = $event" />
            <div class="pt-4">
              <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                {{ labels[badgeActive] }}
              </h3>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ contents[badgeActive] }}
              </p>
            </div>
          </div>
        </app-component-card>

        <app-component-card title="Vertical Tab">
          <div class="rounded-xl border border-gray-200 p-6 dark:border-gray-800">
            <div class="flex flex-col gap-6 sm:flex-row sm:gap-8">
              <div class="w-full sm:w-[200px]">
                <app-tabs :tabs="tabs" :activeValue="verticalActive" variant="vertical" @tabChange="verticalActive = $event" />
              </div>

              <div class="flex-1">
                <h3 class="mb-1 text-xl font-medium text-gray-800 dark:text-white/90">
                  {{ labels[verticalActive] }}
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                  {{ contents[verticalActive] }}
                </p>
              </div>
            </div>
          </div>
        </app-component-card>
      </div>
    </div>
  
</template>
