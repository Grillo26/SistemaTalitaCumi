<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const isOpen = ref(false)
const searchQuery = ref('')
const selectedItem = ref('')
const frameworks = ref([
  'Next.js',
  'React',
  'Vue.js',
  'Svelte',
  'Angular',
  'Nuxt.js',
  'Remix',
  'Astro',
  'Gatsby',
])
const filteredFrameworks = computed(() => {
    if (!searchQuery.value) return frameworks.value;
    const query = searchQuery.value.toLowerCase();
    return frameworks.value.filter((item) => item.toLowerCase().includes(query));
  })
function selectItem(item: string) {
    selectedItem.value = item;
    searchQuery.value = item;
    isOpen.value = false;
  }
function clear(event: MouseEvent) {
    event.stopPropagation();
    selectedItem.value = '';
    searchQuery.value = '';
  }
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import { vClickOutside } from '@/core/directives/clickOutside'
</script>

<template>

    <div class="group/field flex w-full gap-2 data-[invalid=true]:text-red-500 dark:data-[invalid=true]:text-red-400 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none group-data-[disabled=true]/field:opacity-50 dark:text-gray-400" data-slot="field-label">
        Searchable Select (Combobox)
      </label>
      <div class="relative w-full" v-click-outside="{ active: isOpen, handler: () => { isOpen = false } }">
        <div class="group/input-group relative flex h-11 w-full min-w-0 items-center overflow-hidden rounded-[10px] border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:focus-within:border-brand-500/40">
          <AppInput class="h-full flex-1 rounded-none border-0 bg-transparent py-2.5 ps-4 pe-2 text-sm font-normal text-gray-800 shadow-none outline-hidden placeholder:text-gray-400 focus:outline-hidden focus:ring-0 dark:bg-transparent dark:text-white/90 dark:placeholder:text-gray-500" v-model="searchQuery" unstyled type="text" :placeholder="selectedItem || 'Select framework...'" @focus="isOpen = true" @input="isOpen = true" />
          <div class="flex h-auto items-center justify-center pe-3 gap-1">
            <template v-if="searchQuery || selectedItem">
              <AppButton class="flex size-7 items-center justify-center rounded-md text-gray-400 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 cursor-pointer" variant="unstyled" type="button" @click="clear($event)" tag="button">
                <svg class="size-4 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M18 6L6 18M6 6l12 12" />
                </svg>
              </AppButton>
            </template>
            <AppButton class="flex size-7 items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 cursor-pointer" variant="unstyled" type="button" @click="isOpen = !isOpen" tag="button">
              <svg :class="['size-4 pointer-events-none transition-transform duration-200', ({ 'rotate-180': isOpen })]" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </AppButton>
          </div>
        </div>

        <template v-if="isOpen">
          <div class="absolute start-0 end-0 z-50 top-full mt-2 flex max-h-60 flex-col gap-1 overflow-x-hidden overflow-y-auto rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg duration-100 outline-none dark:border-gray-800 dark:bg-[#1E2635]">
            <template v-if="filteredFrameworks.length === 0">
              <div class="py-3 text-center text-sm text-gray-500 dark:text-gray-400">
                No framework found.
              </div>
            </template><template v-else>
              <template v-for="item in filteredFrameworks" :key="item">
                <div :class="['group/combobox-item relative flex w-full cursor-pointer items-center justify-between rounded-lg py-2.5 ps-3 pe-8 text-sm font-medium text-gray-700 outline-hidden transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white', ({ 'bg-gray-100 text-gray-900 dark:bg-white/5 dark:text-white': selectedItem === item })]" @click="selectItem(item)">
                  <span>{{ item }}</span>
                  <template v-if="selectedItem === item">
                    <svg class="size-4 text-brand-500 dark:text-brand-400" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20 6L9 17l-5-5" />
                    </svg>
                  </template>
                </div>
              </template></template>
          </div>
        </template>
      </div>
    </div>
  
</template>
