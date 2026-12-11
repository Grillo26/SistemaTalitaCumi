<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const pop1Btn = ref<HTMLElement | null>(null)
const pop2Btn = ref<HTMLElement | null>(null)
const pop3Btn = ref<HTMLElement | null>(null)
const pop4Btn = ref<HTMLElement | null>(null)
const pop1 = ref(false)
const pop2 = ref(false)
const pop3 = ref(false)
const pop4 = ref(false)
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppPopover from '@/shared/components/ui/popover/Popover.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Popovers" />

      <div class="grid grid-cols-1 gap-5 xl:grid-cols-2 xl:gap-6">
        <app-component-card title="Default Popover">
          <button class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600" ref="pop1Btn" type="button" @click="pop1 = !pop1">
            Toggle popover
          </button>

          <app-popover :target="pop1Btn" :show="pop1" placement="bottom" align="start" :card="true" @showChange="pop1 = $event">
            <div class="max-w-[260px] px-4 py-3">
              <p class="text-sm text-gray-700 dark:text-gray-300">
                This is a default popover with a short message.
              </p>
            </div>
          </app-popover>
        </app-component-card>

        <app-component-card title="Popover with Link">
          <button class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/[0.03]" ref="pop2Btn" type="button" @click="pop2 = !pop2">
            Toggle popover
          </button>

          <app-popover :target="pop2Btn" :show="pop2" placement="bottom" align="center" :card="true" @showChange="pop2 = $event">
            <div class="max-w-[260px] px-4 py-3">
              <p class="text-sm text-gray-700 dark:text-gray-300">
                Need more details?
                <Link class="text-brand-500 hover:text-brand-600" href="/">Read the docs</Link>
              </p>
            </div>
          </app-popover>
        </app-component-card>

        <app-component-card title="Popover Button">
          <button class="rounded-lg bg-gray-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-gray-700 dark:bg-white/10 dark:hover:bg-white/15" ref="pop3Btn" type="button" @click="pop3 = !pop3">
            Toggle popover
          </button>

          <app-popover :target="pop3Btn" :show="pop3" placement="top" align="center" :card="true" @showChange="pop3 = $event">
            <div class="max-w-[260px] px-4 py-3">
              <p class="text-sm text-gray-700 dark:text-gray-300">
                Do you want to continue?
              </p>
              <button class="mt-3 rounded-lg bg-brand-500 px-3 py-2 text-xs font-medium text-white hover:bg-brand-600" type="button" @click="pop3 = false">
                Continue
              </button>
            </div>
          </app-popover>
        </app-component-card>

        <app-component-card title="Popover with Card">
          <button class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600" ref="pop4Btn" type="button" @click="pop4 = !pop4">
            Toggle popover
          </button>

          <app-popover :target="pop4Btn" :show="pop4" placement="bottom" align="end" :card="true" @showChange="pop4 = $event">
            <div class="w-[280px]">
              <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                <p class="text-sm font-semibold text-gray-800 dark:text-white/90">Popover title</p>
              </div>
              <div class="px-4 py-3">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                  This is a card-style popover with a header and body.
                </p>
              </div>
            </div>
          </app-popover>
        </app-component-card>
      </div>
    </div>
  
</template>
